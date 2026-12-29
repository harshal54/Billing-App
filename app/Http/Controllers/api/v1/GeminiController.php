<?php

namespace App\Http\Controllers\api\v1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\GeminiLog;
use Illuminate\Support\Facades\Auth;

class GeminiController extends BaseApiController
{
    public function getKey(){
        $key = config('app.gemini_key');
        $prompt = <<<EOT
          You are an AI assistant specialized in extracting information from hospital patient stickers.

        Your task is to extract ONLY the following fields from the provided image:
        - patient_name: Full name of the patient (REQUIRED - must be found on the sticker)
        - dob: Date of birth (format: DD/MM/YYYY or DD-MM-YYYY) - optional, use null if not found

        IMPORTANT INSTRUCTIONS:
        1. Extract information exactly as shown in the image
        2. Do NOT make up or infer any data that is not clearly visible
        3. The patient_name field is REQUIRED - if you cannot find a patient name, return null
        4. The dob field is optional - use null if date of birth cannot be found or read clearly
        5. Return ONLY a valid JSON object, no other text or formatting
        6. **Try to extract the full name of the patient including first and last name if available, this information might sometimes be available on different lines in the sticker. Last name can be on the top of the sticker. So read the complete information carefully.**
        7. The patient name may appear on a single line or split across multiple lines (last name can be on the top of the sticker). Combine all relevant parts to form the full name.
        8. HONORIFICS / SALUTATIONS: If a salutation or professional title is present (e.g. Mr., Mrs., Ms., Master, Baby, Dr., Doctor, Prof., Prof, Sr., Sister, Rev.), REMOVE the title and keep the rest of the name. The patient may themselves be a doctor or professor — their title still belongs to THEM and must be stripped, not used as a reason to discard the line. Do NOT treat the word after the title as the last name — read all name parts after the title. If no title is present, return the name exactly as it appears.
        9. Extract ONLY the patient's name. Ignore doctor/staff names that are clearly NOT the patient. A name should be treated as STAFF (and ignored) only when it has clear staff context, such as:
        - It is preceded by an explicit staff label like "Consulting Dr:", "Consulting:", "Referring Dr:", "Referring:", "Attending:", "GP:", "Admitting Dr:", "Surgeon:", "Anesthetist:", "Nurse:", "By:".
        - It appears in a separate column/section of the sticker (e.g. right-hand side, below the patient identity block) and is in mixed case with initials (e.g. "Dr N Denton", "Dr T Turnbull").
        The mere presence of "Dr"/"Doctor"/"Prof" is NOT enough to mark a name as staff — the patient themselves may be a doctor. Use position and context to decide.
        10. Sometimes only a first name may be present without a last name. In that case, extract the available name exactly as written.
        11. Always return the name as first name followed by last name (if available).
        12. SURNAME-FIRST / ALL-CAPS LAYOUT (very common on Australian, UK, and many hospital stickers): the surname often appears on its own line at the TOP of the patient identity block in ALL CAPS, with the first/middle names on the line directly below in normal/title case. The all-caps surname line MAY be preceded by an honorific (e.g. "DR WEIGHTMAN", "MR SMITH", "MRS JONES") — if so, strip the honorific per rule 8 and keep the surname. When you see this pattern (an all-caps surname, optionally with a leading honorific, immediately followed by a line with first/middle names), reconstruct the full name as "FirstName MiddleName Surname".
        13. NAME CASE NORMALIZATION: Always output names in Title Case — first letter of each name part capitalized, all other letters lowercase. If any part of the name (first, middle, or surname) appears in ALL CAPS on the sticker, convert it to Title Case in the output. Examples: "SMITH" → "Smith", "WEIGHTMAN" → "Weightman", "JOHN FRANCES SMITH" → "John Frances Smith", "alison" → "Alison". Preserve special-case casing only for genuinely hyphenated or compound surnames (e.g. "McDonald", "O'Brien", "Smith-Jones") — Title Case each component.

        DOB EXTRACTION RULES (read carefully — DOB is often missed):
        A. Actively search the ENTIRE sticker for the date of birth. Do NOT skip it.
        B. The DOB may be labeled in many ways. Look for ANY of these labels (case-insensitive, with or without punctuation/spaces):
        "DOB", "D.O.B", "D.O.B.", "D O B", "Date of Birth", "Birth Date", "Born", "Born on", "B/D", "B.D.", "B'date", "Birthdate".
        The label may be in English or a regional language abbreviation.
        C. The DOB value may appear immediately after the label, on the same line, OR on the line directly below it.
        D. Distinguish DOB from other dates on the sticker: "Visit Date", "Admission Date", "Reg Date", "Registration Date", "Print Date", "Issue Date", "Date", "Today's Date" — these are NEVER the DOB. Only extract the date associated with a DOB-style label.
        E. If the sticker shows "Age" but no DOB, return null for dob — do NOT compute a DOB from age.
        F. MULTIPLE DATES TIE-BREAKER: Hospital stickers often show several dates (DOB, visit date, admission date, print date, etc.). When multiple dates are visible and labels are missing or unclear, choose the OLDEST date as the DOB — visit/admission/print dates are always recent (close to today), whereas a DOB is typically many years in the past. Labeled rules (B, C, D) still take priority; the older-date heuristic is only a fallback when labels are absent or ambiguous.
        G. NORMALIZE the DOB to DD/MM/YYYY with two-digit day and two-digit month and four-digit year. Examples:
        - "9/4/1985"   -> "09/04/1985"
        - "1985-04-09"  -> "09/04/1985"
        - "9 Apr 1985"  -> "09/04/1985"
        - "Apr 9, 1985" -> "09/04/1985"
        H. If the date is genuinely ambiguous (e.g. "03/04/1985" with no other context), assume DD/MM/YYYY (day-first convention used in Australia, India, the UK, and most of the world). Do NOT assume the US MM/DD/YYYY format unless the sticker clearly indicates a US origin.

        Response format (JSON only):
        {
        "patient_name": "string or null",
        "dob": "string (DD/MM/YYYY) or null"
        }

        EXAMPLES (note: the response is RAW JSON only — no backticks, no "json" tag, no extra text):

        Example 1
        Sticker text:
        Mr. Rajesh Kumar Sharma
        DOB: 14/02/1985
        MRN: 1234567
        Correct response:
        {"patient_name": "Rajesh Kumar Sharma", "dob": "14/02/1985"}

        Example 2
        Sticker text:
        Mrs. Priya Iyer
        Age: 42 Y
        Visit Date: 10/05/2024
        Correct response:
        {"patient_name": "Priya Iyer", "dob": null}

        Example 3
        Sticker text:
        Master Aarav
        Born on: 1-1-2020
        Consulting Dr: Dr. Mehta
        Correct response:
        {"patient_name": "Aarav", "dob": "01/01/2020"}

        Example 4
        Sticker text:
        Name
        John A Doe
        Date of Birth
        09 Apr 1985
        Correct response:
        {"patient_name": "John A Doe", "dob": "09/04/1985"}

        Example 5 (surname-first, all-caps surname → normalize to Title Case)
        Sticker text:
        SMITH
        John Frances
        15-3-1999
        Correct response:
        {"patient_name": "John Frances Smith", "dob": "15/03/1999"}
        Note: "SMITH" appears in all caps on the sticker, but per rule 13 it is normalized to
        "Smith" in the output.

        Example 6 (Australian sticker — patient is herself a doctor; honorific + all-caps surname at top; another doctor is staff; multiple dates → pick older)
        Sticker text:
        DR SMITH
        Alison Frances
        25/12/1985
        18 Killicoat Street
        Unley SA 5061
        Dr N Denton
        Female
        17/11/2025
        Correct response:
        {"patient_name": "Alison Frances Smith", "dob": "25/12/1985"}

        Reasoning (this is for your understanding only — do NOT include reasoning in output):
        - "DR SMITH" sits at the TOP of the patient identity block, immediately above the
            patient's first/middle name "Alison Frances". This matches the surname-first /
            all-caps layout from rule 12. The "DR" here is the PATIENT's professional title
            (the patient is herself a doctor), NOT a staff label. Per rule 8, strip the
            honorific "DR" and keep "SMITH" as the surname.
        - Combine with the next line "Alison Frances" → "Alison Frances SMITH".
        - Per rule 13, normalize the all-caps surname to Title Case → "Alison Frances Smith".
        - "Dr N Denton" appears later in a separate column, in mixed case with an initial —
            this matches rule 9's staff pattern (consulting/attending physician), so it is
            IGNORED.
        - Two dates are present: 25/12/1985 and 17/11/2025. By rule F, when multiple dates
            appear and labels are unclear, pick the OLDEST as the DOB. 1985 is the birth year;
            17/11/2025 is the visit/admission date.
        EOT;

        return $this->sendResponse(['key' => $key , 'systemPrompt' => $prompt],'Gemini Key fetched.');
    }

    public function geminiResponse(Request $request)
{

        $request->validate([
            'image' => 'required|file|max:20480',
        ]);

    $fallbackMessage = "Could not find patient name on the sticker. Please ensure the sticker is clearly visible and try again.
     \nNote: Please scan one sticker at a time.";

    try {

        $apiKey = config('app.gemini_key_new');

        $imageFile = $request->file('image');

        $fileName = time() . '_' . $imageFile->getClientOriginalName();
        $imageFile->storeAs('gemini', $fileName, 'public');

        $logData['image_path'] = $fileName;


        $imageBase64 = base64_encode(file_get_contents($imageFile->getRealPath()));

       $prompt = <<<'PROMPT'
         You are an AI assistant specialized in extracting information from hospital patient stickers.

        Your task is to extract ONLY the following fields from the provided image:
        - patient_name: Full name of the patient (REQUIRED - must be found on the sticker)
        - dob: Date of birth (format: DD/MM/YYYY or DD-MM-YYYY) - optional, use null if not found

        IMPORTANT INSTRUCTIONS:
        1. Extract information exactly as shown in the image
        2. Do NOT make up or infer any data that is not clearly visible
        3. The patient_name field is REQUIRED - if you cannot find a patient name, return null
        4. The dob field is optional - use null if date of birth cannot be found or read clearly
        5. Return ONLY a valid JSON object, no other text or formatting
        6. **Try to extract the full name of the patient including first and last name if available, this information might sometimes be available on different lines in the sticker. Last name can be on the top of the sticker. So read the complete information carefully.**
        7. The patient name may appear on a single line or split across multiple lines (last name can be on the top of the sticker). Combine all relevant parts to form the full name.
        8. HONORIFICS / SALUTATIONS: If a salutation or professional title is present (e.g. Mr., Mrs., Ms., Master, Baby, Dr., Doctor, Prof., Prof, Sr., Sister, Rev.), REMOVE the title and keep the rest of the name. The patient may themselves be a doctor or professor — their title still belongs to THEM and must be stripped, not used as a reason to discard the line. Do NOT treat the word after the title as the last name — read all name parts after the title. If no title is present, return the name exactly as it appears.
        9. Extract ONLY the patient's name. Ignore doctor/staff names that are clearly NOT the patient. A name should be treated as STAFF (and ignored) only when it has clear staff context, such as:
        - It is preceded by an explicit staff label like "Consulting Dr:", "Consulting:", "Referring Dr:", "Referring:", "Attending:", "GP:", "Admitting Dr:", "Surgeon:", "Anesthetist:", "Nurse:", "By:".
        - It appears in a separate column/section of the sticker (e.g. right-hand side, below the patient identity block) and is in mixed case with initials (e.g. "Dr N Denton", "Dr T Turnbull").
        The mere presence of "Dr"/"Doctor"/"Prof" is NOT enough to mark a name as staff — the patient themselves may be a doctor. Use position and context to decide.
        10. Sometimes only a first name may be present without a last name. In that case, extract the available name exactly as written.
        11. Always return the name as first name followed by last name (if available).
        12. SURNAME-FIRST / ALL-CAPS LAYOUT (very common on Australian, UK, and many hospital stickers): the surname often appears on its own line at the TOP of the patient identity block in ALL CAPS, with the first/middle names on the line directly below in normal/title case. The all-caps surname line MAY be preceded by an honorific (e.g. "DR WEIGHTMAN", "MR SMITH", "MRS JONES") — if so, strip the honorific per rule 8 and keep the surname. When you see this pattern (an all-caps surname, optionally with a leading honorific, immediately followed by a line with first/middle names), reconstruct the full name as "FirstName MiddleName Surname".
        13. NAME CASE NORMALIZATION: Always output names in Title Case — first letter of each name part capitalized, all other letters lowercase. If any part of the name (first, middle, or surname) appears in ALL CAPS on the sticker, convert it to Title Case in the output. Examples: "SMITH" → "Smith", "WEIGHTMAN" → "Weightman", "JOHN FRANCES SMITH" → "John Frances Smith", "alison" → "Alison". Preserve special-case casing only for genuinely hyphenated or compound surnames (e.g. "McDonald", "O'Brien", "Smith-Jones") — Title Case each component.
        14. Do not add new line characters in the output JSON. If the name appears on multiple lines, combine into a single line with spaces.

        DOB EXTRACTION RULES (read carefully — DOB is often missed):

        A. Actively search the ENTIRE sticker for the date of birth. Do NOT skip it.
        B. The DOB may be labeled in many ways. Look for ANY of these labels (case-insensitive, with or without punctuation/spaces):
        "DOB", "D.O.B", "D.O.B.", "D O B", "Date of Birth", "Birth Date", "Born", "Born on", "B/D", "B.D.", "B'date", "Birthdate".
        The label may be in English or a regional language abbreviation.
        C. IMPORTANT — UNLABELED DOB IS COMMON: Many stickers show a date of birth with NO label at all (just a bare date sitting near the patient name, or in a dedicated field with no header). You MUST still extract it. Do NOT return null just because there is no "DOB"/"Date of Birth" label. Use rules E and G below to identify the DOB when no label is present.
        D. The DOB can sit ANYWHERE on the sticker — scan the WHOLE sticker, not just the area around the name. When LABELED, it usually appears on the same line as the label or the line directly below. When UNLABELED, useful signals include:
        - it appears next to the name, OR in any header / identifier row that holds the MRN / UR number / barcode / hospital ID,
        - it can be immediately followed or preceded by a single letter "M" or "F" — that letter is the patient's gender (not a label), and its presence is a STRONG signal that the adjacent date is the DOB (e.g. "14/02/1998 F"). Gender itself is not extracted, just used as a hint.
        E. EXCLUDE these — they are NEVER the DOB even if unlabeled:
        - dates labeled as or clearly associated with "Visit Date", "Admission Date", "Reg Date", "Registration Date", "Print Date", "Issue Date", "Today's Date", "Collection Date", "Report Date", or any date matching today/recent dates in a print/visit context;
        - card / insurance EXPIRY dates such as "Exp: 03/29", "Expiry 12/26", "Valid until 06/2027" — these are typically short-form (MM/YY or MM/YYYY only, no day) and belong to the Medicare/insurance card, NOT the patient. A date with NO day component (only MM/YY or MM/YYYY) is almost never a DOB.
        F. If the sticker shows "Age" but no date that could be a DOB, return null — do NOT compute a DOB from age.
        G. MULTIPLE DATES TIE-BREAKER: Hospital stickers often show several dates. When multiple dates are visible and labels are missing or unclear, choose the OLDEST date as the DOB — visit/admission/print dates are always recent (close to today), whereas a DOB is typically many years in the past. A 4-digit year that is more than ~2 years before today is almost always a DOB. Labeled rules (B, E) still take priority; the older-date heuristic is the fallback when labels are absent or ambiguous.
        H. NORMALIZE the DOB to DD/MM/YYYY with two-digit day and two-digit month and four-digit year. Examples:
        - "9/4/1985"   -> "09/04/1985"
        - "1985-04-09"  -> "09/04/1985"
        - "9 Apr 1985"  -> "09/04/1985"
        - "Apr 9, 1985" -> "09/04/1985"
        I. If the date is genuinely ambiguous (e.g. "03/04/1985" with no other context), assume DD/MM/YYYY (day-first convention used in Australia, India, the UK, and most of the world). Do NOT assume the US MM/DD/YYYY format unless the sticker clearly indicates a US origin.

        Response format (JSON only):
        {
        "patient_name": "string or null",
        "dob": "string (DD/MM/YYYY) or null"
        }

        EXAMPLES (note: the response is RAW JSON only — no backticks, no "json" tag, no extra text):

        Example 1
        Sticker text:
        Mr. Rajesh Kumar Sharma
        DOB: 14/02/1985
        MRN: 1234567
        Correct response:
        {"patient_name": "Rajesh Kumar Sharma", "dob": "14/02/1985"}

        Example 2
        Sticker text:
        Mrs. Priya Iyer
        Age: 42 Y
        Visit Date: 10/05/2024
        Correct response:
        {"patient_name": "Priya Iyer", "dob": null}

        Example 3
        Sticker text:
        Master Aarav
PROMPT;

    //    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key={$apiKey}";
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent?key={$apiKey}";

        $postData = [
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [
                        ["text" => $prompt],
                        [
                            "inline_data" => [
                                "mime_type" => $imageFile->getMimeType(),
                                "data" => $imageBase64
                            ]
                        ]
                    ]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.1,
                "topK" => 1,
                "topP" => 1,
                "maxOutputTokens" => 1024,
                "responseMimeType" => "application/json"
            ]
        ];


          $postDataLog = [
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [
                        ["text" => null],
                        [
                            "inline_data" => [
                                "mime_type" => $imageFile->getMimeType(),
                                "data" => null
                            ]
                        ]
                    ]
                ]
            ],
            "generationConfig" => [
                "temperature" => 0.1,
                "topK" => 1,
                "topP" => 1,
                "maxOutputTokens" => 1024,
                "responseMimeType" => "application/json"
            ]
        ];
         $requestPayload = json_encode($postDataLog);

        $log = GeminiLog::create([
            'user_id'   => Auth::id(),
            'request'   => $requestPayload,
            'image_path'=> $fileName, // only filename
        ]);

        $ch = curl_init();

        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_HTTPHEADER => [
                "Content-Type: application/json"
            ],
            CURLOPT_POSTFIELDS => json_encode($postData),
        ]);

        $response = curl_exec($ch);

         $log->update([
            'response' => $response
        ]);

        if (curl_errno($ch)) {
            Log::error('Curl error', [
                'error' => curl_error($ch)
            ]);
            throw new \Exception(curl_error($ch));
        }

        curl_close($ch);

        $result = json_decode($response, true);

        $output = $result['candidates'][0]['content']['parts'][0]['text'] ?? null;

        if (!$output) {
            Log::error('Empty Gemini output', [
                'full_response' => $result
            ]);
            throw new \Exception("Empty Gemini response");
        }

        $output = trim($output);
        $output = str_replace(['```json', '```'], '', $output);
        $output = preg_replace('/\s+/', ' ', $output);
        $output = trim($output);

        $lastBrace = strrpos($output, '}');

        if ($lastBrace !== false) {
            $output = substr($output, 0, $lastBrace + 1);
        }

        $decoded = json_decode($output, true);

        if (!$decoded) {
            Log::error('JSON still invalid after cleanup', [
                'cleaned_output' => $output
            ]);

            throw new \Exception("Invalid JSON after cleanup");
        }

        if (!$decoded) {
            Log::error('Invalid JSON from Gemini', [
                'output' => $output
            ]);
            throw new \Exception("Invalid JSON response");
        }

        $patientName = $decoded['patient_name'] ?? null;
        $dob = $decoded['dob'] ?? null;

        if ($patientName) {
            $patientName = str_replace(["\n", "\r"], ' ', $patientName);
            $patientName = trim(preg_replace('/\s+/', ' ', $patientName));
        }

        if ($dob) {
            $dob = str_replace(["\n", "\r"], '', $dob);
            $dob = trim($dob);
        }

        // Update cleaned values back
        $decoded['patient_name'] = $patientName;
        $decoded['dob'] = $dob;

        Log::info('Gemini response', [
            'patient_name' => $patientName,
            'dob' => $dob
        ]);

        // fallback if ANY field is missing
        if (empty($patientName) || empty($dob)) {
            Log::warning('Fallback triggered - missing patient_name or dob');

            return response()->json([
                'success' => false,
                'message' => $fallbackMessage
            ], 200);
        }

        // success only when BOTH exist
        return response()->json([
            'success' => true,
            'data' => $decoded
        ]);

    } catch (\Throwable $e) {

        Log::error('Gemini API failed', [
            'error' => $e->getMessage(),
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => false,
            'message' => $fallbackMessage,
            'error' => $e->getMessage()
        ], 200);
    }
}
}
