<?php

namespace App\Http\Controllers\api\v3;

use App\Http\Controllers\api\v1\BaseApiController;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\GeminiLog;
use Illuminate\Support\Facades\Auth;

class GeminiController extends BaseApiController
{
    public function getKey(){
        $key = config('app.gemini_key');
        $prompt = self::stickerPrompt();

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

        $prompt = self::stickerPrompt();

    //    $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent";
        // API key goes in the x-goog-api-key header (not in the URL, so it never ends up in logs)
        $url = "https://generativelanguage.googleapis.com/v1beta/models/gemini-3.1-flash-lite:generateContent";

        // Fixed JSON response format: Gemini must return exactly these 5 keys (null when not found)
        $generationConfig = [
            "temperature" => 0,
            "maxOutputTokens" => 1024,
            "responseMimeType" => "application/json",
            "responseSchema" => self::RESPONSE_SCHEMA,
        ];

        $postData = [
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [
                        [
                            "inline_data" => [
                                "mime_type" => $imageFile->getMimeType(),
                                "data" => $imageBase64
                            ]
                        ],
                        ["text" => $prompt],
                    ]
                ]
            ],
            "generationConfig" => $generationConfig,
        ];


          $postDataLog = [
            "contents" => [
                [
                    "role" => "user",
                    "parts" => [
                        [
                            "inline_data" => [
                                "mime_type" => $imageFile->getMimeType(),
                                "data" => null
                            ]
                        ],
                        ["text" => null],
                    ]
                ]
            ],
            "generationConfig" => $generationConfig,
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
                "x-goog-api-key: {$apiKey}",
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

        // Medicare / health fund / hospital (optional — null when not on the sticker)
        $clean = fn ($v) => is_scalar($v) && trim((string) $v) !== '' && strtolower(trim((string) $v)) !== 'null'
            ? trim(preg_replace('/\s+/', ' ', (string) $v)) : null;

        $medicare = $clean($decoded['medicare_number'] ?? null);
        $medicare = $medicare ? preg_replace('/\D/', '', $medicare) : null;   // digits only
        $decoded['medicare_number'] = ($medicare && strlen($medicare) >= 10 && strlen($medicare) <= 11) ? $medicare : null;
        // "QLD Teachers Union Health-(AHSA)" → "QLD Teachers Union Health" (drop a trailing short code in brackets)
        $fund = $clean($decoded['health_fund'] ?? null);
        $fund = $fund ? (trim(preg_replace('/\s*-?\s*\([A-Z]{2,6}\)\s*$/', '', $fund)) ?: null) : null;
        $decoded['health_fund'] = self::normalizeHealthFund($fund);
        // Membership / policy number (only when labeled "Pol No" etc. on the sticker) — no spaces
        $membership = $clean($decoded['health_fund_membership_number'] ?? null);
        $decoded['health_fund_membership_number'] = $membership ? str_replace(' ', '', $membership) : null;
        $decoded['hospital_name'] = $clean($decoded['hospital_name'] ?? null);

        Log::info('Gemini response', [
            'patient_name' => $patientName,
            'dob' => $dob,
            'has_medicare' => (bool) $decoded['medicare_number'],
            'health_fund' => $decoded['health_fund'],
            'has_membership' => (bool) $decoded['health_fund_membership_number'],
            'hospital_name' => $decoded['hospital_name'],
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

    /** Gemini structured output: the response must be exactly this JSON object. */
    public const RESPONSE_SCHEMA = [
        "type" => "OBJECT",
        "properties" => [
            "patient_name"    => ["type" => "STRING", "nullable" => true],
            "dob"             => ["type" => "STRING", "nullable" => true],
            "medicare_number" => ["type" => "STRING", "nullable" => true],
            "health_fund"     => ["type" => "STRING", "nullable" => true],
            "health_fund_membership_number" => ["type" => "STRING", "nullable" => true],
            "hospital_name"   => ["type" => "STRING", "nullable" => true],
        ],
        "required" => ["patient_name", "dob", "medicare_number", "health_fund", "health_fund_membership_number", "hospital_name"],
        "propertyOrdering" => ["patient_name", "dob", "medicare_number", "health_fund", "health_fund_membership_number", "hospital_name"],
    ];

    /** Health funds the form accepts (canonical names, in the agreed order 01–20). */
    public const HEALTH_FUNDS = [
        'AIA Health Insurance', 'Australian Unity', 'Bupa', 'CBHS Corporate Health', 'GMHBA', 'HBF', 'HCF',
        'HCi (Health Care Insurance)', 'Health Partners', 'HIF (Health Insurance Fund of Australia)',
        'Hunter Health Insurance (CDH Benefits Fund)', 'Latrobe Health Services', 'Medibank', 'Mildura Health Fund',
        'nib', 'Peoplecare', 'Phoenix Health Fund', 'St Lukes', 'Westfund', 'AHM',
    ];

    /** Map whatever the AI returned ("BUPA", "Medibank Private", "NIB") onto the canonical list name; otherwise keep it as read. */
    private static function normalizeHealthFund(?string $fund): ?string
    {
        if (! $fund) {
            return null;
        }
        $key = fn ($s) => preg_replace('/[^a-z0-9]/', '', strtolower($s));
        $aliases = [
            'aia' => 'AIA Health Insurance', 'auh' => 'Australian Unity', 'cbhs' => 'CBHS Corporate Health',
            'hci' => 'HCi (Health Care Insurance)', 'healthcareinsurance' => 'HCi (Health Care Insurance)',
            'hif' => 'HIF (Health Insurance Fund of Australia)', 'hunterhealth' => 'Hunter Health Insurance (CDH Benefits Fund)',
            'cdh' => 'Hunter Health Insurance (CDH Benefits Fund)', 'cdhbenefitsfund' => 'Hunter Health Insurance (CDH Benefits Fund)',
            'latrobe' => 'Latrobe Health Services', 'medibankprivate' => 'Medibank', 'mbp' => 'Medibank',
            'mildura' => 'Mildura Health Fund', 'phoenix' => 'Phoenix Health Fund', 'stlukes' => 'St Lukes',
            'stlukeshealth' => 'St Lukes', 'ahmhealthinsurance' => 'AHM', 'ama' => 'AMA',
        ];
        $k = $key($fund);
        foreach (self::HEALTH_FUNDS as $name) {
            if ($key($name) === $k) {
                return $name;
            }
        }
        return $aliases[$k] ?? $fund;
    }

    /** One prompt for both the mobile app (getKey) and the server scan (geminiResponse). */
    private static function stickerPrompt(): string
    {
        $funds = implode("\n", array_map(fn ($n, $i) => sprintf('%02d  %s', $i + 1, $n), self::HEALTH_FUNDS, array_keys(self::HEALTH_FUNDS)));

        return <<<PROMPT
        You are an AI assistant specialized in extracting information from hospital patient stickers (mostly Australian hospitals).

        Your task is to extract ONLY the following fields from the provided image:
        - patient_name: Full name of the patient (REQUIRED - must be found on the sticker)
        - dob: Date of birth, normalized to DD/MM/YYYY - use null if not found
        - medicare_number: Australian Medicare card number, digits only - use null if not found
        - health_fund: Private health fund name (see HEALTH FUND RULES) - use null if not found
        - health_fund_membership_number: Health fund policy / membership number (labeled "Pol No" etc., or printed right after the fund name, e.g. "MBP 40583874W"), letters included - use null otherwise
        - hospital_name: Name of the hospital the sticker is from - use null if not found

        GENERAL RULES:
        1. Extract information exactly as shown in the image. Do NOT make up or infer data that is not clearly visible. When unsure about an optional field, return null — a blank field is better than a wrong one.
        2. Return ONLY one valid JSON object on a single line — no backticks, no "json" tag, no explanation, no new line characters inside values.
        3. MULTIPLE STICKERS IN ONE PHOTO: a photo often shows a sheet with several copies of the same sticker, some cut off at the edges. Read the copy that is most complete and clearly visible, and return ONE result. Ignore partially visible stickers at the edges. Never mix fields from stickers of different patients.

        PATIENT NAME RULES:
        4. Try to extract the full name of the patient including first, middle and last name. The name may be on one line or split across multiple lines — the last name is often on the TOP line. Combine all parts into one line with single spaces.
        5. HONORIFICS / SALUTATIONS: If a title is present (Mr., Mrs., Ms., Miss, Master, Baby, Dr., Doctor, Prof., Sr., Sister, Rev.), REMOVE the title and keep the rest of the name. The patient may themselves be a doctor or professor — the title still belongs to THEM and must be stripped, not used as a reason to discard the line. Do NOT treat the word right after the title as the last name — read all name parts.
        6. Extract ONLY the patient's name. Treat a name as STAFF (and ignore it) only when it has clear staff context:
           - preceded by a staff label such as "Consulting Dr:", "Consulting:", "Referring Dr:", "Referring:", "Attending:", "GP:", "Admitting Dr:", "Surgeon:", "Anesthetist:", "Nurse:", "By:";
           - or it sits in a separate column/section (e.g. right-hand side, below the patient identity block) in mixed case with initials (e.g. "Dr N Denton").
           - or it is a doctor written "Surname, Dr. Firstname" / "Surname, Dr Firstname" (e.g. "Loh, Dr. Vincent") — that is the treating doctor, NOT the patient.
           The mere presence of "Dr"/"Prof" is NOT enough to mark a name as staff.
        7. If only a first name is present, return it as written.
        8. Always return the name as FirstName MiddleName LastName.
        9. SURNAME-FIRST LAYOUTS (very common in Australia/UK):
           a. Surname on its own line in ALL CAPS at the top of the identity block, first/middle names on the line below (e.g. "SMITH" then "Shanequia Gonzalo") → "Shanequia Gonzalo Smith". The surname line may start with a title ("DR SMITH") — strip it per rule 5.
           b. "SURNAME, Firstname Middlename" with a comma (e.g. "CSTTESTACUTE, THREE" or "SMITH, John A") → the part BEFORE the comma is the surname → "Three Csttestacute", "John A Smith".
        10. NAME CASE: output names in Title Case. "SMITH" → "Smith", "JANE Q. PATIENT" → "Jane Q. Patient". Title Case each part of compound names ("McDonald", "O'Brien", "Smith-Jones").

        DOB RULES (DOB is often missed — read carefully):
        A. Search the ENTIRE sticker for the date of birth.
        B. Labels may be: "DOB", "D.O.B", "D O B", "Date of Birth", "Birth Date", "Born", "Born on", "B/D", "B'date", "Birthdate" (any case, with or without punctuation).
        C. UNLABELED DOB IS COMMON: a bare date near the name, or in the identifier row with the MRN / UR number / barcode, is usually the DOB. A single letter "M" or "F" right next to a date (e.g. "14/02/1998 F") is the patient's gender and is a STRONG signal that the date is the DOB.
        D. NEVER use as DOB: "Visit Date", "Admission Date", "AD", "Adm", "Reg Date", "Print Date", "Issue Date", "Collection Date", "Report Date", "Today's Date", or card EXPIRY dates such as "Exp: 03/29", "Expiry 12/26", "Valid to 06/2027". A date with no day (only MM/YY or MM/YYYY) is never a DOB.
        E. If only "Age" is shown (e.g. "42Y") and no DOB, return null — do NOT compute a DOB from age.
        F. MULTIPLE DATES: when labels are missing or unclear, choose the OLDEST date — visit/admission/print dates are recent, a DOB is usually many years in the past.
        G. NORMALIZE to DD/MM/YYYY (two-digit day, two-digit month, four-digit year): "9/4/1985" → "09/04/1985", "1985-04-09" → "09/04/1985", "9 Apr 1985" → "09/04/1985", "02-JAN-1986" → "02/01/1986".
        H. Day/month order: assume DD/MM/YYYY (Australian). BUT if the first number is greater than 12 it cannot be a month, and if the second number is greater than 12 it cannot be a month — use that to decide. Example: "03/17/1965" is MM/DD (17 cannot be a month) → "17/03/1965".

        MEDICARE NUMBER RULES:
        I. The Medicare number is EITHER:
           (a) a number labeled "M/C", "MC", "Medicare", "Medicare No", "Medicare #", "MCN", or printed together with "Medicare" (10 or 11 digits); OR
           (b) ANY number that has EXACTLY 11 DIGITS (count digits only, ignoring spaces, dots and dashes), even with NO label at all — e.g. a bare "51798404411" on the sticker IS the Medicare number.
           Unlabeled numbers with any other number of digits are NOT the Medicare number.
           Rule I-b is NOT a guess: when an 11-digit number is visible on the selected sticker, you MUST return it — do NOT return null because it has no label, or because other stickers / papers overlap the photo.
           South Australian (Calvary) layout: the right-hand column reads hospital number, "Dr …", gender, religion, then an 11-digit number, then a date — that 11-digit number is ALWAYS the Medicare number.
        J. An Australian Medicare number is 10 digits, sometimes followed by a 1-digit IRN / reference number (shown after a space, "/", "-" or labeled "IRN"/"Ref"). Return the 10 digits plus the IRN if shown (11 digits total), digits only — remove spaces, dots, dashes and slashes. "M/C: 0123456789." → "0123456789", "M/C: 44600193121" → "44600193121", "2123 45670 1" → "21234567011".
        K. NEVER use as Medicare number, even if it has 11 digits: phone numbers (starting with "04", "+61", "61 4", or written like a phone "0435 771 338"), numbers labeled as something else (UR / URN / UR NO, MRN, hospital number such as "WCH - 280056295", Pol No / Policy / Member No, Encounter #, Visit #, Account #, PHN / BCPHN / HCN, DVA), barcode digits, and codes that contain letters (e.g. "2000E1976966", "CNA-419573").
        L. Ignore the Medicare expiry date ("Exp: 03/29") — it is not part of the number.

        HEALTH FUND RULES:
        M. The health fund is the PRIVATE health insurer. Match what is printed to this list and return the list name EXACTLY as written here:
        {$funds}
           Matching examples: "BUPA" → "Bupa", "Medibank Private" / "MBP" → "Medibank", "NIB" → "nib", "ahm" → "AHM", "HCF Health" → "HCF", "CDH" → "Hunter Health Insurance (CDH Benefits Fund)".
        N. INSURANCE LABEL (this rule wins over rule M): if the sticker has "Insurance:", "Insurer:", "Health Fund:" or "Fund:", the health fund is the FULL TEXT after that label — it may wrap onto the next line, so join the lines. Keep it exactly as printed (same capitals), do NOT replace it with a list name, and leave out only a short code in brackets at the end and the policy number. "Insurance: QLD Teachers / Union Health-(AHSA)" → "QLD Teachers Union Health".
           If a private health fund is printed WITHOUT such a label and is NOT in the list, return its name as printed.
        O. NOT health funds → return null for health_fund: "Medicare", "DVA", "WorkCover", "TAC", "Public", "Uninsured", "Self funded", "Overseas", hospital names, doctor names, religion (e.g. "Orthodox - Coptic").
        P. health_fund_membership_number is EITHER:
           (a) a number with a label "Pol No", "Pol No.", "Policy No", "Policy #", "Policy Number", "Member No", "Mem No", "Membership No" ("Pol No: 70005322" → "70005322"); OR
           (b) the code printed DIRECTLY AFTER the health fund name / fund code on the same line ("MBP 40583874W" → health_fund "Medibank", membership "40583874W"; "BUPA 123456" → "123456"; "AMA 446100" → "446100").
           A membership number may contain LETTERS (e.g. "40583874W", "AB1234567") — keep every letter and digit exactly as printed, remove only spaces. Never drop a trailing letter.
           Never use the Medicare, UR/MRN, hospital number ("CNA-364305"), phone or encounter number.
        P1. South Australian (Calvary) layout: in the LEFT column, the line between the phone number and the hospital name is ALWAYS "<FUND CODE> <membership number>" — e.g. "AMA 446100", "MBP 40583874W", "HCF 75360349", "SPS 276769". Return the fund code as health_fund (mapped to the list name if it matches, e.g. "MBP" → "Medibank", otherwise EXACTLY as printed, e.g. "SPS") and the rest as health_fund_membership_number. Do NOT return null just because the code is not in the list.
        P2. AMA: "AMA" IS a health fund. "AMA 446100" → health_fund "AMA", health_fund_membership_number "446100" (rule P-b).

        HOSPITAL NAME RULES:
        Q. Return the hospital name only if it is printed on the sticker (e.g. "Royal Adelaide Hospital", "Westmead Hospital", "Flinders Medical Centre", "St Vincent's Private Hospital", "MATER HEALTH", "Calvary Nth Adelaide"). It is often in bold in a corner, or on the last line of the patient block. Return it as printed in Title Case ("MATER HEALTH" → "Mater Health").
        R. If the hospital is shown only as a short code in front of the UR / MRN number (e.g. "WCH - 280056295", "RAH 1234567"), return the code as printed ("WCH", "RAH") — do NOT expand or guess the full name.
        S. NEVER use as hospital name: the health fund (e.g. "BUPA"), ward / bed / room ("RM# 123", "Ward 4B"), department, "Inpatient"/"Outpatient", patient address, suburb, doctor names, or the sticker printer/vendor. If unsure, return null.

        RESPONSE FORMAT (JSON only, every key always present):
        {"patient_name": "string or null", "dob": "DD/MM/YYYY or null", "medicare_number": "digits or null", "health_fund": "string or null", "health_fund_membership_number": "string or null", "hospital_name": "string or null"}

        EXAMPLES:

        Example 1
        Sticker text:
        Mr. Rajesh Kumar Sharma
        DOB: 14/02/1985
        MRN: 1234567
        Correct response:
        {"patient_name": "Rajesh Kumar Sharma", "dob": "14/02/1985", "medicare_number": null, "health_fund": null, "health_fund_membership_number": null, "hospital_name": null}

        Example 2
        Sticker text:
        Mrs. Priya Iyer
        Age: 42 Y
        Visit Date: 10/05/2024
        Correct response:
        {"patient_name": "Priya Iyer", "dob": null, "medicare_number": null, "health_fund": null, "health_fund_membership_number": null, "hospital_name": null}

        Example 3 (Australian sheet with repeated stickers, surname on top in caps, gender next to DOB, Medicare + fund)
        Sticker text (same sticker printed 4 times, extra copies cut off on the right):
        |||||||||||||||        WCH - 280056295
                               14/02/1998    F
        SMITH
        Shanequia Gonzalo
        M/C: 0123456789.       BUPA 123456
        Exp: 03/29
        Correct response:
        {"patient_name": "Shanequia Gonzalo Smith", "dob": "14/02/1998", "medicare_number": "0123456789", "health_fund": "Bupa", "health_fund_membership_number": "123456", "hospital_name": "WCH"}
        Why: "SMITH" is the surname (rule 9a). "123456" is printed right after BUPA, so it is the membership number (rule P-b). "F" next to 14/02/1998 marks it as the DOB. "Exp: 03/29" is the Medicare card expiry, not a DOB. "WCH - 280056295" is the hospital code + UR number, so the hospital is "WCH" and 280056295 is NOT the Medicare number.

        Example 4 (wristband, US-style date, admission date present)
        Sticker text:
        JANE Q. PATIENT
        PT 0803820        MR 356129
        AD 04/02/2007   O   LB   RM# 123
        M   42Y     DOB 03/17/1965   FC8
        Correct response:
        {"patient_name": "Jane Q. Patient", "dob": "17/03/1965", "medicare_number": null, "health_fund": null, "health_fund_membership_number": null, "hospital_name": null}
        Why: "AD 04/02/2007" is the admission date. DOB "03/17/1965" must be month/day because 17 cannot be a month (rule H). PT / MR numbers are not Medicare. "RM# 123" is a room, not a hospital.

        Example 5 (comma "SURNAME, First" layout, non-Medicare health number)
        Sticker text:
        CSTTESTACUTE, THREE           Inpatient
        BCPHN: 9875841866     DOB: 02-JAN-1986    F
        MRN: 740002942        Encounter#: 7400000005160
        Correct response:
        {"patient_name": "Three Csttestacute", "dob": "02/01/1986", "medicare_number": null, "health_fund": null, "health_fund_membership_number": null, "hospital_name": null}
        Why: The part before the comma is the surname (rule 9b). "BCPHN" is not a Medicare number (rule K). MRN and Encounter# are hospital numbers. "Inpatient" is not a hospital name.

        Example 6 (patient is herself a doctor; another doctor is staff; multiple dates → oldest)
        Sticker text:
        DR SMITH
        Alison Frances
        25/12/1985
        18 Killicoat Street
        Unley SA 5061
        Dr N Denton
        Female
        17/11/2025
        Medibank Private 7712345B
        Correct response:
        {"patient_name": "Alison Frances Smith", "dob": "25/12/1985", "medicare_number": null, "health_fund": "Medibank", "health_fund_membership_number": null, "hospital_name": null}
        Why: "DR" belongs to the patient (rule 5) and "SMITH" is the surname (rule 9a). "Dr N Denton" is staff. 17/11/2025 is a recent visit date. "Medibank Private" maps to "Medibank". "7712345B" has no "Pol No" label, so the membership number is null. The address is not a hospital.

        Example 7 (Queensland sticker: "Insurance:" label, "Pol No", labeled 11-digit Medicare, doctor written "Surname, Dr. First")
        Sticker text:
        UR NO: 4139787             8 Westminster Cresent Raceview      MATER
        MICHEL                     4305                                HEALTH
        Sasha Chiara               0424466029
        16/05/1999 Female          Loh, Dr. Vincent
        ||||||||||||||||           M/C: 44600193121
        Insurance: QLD Teachers    HCC: N PEN: N                       2000E1976966
        Union Health-(AHSA)
        Pol No: 70005322
        Correct response:
        {"patient_name": "Sasha Chiara Michel", "dob": "16/05/1999", "medicare_number": "44600193121", "health_fund": "QLD Teachers Union Health", "health_fund_membership_number": "70005322", "hospital_name": "Mater Health"}
        Why: "MICHEL" is the surname on top (rule 9a). "Loh, Dr. Vincent" is the doctor, not the patient (rule 6). Health fund is the full text after "Insurance:" joined across two lines, without "-(AHSA)" (rule N). "Pol No: 70005322" is the membership number (rule P). "0424466029" is a phone number and "4139787" is the UR number. "MATER HEALTH" is the hospital.

        Example 8 (South Australian sheet of repeated stickers, UNLABELED 11-digit Medicare)
        Sticker text (several copies, only the middle one is sharp):
        MS ALEXAKIS                419573
        Panagiota                  Dr T Turnbull
        25/04/1990                 Female
        8A Adnunda Place           Orthodox - Coptic
        Beaumont SA 5066           51798404411
        0435 771 338               03/12/2026
        AMA 446100                 ||||||||||||||||
        Calvary Nth Adelaide       CNA-419573
        Correct response:
        {"patient_name": "Panagiota Alexakis", "dob": "25/04/1990", "medicare_number": "51798404411", "health_fund": "AMA", "health_fund_membership_number": "446100", "hospital_name": "Calvary Nth Adelaide"}
        Why: "MS" is stripped and "ALEXAKIS" is the surname (rules 5, 9a). "51798404411" has exactly 11 digits, so it is the Medicare number even without a label (rule I-b). "0435 771 338" is a phone number. 03/12/2026 is a recent date, 25/04/1990 is the DOB. "Dr T Turnbull" is staff. "AMA 446100" → health fund "AMA", membership number "446100" (rule P2). "Orthodox - Coptic" is religion, not a health fund. "419573" / "CNA-419573" are hospital numbers. "Calvary Nth Adelaide" is the hospital.

        Example 9 (same South Australian layout, another patient's sticker partly visible behind it)
        Photo text: a cut-off sticker at the top ("NGUYEN", "Ha Nhu", "407710", "Dr T Turnbull") and, in front of it, the complete sticker:
        DR WEIGHTMAN               307166
        Alison Catherine           Dr N Denton
        29/11/1988                 Female
        18 Killicoat Street        Catholic
        Unley SA 5061              51340624371
        0431 037 140               17/11/2025
        HCF 75360349               ||||||||||||||||
        Calvary Nth Adelaide       CNA-307166
        Correct response:
        {"patient_name": "Alison Catherine Weightman", "dob": "29/11/1988", "medicare_number": "51340624371", "health_fund": "HCF", "health_fund_membership_number": "75360349", "hospital_name": "Calvary Nth Adelaide"}
        Why: read only the complete front sticker and ignore the cut-off NGUYEN sticker (rule 3). "DR" is the patient's own title and is stripped (rule 5). "51340624371" has exactly 11 digits → Medicare number (rule I-b), even though it has no label and another sticker overlaps. "0431 037 140" is a phone number. "HCF 75360349" → fund "HCF", membership "75360349" (rule P-b).
        PROMPT;
    }
}
