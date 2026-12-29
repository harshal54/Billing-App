<?php

namespace App\Http\Controllers\api\v3;

use App\Http\Controllers\api\v1\BaseApiController;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceCategories;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Jobs\V3\SendBillingEmailJob;
use App\Services\BillPhotoService;

class OnlineOfflineController extends BaseApiController
{
    public function push(Request $request)
    {
        $results = [];
        $userId = $request->user()->id;

        $invoiceMap      = []; // client apiInvoice => generated invoice_no (dedupe cache)
        $invoicePatients = []; // generated invoice_no => patient_id (for PDF/email loop)
        $invoicePhotos   = []; // generated invoice_no => collected photos (see collectInvoicePhotos)
        $photoFilesTaken = []; // client invoice_no => multipart files already read

        $priority = [
            'patient_details' => 1,
            'cart' => 2,
            'billing' => 3,
        ];

        $changes = $request->changes ?? [];

        // multipart/form-data requests (used when sending photo files) carry
        // `changes` as a JSON string
        if (is_string($changes)) {
            $changes = json_decode($changes, true) ?: [];

            // Laravel's ConvertEmptyStringsToNull middleware only cleans normal
            // request fields — not a JSON string we decode ourselves. Do the same
            // here so multipart pushes behave exactly like JSON pushes
            // (e.g. "ama_price": "" → null, otherwise MySQL strict mode rejects it).
            array_walk_recursive($changes, function (&$value) {
                if (is_string($value) && trim($value) === '') {
                    $value = null;
                }
            });
        }

        // Diagnostics: did this push carry any photos at all?
        $base64PhotoCount = collect($changes)->sum(
            fn ($c) => is_array($c['data']['photos'] ?? null) ? count($c['data']['photos']) : (empty($c['data']['photos']) ? 0 : 1)
        );
        $photoFileKeys = is_array($request->file('photos')) ? array_keys($request->file('photos')) : [];
        if ($base64PhotoCount || $photoFileKeys) {
            Log::info('Push received with photos', [
                'user_id' => $userId,
                'base64_photos' => $base64PhotoCount,
                'multipart_invoice_keys' => $photoFileKeys,
                'billing_invoice_nos' => collect($changes)
                    ->where('tableName', 'billing')->pluck('data.invoice_no')->unique()->values()->all(),
            ]);
        }

        usort($changes, function ($a, $b) use ($priority) {
            return ($priority[$a['tableName']] ?? 99)
                <=> ($priority[$b['tableName']] ?? 99);
        });

        foreach ($changes as $change) {

            $config = sync_table_config($change['tableName']);
            if (! $config) {
                $results[] = [
                    'recordId' => $change['recordId'],
                    'error' => "Unknown table {$change['tableName']}",
                ];
                continue;
            }

            $modelClass = $config['model'];

            try {

                DB::beginTransaction();
                $record = null;

                switch ($change['operation']) {

                    /**
                     * =========================================
                     * CREATE
                     * =========================================
                     */
                    case 'CREATE':

                        /**
                         * PATIENT CREATE (OFFLINE SAFE)
                         */
                        if ($change['tableName'] === 'patient_details') {

                            $existing = $modelClass::where('user_id', $userId)
                                ->where('local_id', $change['recordId'])
                                ->first();

                            if ($existing) {
                                $record = $existing;
                                break;
                            }

                            $record = $modelClass::create([
                                'user_id' => $userId,
                                'local_id' => $change['recordId'],
                                'patient_name' => $change['data']['patient_name'],
                                'dob' => $change['data']['dob'],
                                'gender' => $change['data']['gender'] ?? 'Male',
                                'hospital_ur_number' => $change['data']['hospital_ur_number'] ?? null,
                                'medicare_number' => $change['data']['medicare_number'] ?? null,
                                'health_fund' => $change['data']['health_fund'] ?? null,
                                'health_fund_membership_number' => $change['data']['health_fund_membership_number'] ?? null,
                                'location' => $change['data']['location'] ?? null,
                            ]);

                            break;
                        }

                         /**
                         * FAVOURITES CREATE
                         */
                        if ($change['tableName'] === 'favourites') {

                            $record = $modelClass::create([
                                'user_id'    => $userId,
                                'service_id' => $change['data']['service_id'],
                            ]);

                            break;
                        }

                        /**
                         * CART CREATE
                         */
                        if ($change['tableName'] === 'cart') {

                            if (!empty($change['data']['patient_id'])) {

                                $patient = \App\Models\PatientDetails::where('user_id', $userId)
                                    ->where('local_id', $change['data']['patient_id'])
                                    ->first();

                                if ($patient) {
                                    $change['data']['patient_id'] = $patient->id;
                                }
                            }

                            $record = $modelClass::create([
                                'patient_id' => $change['data']['patient_id'],
                                'service_id' => $change['data']['service_id'],
                                'quantity' => max(1, (int)($change['data']['quantity'] ?? 1)),
                            ]);

                            break;
                        }

                        /**
                         * BILLING CREATE (FIXED VERSION)
                         */
                        if ($change['tableName'] === 'billing') {

                            if (!empty($change['data']['patient_id'])) {

                                $patient = \App\Models\PatientDetails::where('user_id', $userId)
                                    ->where('local_id', $change['data']['patient_id'])
                                    ->first();

                                if ($patient) {
                                    $change['data']['patient_id'] = $patient->id;
                                }
                            }

                            if (!empty($change['data']['bill_created_at'])) {
                                $value = $change['data']['bill_created_at'];
                                if (is_numeric($value)) {
                                    $change['data']['bill_created_at'] =
                                        \Carbon\Carbon::createFromTimestamp((int) $value);
                                } else {
                                    $change['data']['bill_created_at'] =
                                        \Carbon\Carbon::parse($value);
                                }
                            }

                            // Code added on 15 june for INV-01 generate
                            $apiInvoice = $change['data']['invoice_no'] ?? uniqid();

                            // using the dedicated $invoiceMap array.
                            if (isset($invoiceMap[$apiInvoice])) {

                                $invoiceNo = $invoiceMap[$apiInvoice];

                            } else {

                                DB::beginTransaction();

                                $counter = \App\Models\InvoiceCounter::where('user_id', $userId)
                                    ->lockForUpdate()
                                    ->first();

                                if (!$counter) {
                                    $counter = \App\Models\InvoiceCounter::create([
                                        'user_id' => $userId,
                                        'last_number' => 0
                                    ]);
                                }

                                $nextNumber = $counter->last_number + 1;
                                $counter->update([
                                    'last_number' => $nextNumber
                                ]);
                                $invoiceNo = 'INV-' . str_pad($nextNumber, 2, '0', STR_PAD_LEFT);
                                DB::commit();
                                $invoiceMap[$apiInvoice] = $invoiceNo;
                                Log::info('Added the DATA', [
                                    'passing in array' => $invoiceMap[$apiInvoice]
                                ]);
                            }

                            //  CHECK IF INVOICE EXISTS
                            $invoiceExists = \App\Models\Billing::where('user_id', $userId)
                                ->where('invoice_no', $invoiceNo)
                                ->exists();

                            // CREATE BILLING
                            $record = $modelClass::create([
                                'user_id' => $userId,
                                'patient_id' => $change['data']['patient_id'],
                                'service_id' => $change['data']['service_id'],
                                'quantity' => $change['data']['quantity'],
                                'mbs_price' => $change['data']['mbs_price'] ?? null,
                                'ama_price' => $change['data']['ama_price'] ?? null,
                                'description' => $change['data']['description'] ?? null,
                                'invoice_no' => $invoiceNo,
                                'location' => $change['data']['location'] ?? null,
                                'service_datetime' => $change['data']['service_datetime'] ?? now(),
                                'bill_created_at' => $change['data']['bill_created_at'] ?? now(),
                                'pdf_path' => null,
                            ]);

                            //  DECREMENT BILL COUNT ONLY ONCE
                            if (!$invoiceExists) {

                                \App\Models\User::where('id', $userId)
                                    ->whereNotNull('bill_count')
                                    ->update([
                                        'bill_count' => DB::raw('GREATEST(bill_count - 1, 0)')
                                    ]);
                            }

                            // FIX 3a: store patient against the generated invoice number
                            // in the dedicated $invoicePatients array (no longer reusing
                            // the dedupe array, which previously mixed two meanings).
                            $invoicePatients[$invoiceNo] = $record->patient_id;

                            // BILL PHOTOS (online only — offline syncs simply send none)
                            $this->collectInvoicePhotos(
                                $request,
                                $change,
                                (string) $apiInvoice,
                                $invoiceNo,
                                $invoicePhotos,
                                $photoFilesTaken
                            );

                            break;
                        }

                        break;

                    /**
                     * =========================================
                     * UPDATE
                     * =========================================
                     */
                    case 'UPDATE':

                    if ($change['tableName'] === 'patient_details') {

                        $record = $modelClass::where('user_id', $userId)
                            ->where('local_id', $change['data']['id'])
                            ->firstOrFail();

                        $record->update([
                            'is_billed' => (bool) $change['data']['is_billed'],
                        ]);

                        break;
                    }


                    if ($change['tableName'] === 'cart') {

                        $record = $modelClass::where('patient_id', $change['data']['patient_id'])
                            ->where('service_id', $change['data']['service_id'])
                            ->firstOrFail();

                        $record->update([
                            'quantity' => max(1, (int) $change['data']['quantity']),
                        ]);

                        break;
                    }

                    $record = $modelClass::findOrFail($change['data']['id']);
                    $record->update($change['data']);

                    break;


                    /**
                     * =========================================
                     * DELETE
                     * =========================================
                     */
                    case 'DELETE':

                        if ($change['tableName'] === 'favourites') {

                            $record = $modelClass::where('id', $change['data']['id'])
                                ->where('user_id', $userId)
                                ->firstOrFail();

                            $record->delete();
                            break;
                        }


                         if ($change['tableName'] === 'patient_details') {

                                $patient = \App\Models\PatientDetails::where('user_id', $userId)
                                    ->where(function ($q) use ($change) {
                                        $q->where('id', $change['data']['id'])
                                        ->orWhere('local_id', $change['data']['id']);
                                    })
                                ->first();

                                // delete related
                                \App\Models\Cart::where('patient_id', $patient->id)->delete();
                                \App\Models\Billing::where('patient_id', $patient->id)->delete();

                                // delete patient
                                $patient->delete();

                                $record = $patient;
                                break;
                        }

                       if ($change['tableName'] === 'billing') {

                            $patientId = $change['data']['id'];

                            if (!is_numeric($patientId)) {
                                $record = (object)[
                                    'id' => $patientId,
                                    'updated_at' => now()
                                ];
                                break;
                            }

                            \App\Models\Billing::where('patient_id', $patientId)
                                ->where('user_id', $userId)
                                ->delete();

                            \App\Models\PatientDetails::where('id', $patientId)
                                ->where('user_id', $userId)
                                ->delete();

                            $record = (object)[
                                'id' => $patientId,
                                'updated_at' => now()
                            ];

                            break;
                        }

                        $record = $modelClass::findOrFail($change['data']['id']);
                        $record->delete();
                        break;
                }

                DB::commit();

                $results[] = [
                    'recordId' => $change['recordId'],
                    'serverId' => $record->id ?? null,
                    'serverUpdatedAt' => $record->updated_at->timestamp ?? now()->timestamp,
                    'error' => null,
                ];

            } catch (\Throwable $e) {

                DB::rollBack();

                $results[] = [
                    'recordId' => $change['recordId'],
                    'error' => $e->getMessage(),
                ];
            }
        }

        /**
         * =========================================
         * PDF + EMAIL
         * =========================================
         */
        // FIX 3b: iterate the dedicated $invoicePatients map.
        foreach ($invoicePatients as $invoiceNo => $patientId) {

            try {

                $billings = \App\Models\Billing::where('invoice_no', $invoiceNo)
                    ->where('user_id', $userId)
                    ->where('patient_id', $patientId)
                    ->get();

                if ($billings->isEmpty()) continue;

                $services = $billings->map(function ($billing) {

                    $service = \App\Models\Service::find($billing->service_id);
                    if (!$service) return null;

                    return [
                        'service_name' => $service->service_name,
                        'service_code' => $service->service_code,
                        'description'  => $service->description,
                        'quantity'     => $billing->quantity,
                        'mbs_price'    => $billing->mbs_price,
                        'ama_price'    => $billing->ama_price,
                        'notes'        => $billing->description,
                        'date'         => $billing->service_datetime ?? $billing->created_at
                    ];
                })->filter()->values()->toArray();

                if (empty($services)) continue;

                $patient = \App\Models\PatientDetails::find($patientId);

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

                $pdf = Pdf::loadView('emails.billing-pdf', [
                    'invoice_number' => $invoiceNo,
                    // 'billingDate'    => $billings->first()->created_at->format('d/m/Y h:i A'),
                    // 'billingDate' => $billings->first()
                    //     ->created_at
                    //     ->timezone('Australia/Melbourne')
                    //     ->format('d/m/Y h:i A'),
                    'billingDate' => $billings->first()->service_datetime,
                    'patient'        => $decryptedPatient,
                    'user'           => $request->user(),
                    'services'       => $services,
                ]);

                // Invoice PDF → private S3 (key saved in pdf_path)
                $filePath = \App\Services\BillingPdfStorage::put(
                    \App\Services\BillingPdfStorage::invoiceKey($userId, $invoiceNo),
                    $pdf->output()
                );

                // FIX 3d: same scoping concern applies to the pdf_path update — only
                // touch THIS user's rows for this invoice.
                \App\Models\Billing::where('invoice_no', $invoiceNo)
                    ->where('user_id', $userId)
                    ->update(['pdf_path' => $filePath]);

                // PHOTOS PDF (separate attachment). A photo problem never blocks the invoice email.
                $photoPdfPath = null;
                if (! empty($invoicePhotos[$invoiceNo]['photos'])) {
                    // 1. Build + save the photos PDF
                    try {
                        $photoPdfPath = BillPhotoService::buildPdf(
                            $userId,
                            $invoiceNo,
                            $decryptedPatient->patient_name,
                            $billings->first()->service_datetime,
                            $invoicePhotos[$invoiceNo]['photos']
                        );
                        $invoicePhotos[$invoiceNo]['attached'] = count($invoicePhotos[$invoiceNo]['photos']);
                    } catch (\Throwable $e) {
                        $photoPdfPath = null;
                        $invoicePhotos[$invoiceNo]['rejected'][] = 'Photos could not be added to the email.';
                        Log::error('Bill photos PDF failed', [
                            'invoice_no' => $invoiceNo,
                            'user_id' => $userId,
                            'error' => $e->getMessage(),
                        ]);
                    }

                    // 2. Remember it on the bill (for resend). A DB problem here
                    //    (e.g. migration not run) must NOT drop photos from the email.
                    if ($photoPdfPath) {
                        try {
                            \App\Models\Billing::where('invoice_no', $invoiceNo)
                                ->where('user_id', $userId)
                                ->update(['photo_pdf_path' => $photoPdfPath]);
                        } catch (\Throwable $e) {
                            Log::error('Bill photos: could not save photo_pdf_path (run the migration?)', [
                                'invoice_no' => $invoiceNo,
                                'user_id' => $userId,
                                'error' => $e->getMessage(),
                            ]);
                        }
                    }

                    Log::info('Bill photos processed', [
                        'invoice_no' => $invoiceNo,
                        'user_id' => $userId,
                        'attached' => $invoicePhotos[$invoiceNo]['attached'],
                        'rejected' => $invoicePhotos[$invoiceNo]['rejected'],
                        'photo_pdf_path' => $photoPdfPath,
                    ]);
                } elseif (! empty($invoicePhotos[$invoiceNo]['rejected'])) {
                    Log::warning('Bill photos all rejected', [
                        'invoice_no' => $invoiceNo,
                        'user_id' => $userId,
                        'rejected' => $invoicePhotos[$invoiceNo]['rejected'],
                    ]);
                }

                dispatch(new SendBillingEmailJob(
                    $userId,
                    $patientId,
                    $invoiceNo,
                    $services,
                    $filePath,
                    $photoPdfPath
                ));

            } catch (\Throwable $e) {
                Log::error('Invoice PDF/email failed', [
                    'invoice_no' => $invoiceNo,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'success' => true,
            'results' => $results,
            // One entry per bill that had photos sent with it
            'photos'  => collect($invoicePhotos)->map(fn ($bag, $invoiceNo) => [
                'client_invoice_no' => $bag['client_invoice_no'],
                'invoice_no'        => $invoiceNo,
                'attached'          => $bag['attached'],
                'rejected'          => $bag['rejected'],
            ])->values(),
        ];
    }

    /**
     * Collect photos for a bill from a billing CREATE change. Accepts:
     *  - JSON:      data.photos = ["<base64 or data:image/jpeg;base64,...>", ...]
     *  - multipart: files photos[<client invoice_no>][]
     * Photos may be sent on any/all rows of the same invoice; duplicates are
     * ignored and at most BillPhotoService::MAX_PHOTOS are kept per bill.
     */
    private function collectInvoicePhotos(
        Request $request,
        array $change,
        string $apiInvoice,
        string $invoiceNo,
        array &$invoicePhotos,
        array &$photoFilesTaken
    ): void {
        $incoming = []; // [bytes|null, error|null]

        $base64List = $change['data']['photos'] ?? [];
        foreach (is_array($base64List) ? $base64List : [$base64List] as $value) {
            $incoming[] = BillPhotoService::decodeBase64($value);
        }

        if (! isset($photoFilesTaken[$apiInvoice])) {
            $photoFilesTaken[$apiInvoice] = true;
            $allFiles = $request->file('photos');
            $files = is_array($allFiles) ? ($allFiles[$apiInvoice] ?? []) : [];
            foreach (is_array($files) ? $files : [$files] as $file) {
                $incoming[] = BillPhotoService::readUploadedFile($file);
            }
        }

        if (empty($incoming)) {
            return;
        }

        $bag = $invoicePhotos[$invoiceNo] ?? [
            'client_invoice_no' => $apiInvoice,
            'photos'   => [],
            'hashes'   => [],
            'attached' => 0,
            'rejected' => [],
        ];

        foreach ($incoming as [$bytes, $error]) {
            if ($error) {
                $bag['rejected'][] = $error;
                continue;
            }

            $hash = md5($bytes);
            if (isset($bag['hashes'][$hash])) {
                continue; // same photo sent on several rows of this bill
            }

            if (count($bag['photos']) >= BillPhotoService::MAX_PHOTOS) {
                $bag['rejected'][] = 'Maximum ' . BillPhotoService::MAX_PHOTOS . ' photos per bill. Extra photo ignored.';
                continue;
            }

            [$jpeg, $error] = BillPhotoService::normalize($bytes);
            if ($error) {
                $bag['rejected'][] = $error;
                continue;
            }

            $bag['hashes'][$hash] = true;
            $bag['photos'][] = $jpeg;
        }

        $invoicePhotos[$invoiceNo] = $bag;
    }


    public function pull(Request $request)
    {
        $timestamp = $request->lastSyncAt
            ? Carbon::createFromTimestamp($request->lastSyncAt)
            : Carbon::createFromTimestamp(0);

        $userId  = $request->user()->id;
        $changes = [];
        $tables = $request->input('tables', []);
        foreach ($tables as $table) {

            /**
             * MASTER DATA PULL (UNCHANGED)
             */
            if ($table === 'service_master') {

                $categories = ServiceCategories::whereNull('parent_id')
                    ->where('category_status', 1)
                    ->with('childrenRecursive')
                    ->orderByRaw("CASE WHEN order_number IS NULL THEN 1 ELSE 0 END")
                    ->orderBy('order_number', 'asc')
                    ->orderBy('category_name', 'asc')
                    ->get()
                    ->map(fn($category) => $this->mapCategoryWithChildren($category))
                    ->values();

                $services = Service::where('service_status', 1)
                    ->with(['categoryMap.category'])
                    ->withExists([
                        'favourites as is_favourite' => fn($q) => $q->where('user_id', $userId)
                    ])
                   ->orderByRaw("CASE WHEN order_number IS NULL THEN 1 ELSE 0 END")
                    ->orderBy('order_number', 'asc')
                    ->orderBy('service_name', 'asc')
                    ->get()
                    ->map(function ($service) {

                        $category = $service->categoryMap?->category;

                        return [
                            'type'            => 'service',
                            'id'              => $service->id,
                            'name'            => $service->service_name,
                            'service_code'    => $service->service_code,
                            'mbs_description' => $service->description,
                            'mbs_price'       => number_format($service->mbs_price, 2),
                            // 'mbs_price' => number_format((float) $service->mbs_price, 2, '.', ','),
                            'ama_price'       => $service->ama_price,
                            'excluded_items'  => $service->excluded_items,
                            'suggested_items' => $service->suggested_items,
                            'category_id'     => $category?->id,
                            'category_name'   => $category?->category_name,
                            'hierarchy'       => $category
                                ? $this->getCategoryHierarchy($category->id)
                                : [],
                            'is_favourite'    => (bool) $service->is_favourite,
                        ];
                    })
                    ->values();

                $changes[$table] = [
                    'categories' => $categories,
                    'services'   => $services,
                ];

                continue;
            }

            /**
             *  NORMAL SYNC TABLE FLOW
             */
            $config = sync_table_config($table);
            if (! $config) continue;

            $modelClass = $config['model'];
            $query      = $modelClass::query();

            /**
             * USER / PATIENT SCOPING
             */
            if ($config['user_scoped']) {

                switch ($config['scope_type'] ?? 'user') {

                    case 'user':
                        $query->where('user_id', $userId);
                        break;

                    case 'patient':
                        $patientIds = \App\Models\PatientDetails::where('user_id', $userId)
                            ->pluck('id');

                        $query->whereIn('patient_id', $patientIds);
                        break;
                }
            }

            /**
             * RELATIONS
             */
            if ($table === 'billing') {
                $query->with(['service', 'category']);
            }

            if ($table === 'services') {
                $query->with(['categoryMap.category']);
            }


            /**
             *  CREATED (created_at > lastSyncAt)
             */
            $created = (clone $query)
                ->where('created_at', '>', $timestamp)
                ->whereColumn('created_at', '=', 'updated_at') //  never updated
                ->get();

            /**
             *  UPDATED
             * updated_at > lastSyncAt
             * AND created_at <= lastSyncAt
             */
            $updated = (clone $query)
                ->where('updated_at', '>', $timestamp)
                ->where(function ($q) use ($timestamp) {
                    $q->whereColumn('created_at', '<', 'updated_at') //  was updated
                        ->orWhere('created_at', '<=', $timestamp);     //  created before sync
                })
                ->get();


            /**
             * FAVOURITES TRANSFORM
             */
            if ($table === 'favourites') {

                $transform = function ($collection) {
                    return $collection->map(fn($fav) => [
                        'id'         => $fav->id,
                        'service_id' => $fav->service_id,
                    ]);
                };

                $created = $transform($created);
                $updated = $transform($updated);
            }

            if ($table === 'patient_details') {

                $transform = function ($collection) {
                    return $collection->map(function ($row) {
                        return [
                            'id'         => $row->id,
                            'local_id'   => $row->local_id,
                            'user_id'    => $row->user_id,
                            'patient_name' => $row->patient_name,
                            'dob'        => $row->dob,
                            'gender'     => $row->gender,
                            'hospital_ur_number' => $row->hospital_ur_number,
                            'medicare_number' => $row->medicare_number,
                            'health_fund' => $row->health_fund,
                            'health_fund_membership_number' => $row->health_fund_membership_number,
                            'location'   => $row->location,
                            'is_billed'  => $row->is_billed,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ];
                    });
                };

                $created = $transform($created)->values()->toArray();
                $updated = $transform($updated)->values()->toArray();
            }

            /**
             *  SERVICES CATEGORY TRANSFORM
             */
            if ($table === 'services') {

                $transform = function ($collection) {
                    return $collection->map(function ($service) {

                        $category = $service->categoryMap?->category;

                        return [
                            'id'              => $service->id,
                            'service_name'    => $service->service_name,
                            'service_code'    => $service->service_code,
                            'description'     => $service->description,
                            'service_status'  => $service->service_status,
                            // 'mbs_price'       => number_format($service->mbs_price, 2),
                            'mbs_price'       => $service->mbs_price,
                            'ama_price'       => $service->ama_price,
                            'order_number'    => $service->order_number,
                            'excluded_items'  => $service->excluded_items,
                            'suggested_items' => $service->suggested_items,
                            'category_id'     => $category?->id,
                            'category_name'   => $category?->category_name,
                            'created_at'      => $service->created_at,
                            'updated_at'      => $service->updated_at,
                        ];
                    });
                };

                $created = $transform($created);
                $updated = $transform($updated);
            }

            if ($table === 'cart') {

                $transform = function ($collection) {
                    return $collection->map(function ($row) {

                        return [
                            'id'         => $row->id,
                            'patient_id' => get_local_patient_id($row->patient_id),
                            'service_id' => $row->service_id,
                            'quantity'   => $row->quantity,
                            'created_at' => $row->created_at,
                            'updated_at' => $row->updated_at,
                        ];
                    });
                };

                $created = $transform($created)->values()->toArray();
                $updated = $transform($updated)->values()->toArray();
            }

            if ($table === 'billing') {

                $transform = function ($collection) {
                    return $collection->map(function ($row) {
                        return [
                            'id'          => $row->id,
                            'user_id'     => $row->user_id,
                            // 'patient_id'  => $row->patient_id,
                            'patient_id'  => get_local_patient_id($row->patient_id),
                            'service_id'  => $row->service_id,
                            'quantity'    => $row->quantity,
                            'mbs_price'   => $row->mbs_price,
                            'ama_price'   => $row->ama_price,
                            'description' => $row->description,
                            'invoice_no'  => $row->invoice_no,
                            'location'    => $row->location,
                            'service_datetime'    => $row->service_datetime,
                            'pdf_path'    => $row->pdf_path,
                            'bill_created_at' => $row->bill_created_at
                                ? Carbon::parse($row->bill_created_at)->toISOString()
                                : null,
                            'created_at'  => $row->created_at,
                            'updated_at'  => $row->updated_at,
                        ];
                    });
                };

                $created = $transform($created)->values()->toArray();
                $updated = $transform($updated)->values()->toArray();
            }
            /**
             * DELETED (SOFT DELETE)
             */
            $deleted = [];
            if (
                $config['soft_deletes'] &&
                in_array(SoftDeletes::class, class_uses_recursive($modelClass))
            ) {
                $deleted = $modelClass::onlyTrashed()
                    ->where('deleted_at', '>', $timestamp)
                    ->pluck('id');
            }

            /**
             * CART COUNT (ONLY CHANGES AFTER lastSyncAt)
             */
            if ($table === 'cart') {

                $patientIds = \App\Models\PatientDetails::where('user_id', $userId)
                    ->pluck('id');

                $cartCount = $modelClass::whereIn('patient_id', $patientIds)
                    ->where(function ($q) use ($timestamp) {
                        $q->where('created_at', '>', $timestamp)
                            ->orWhere('updated_at', '>', $timestamp);
                    })
                    ->count();
            }

            /**
             * FINAL RESPONSE PER TABLE
             */
            $changes[$table] = [
                'created' => $created,
                'updated' => $updated,
                'deleted' => $deleted,
            ];

            if ($table === 'cart') {
                $changes[$table]['cart_count'] = $cartCount;
            }
        }

        return response()->json([
            'timestamp' => now()->timestamp,
            'changes'   => $changes,
        ]);
    }

    private function generateBillingPdfFromPush($billing)
    {
        try {
            $invoiceNo = $billing->invoice_no ?? 'INV-' . $billing->id;
            $fileName  = "billing_{$invoiceNo}.pdf";
            $filePath  = "billing/{$fileName}";

            $data = [
                'invoice_no' => $billing->invoice_no,
                'location'   => $billing->location,
                'description' => $billing->description,
                'quantity'   => $billing->quantity,
                'mbs_price'  => $billing->mbs_price,
                'ama_price'  => $billing->ama_price,
                'date'       => $billing->created_at->format('d/m/Y'),
                'time'       => $billing->created_at->format('h:i A'),
            ];

            $pdf = Pdf::loadView('pdf.billing-push', $data);
            Storage::disk('public')->put($filePath, $pdf->output());

            return $filePath;
        } catch (\Throwable $e) {
            Log::error('Billing PDF push failed', [
                'billing_id' => $billing->id,
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    private function mapCategoryWithChildren($category)
    {
        return [
            'type'      => 'category', // ADD THIS
            'id'        => $category->id,
            'name'      => $category->category_name,
            'parent_id' => $category->parent_id,
            'children'  => $category->childrenRecursive
                ? $category->childrenRecursive->map(function ($child) {
                    return $this->mapCategoryWithChildren($child);
                })->values()
                : [],
        ];
    }


    private function getCategoryHierarchy($categoryId)
    {
        $hierarchy = [];

        $category = ServiceCategories::find($categoryId);

        while ($category) {
            $hierarchy[] = [
                'id' => $category->id,
                'name' => $category->category_name,
            ];

            $category = $category->parent_id
                ? ServiceCategories::find($category->parent_id)
                : null;
        }

        return array_reverse($hierarchy); // root → leaf
    }
}
