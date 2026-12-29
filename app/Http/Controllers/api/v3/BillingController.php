<?php

namespace App\Http\Controllers\api\v3;

use App\Http\Controllers\api\v1\BaseApiController;

use App\Http\Controllers\Controller;
use App\Mail\V3\ResendBillingDetails;
use App\Mail\V3\SendBillingDetails;
use App\Models\Billing;
use App\Models\Cart;
use App\Models\PatientDetails;
use App\Models\Service;
use App\Models\ServiceCategories;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
class BillingController extends BaseApiController
{


    public function createBilling(Request $request)
    {
        $userId = Auth::id();

        // Validate input
        $validator = Validator::make($request->all(), [
            // 'notes' => 'required',
            'patient_id' => 'required|integer|exists:' . config('tables.patient_details') . ',id',
            'is_continue' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), [], 422);
        }

        // Get UTC offset from headers (in seconds)
        $utcOffsetInSeconds = $request->header('UtcOffsetInSecond');
        // Convert to integer if exists
        $utcOffsetInSeconds = $utcOffsetInSeconds ? (int)$utcOffsetInSeconds : null;

        // Verify patient belongs to this user
        $patient = PatientDetails::where('id', $request->patient_id)
            ->where('user_id', $userId)
            ->first();

        if (!$patient) {
            return $this->sendError("Invalid patient or unauthorized access.", [], 401);
        }

        // Fetch all cart items of this patient
        $cartItems = Cart::where('patient_id', $request->patient_id)->with('service')->get();

        if ($cartItems->isEmpty()) {
            return $this->sendError("No items found in cart for this patient.", [], 404);
        }

        $isContinue = $request->is_continue ?? false;

        // Check for suggested items if is_continue is false
        if (!$isContinue) {
            $suggestedServices = [];
            $allSuggestedIds = [];

            foreach ($cartItems as $item) {
                $service = $item->service;

                if ($service && !empty($service->suggested_items)) {
                    // Get suggested service IDs
                    $suggestedIds = explode(',', $service->suggested_items);
                    $suggestedIds = array_map('trim', $suggestedIds);
                    $suggestedIds = array_unique($suggestedIds);

                    // Check if any suggested service is NOT in cart
                    $cartServiceIds = $cartItems->pluck('service_id')->toArray();
                    $missingSuggestedIds = array_diff($suggestedIds, $cartServiceIds);

                    if (!empty($missingSuggestedIds)) {
                        //Filter out IDs that were already suggested by previous services
                        $newMissingSuggestedIds = array_diff($missingSuggestedIds, $allSuggestedIds);

                        if (!empty($newMissingSuggestedIds)) {
                            //Add these IDs to the global tracking array
                            $allSuggestedIds = array_merge($allSuggestedIds, $newMissingSuggestedIds);

                            // Fetch missing suggested services
                            $missingSuggestedServices = Service::whereIn('id', $newMissingSuggestedIds)
                                ->select('id', 'service_name', 'service_code', 'mbs_price', 'ama_price', 'description')
                                ->get()
                                ->map(function ($service) use ($request) {
                                    // Check if this service is already in cart and get its quantity
                                    $cartItem = Cart::where('patient_id', $request->patient_id)
                                        ->where('service_id', $service->id)
                                        ->first();

                                    $quantity = $cartItem ? $cartItem->quantity : 0;

                                    return [
                                        'id' => $service->id,
                                        'service_name' => $service->service_name,
                                        'service_code' => $service->service_code,
                                        'mbs_price' => $service->mbs_price,
                                        'ama_price' => $service->ama_price,
                                        'description' => $service->description,
                                        'quantity' => $quantity
                                    ];
                                })
                                ->toArray();

                            if (!empty($missingSuggestedServices)) {
                                $suggestedServices[] = [
                                    'current_service_id' => $service->id,
                                    'current_service_code' => $service->service_code,
                                    'current_service_name' => $service->service_name,
                                    'suggested_services' => $missingSuggestedServices
                                ];
                            }
                        }
                    }
                }
            }

            // If there are suggested services, return them
            if (!empty($suggestedServices)) {
                return response()->json([
                    'success' => false,
                    'is_suggested' => true,
                    'message' => 'There are suggested services that might be relevant for billing.',
                    'data' => [
                        'suggested_items' => $suggestedServices
                    ]
                ], 409);
            }
        }

        $invoice_number = 'MBS' . random_int(10000, 99999);
        // Proceed with billing
        $billingData = [];

        foreach ($cartItems as $item) {
            // Fetch service to get the prices
            $service = Service::find($item->service_id);
            if (!$service) continue;

            $billingData[] = [
                'user_id'    => $userId,
                'patient_id' => $request->patient_id,
                'service_id' => $item->service_id,
                'invoice_no'  => $invoice_number,
                'location' => $patient->location,
                'mbs_price'  => $service->mbs_price ?? 0,
                'ama_price'  => $service->ama_price ?? 0,
                'quantity'   => $item->quantity,
                'description' => $request->notes,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        try {
            // START TRANSACTION (ADDED)
            DB::beginTransaction();

            //  LOCK USER ROW & CHECK BILL COUNT (ADDED)
            $user = User::lockForUpdate()->find($userId);

            if ($user->bill_count <= 0) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Your billing limit has been exhausted. Please upgrade your plan.',
                ], 404);
            }

            // Insert everything into billing table
            Billing::insert($billingData);

            // DECREMENT BILL COUNT BY 1
            $user->decrement('bill_count', 1);

            // Remove all cart items of this patient
            Cart::where('patient_id', $request->patient_id)->delete();

            // Remove timestamps from response
            $responseData = collect($billingData)->map(function ($item) {
                unset($item['created_at'], $item['updated_at']);
                return $item;
            })->values();

            // Get patient details
            $patient = PatientDetails::find($request->patient_id);

            // Send email to the user with billing details
            $user = User::find($userId);
            if (!empty($user->billing_email)) {
                try {
                    // DECRYPT PATIENT DATA FOR EMAIL
                    $decryptedPatient = clone $patient;
                    $decryptedPatient->patient_name = decryptAES($patient->patient_name);
                    if ($patient->medicare_number) {
                        $decryptedPatient->medicare_number = decryptAES($patient->medicare_number);
                    }
                    if ($patient->health_fund) {
                        $decryptedPatient->health_fund = decryptAES($patient->health_fund);
                    }
                    if ($patient->health_fund_membership_number) {
                        $decryptedPatient->health_fund_membership_number = decryptAES($patient->health_fund_membership_number);
                    }
                    if ($patient->dob) {
                        $decryptedPatient->dob = decryptAES($patient->dob);  // This should now be readable date
                    }
                    if ($patient->hospital_ur_number) {
                        $decryptedPatient->hospital_ur_number = decryptAES($patient->hospital_ur_number);
                    }
                    if ($patient->location) {
                        $decryptedPatient->location = decryptAES($patient->location);
                    }

                    // DECRYPT SERVICES DATA FOR EMAIL
                    $BillingData = collect($billingData)->map(function ($billing) {
                        $service = Service::find($billing['service_id']);
                        if ($service) {
                            $service->service_name = $service->service_name;
                            $service->service_code = $service->service_code;
                            $service->description =  $service->description;
                            $service->quantity = $billing['quantity'];
                            $service->mbs_price = $billing['mbs_price'];
                            $service->ama_price = $billing['ama_price'];
                            $service->notes = $billing['description'];
                            $service->date = $billing['created_at'];
                            $service->time = date('h:i A', strtotime($billing['created_at']));
                        }
                        return $service;
                    })->filter()->values()->toArray();

                    // Get first service for email
                    $firstService = !empty($BillingData) ? $BillingData[0] : null;

                    // // Send email with decrypted data
                    // Mail::to($user->billing_email)
                    //     ->send(new SendBillingDetails($user, $decryptedPatient, $BillingData, $invoice_number, $firstService));

                    // Send email with decrypted data
                    $mailable = new SendBillingDetails($user, $decryptedPatient, $BillingData, $invoice_number, $firstService, $utcOffsetInSeconds);
                    // One email: primary in To, extra billing addresses in CC
                    $recipients = $user->billingRecipients();
                    Mail::to($recipients['to'])->cc($recipients['cc'])->send($mailable);

                    // Get the PDF path from the mailable
                    $pdfPath = $mailable->pdfPath;
                } catch (\Exception $e) {
                    Log::warning('Billing email failed', [
                        'email' => $user->billing_email,
                        'error' => $e->getMessage()
                    ]);
                }
            }


            // Update all billing records with PDF path
            if ($pdfPath) {
                Billing::where('invoice_no', $invoice_number)->update([
                    'pdf_path' => $pdfPath
                ]);
            }


            $patient->is_billed = 0;
            $patient->save();
            DB::commit();

            return response()->json([
                'success' => true,
                'is_suggested' => false,
                'data' => $responseData,
                'message' => 'Billing created successfully'
            ], 200);
        } catch (Exception $e) {
            Log::error('Something Went Wrong while inserting bill', [$e->getMessage()]);
            return $this->sendError('Something went Wrong', [], 500);
        }
    }

    public function billingHistory(Request $request)
    {
        $userId = Auth::id();

        // Validate optional filters
        $validator = Validator::make($request->all(), [
            'start_at' => 'nullable|date_format:d-m-Y',
            'end_at'   => 'nullable|date_format:d-m-Y',
            'search'   => 'nullable|string'
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), [], 422);
        }

        // Parse dates
        try {
            $startAt = $request->start_at
                ? Carbon::createFromFormat('d-m-Y', $request->start_at)->startOfDay()
                : null;

            $endAt = $request->end_at
                ? Carbon::createFromFormat('d-m-Y', $request->end_at)->endOfDay()
                : null;
        } catch (\Exception $e) {
            return $this->sendError('Invalid date format. Use dd-mm-yyyy.', [], 422);
        }

        if ($startAt && $endAt && $startAt->gt($endAt)) {
            return $this->sendError('start_at must be before or equal to end_at.', [], 422);
        }

        // Billing query filtered by date
        $billingQuery = Billing::where('user_id', $userId);

        if ($startAt) {
            $billingQuery->where('created_at', '>=', $startAt);
        }

        if ($endAt) {
            $billingQuery->where('created_at', '<=', $endAt);
        }

        // Get patient IDs with billing
        $patientIds = $billingQuery->pluck('patient_id')->unique();

        if ($patientIds->isEmpty()) {
            return $this->sendError("No billing history found.", [], 404);
        }

        // Fetch patients (NO name filter here)
        $patients = PatientDetails::where('user_id', $userId)
            ->whereIn('id', $patientIds)
            ->orderBy('id', 'desc')
            ->get([
                'id',
                'patient_name',
                'dob',
                'gender',
                'medicare_number',
                'health_fund',
                'health_fund_membership_number',
                'hospital_ur_number'
            ]);

        // SEARCH ONLY (decrypt temporarily, DO NOT modify model)
        if ($request->search) {
            $search = strtolower($request->search);

            $patients = $patients->filter(function ($patient) use ($search) {
                try {
                    $decryptedName = $patient->patient_name
                        ? decryptAES($patient->patient_name)
                        : '';

                    return stripos($decryptedName, $search) !== false;
                } catch (\Exception $e) {
                    Log::warning('Patient name decryption failed during search', [
                        'patient_id' => $patient->id
                    ]);
                    return false;
                }
            })->values();
        }

        if ($patients->isEmpty()) {
            return $this->sendError("No billing history found.", [], 404);
        }

        // Add "added_on"
        $patients = $patients->map(function ($patient) use ($userId) {

            $firstBilling = Billing::where('user_id', $userId)
                ->where('patient_id', $patient->id)
                ->orderBy('created_at', 'DESC')
                ->first();

            $patient->added_on = $firstBilling ? $firstBilling->created_at : null;

            return $patient;
        });

        return $this->sendResponse($patients, "Billing history fetched successfully.");
    }



    public function billingSummary(Request $request)
    {
        $userId = Auth::id();

        // Validate request
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required|integer|exists:' . config('tables.patient_details') . ',id',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), [], 422);
        }

        // Check patient belongs to logged-in user
        $patient = PatientDetails::where('id', $request->patient_id)
            ->where('user_id', $userId)
            ->first();

        if (!$patient) {
            return $this->sendError("Invalid patient or unauthorized access.", [], 401);
        }

        // Fetch all billing entries for this patient
        $billingItems = Billing::with([
            'service' => function ($q) {
                $q->select('id', 'service_name', 'mbs_price', 'ama_price', 'service_code', 'description');
            }
        ])
            ->where('user_id', $userId)
            ->where('patient_id', $request->patient_id)
            ->orderBy('created_at', 'DESC')
            ->get([
                'id',
                'service_id',
                'quantity',
                'mbs_price',
                'ama_price',
                'created_at',
                'description'
            ]);

        if ($billingItems->isEmpty()) {
            return $this->sendError("No billing summary found for this patient.", [], 404);
        }

        // Get notes from the first billing item (since it's same for all)
        $patientNotes = $billingItems->first()->description ?? null;

        // Format response - WITHOUT notes in each item
        $summary = $billingItems->map(function ($item) {
            return [
                'billing_id' => $item->id,
                'service_id' => $item->service_id,
                'service_name' => $item->service->service_name ?? null,
                'service_description' => $item->service->description ?? null,
                'service_code'  => $item->service->service_code ?? null,
                'mbs_price' => $item->mbs_price,
                'ama_price' => $item->ama_price,
                'quantity' => $item->quantity,
                'total_mbs' => $item->mbs_price * $item->quantity,
                'total_ama' => $item->ama_price * $item->quantity,
                // 'added_on' => Carbon::parse($item->created_at)->format('d/m/Y, h:i A'),
                'added_on' => $item->created_at,
                // Removed 'notes' from here
            ];
        });

        return $this->sendResponse([
            'patient' => [
                'id'    => $patient->id,
                'name'  => $patient->patient_name,
                'dob'   => $patient->dob,
                'gender' => $patient->gender,
                'medicare_number' => $patient->medicare_number,
                'health_fund' => $patient->health_fund,
                'health_fund_membership_number' => $patient->health_fund_membership_number,
                'hospital_ur_number' => $patient->hospital_ur_number,
            ],
            'billing_summary' => $summary,
            'notes' => $patientNotes // Single notes field at top level
        ], "Billing summary fetched successfully.");
    }

    public function resendBillingEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'patient_id' => 'required',
        ]);

        if ($validator->fails()) {
            return $this->sendError($validator->errors()->first(), [], 422);
        }

        try {

            $userId = Auth::id();

            if (is_numeric($request->patient_id)) {

                $patient = PatientDetails::where('user_id', $userId)
                    ->where('id', $request->patient_id)
                    ->first();

            } else {

                $patient = PatientDetails::where('user_id', $userId)
                    ->where('local_id', $request->patient_id)
                    ->first();
            }

            if (! $patient) {
                return $this->sendError("Patient not found.", [], 404);
            }

            $patientId = $patient->id;

            /**
             * =========================================
             * GET BILLINGS GROUPED BY INVOICE
             * =========================================
             */
            $billings = Billing::where('patient_id', $patientId)
                ->orderBy('invoice_no')
                ->get()
                ->groupBy('invoice_no');

            if ($billings->isEmpty()) {
                return $this->sendError("No billing records found.", [], 404);
            }

            $user = User::find($userId);

            if (! $user || empty($user->billing_email)) {
                return $this->sendError("Billing email not configured.", [], 400);
            }

            $decryptedPatient = clone $patient;
            $decryptedPatient->patient_name = decryptAES($patient->patient_name);
            $decryptedPatient->dob = $patient->dob ? decryptAES($patient->dob) : null;
            $decryptedPatient->medicare_number = $patient->medicare_number ? decryptAES($patient->medicare_number) : null;
            $decryptedPatient->health_fund = $patient->health_fund ? decryptAES($patient->health_fund) : null;
            $decryptedPatient->health_fund_membership_number =
                $patient->health_fund_membership_number
                    ? decryptAES($patient->health_fund_membership_number)
                    : null;
            $decryptedPatient->hospital_ur_number =
                $patient->hospital_ur_number ? decryptAES($patient->hospital_ur_number) : null;
            $decryptedPatient->location =
                $patient->location ? decryptAES($patient->location) : null;

            /**
             * HANDLE MULTIPLE INVOICES
             */
            foreach ($billings as $invoiceNo => $items) {

                $firstBilling = $items->first();

                // Checks S3 first, then the old local folders (bills from before S3)
                if (! \App\Services\BillingPdfStorage::exists($firstBilling->pdf_path)) {
                    continue;
                }

                $services = $items->map(function ($billing) {

                    $service = Service::find($billing->service_id);
                    if (! $service) return null;

                    return [
                        'service_name' => $service->service_name,
                        'service_code' => $service->service_code,
                        'description'  => $service->description,
                        'quantity'     => $billing->quantity,
                        'mbs_price'    => $billing->mbs_price,
                        'ama_price'    => $billing->ama_price,
                        'notes'        => $billing->description,
                        'date'         => $billing->created_at,
                        'time'         => $billing->created_at->format('h:i A'),
                    ];
                })->filter()->values()->toArray();

                if (empty($services)) {
                    continue;
                }

                $recipients = $user->billingRecipients();
                Mail::to($recipients['to'])->cc($recipients['cc'])->send(
                    new ResendBillingDetails(
                        $user,
                        $decryptedPatient,
                        $services,
                        $invoiceNo,
                        $services[0],
                        $firstBilling->pdf_path,        // S3 key (or old local path)
                        $firstBilling->photo_pdf_path   // S3 key or null
                    )
                );
            }

            return response()->json([
                'success' => true,
                'message' => 'Billing email resent successfully with existing PDF.'
            ], 200);

        } catch (\Throwable $e) {

            Log::error('Resend billing email failed', [
                'patient_id' => $request->patient_id,
                'error' => $e->getMessage()
            ]);

            return $this->sendError('Failed to resend billing email.', [], 500);
        }
    }


}
