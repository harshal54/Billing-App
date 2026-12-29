<?php

namespace App\Jobs;

use App\Mail\ResendBillingDetails;
use App\Models\User;
use App\Models\PatientDetails;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;

class SendBillingEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected int $userId;
    protected int $patientId;
    protected string $invoiceNo;
    protected array $services;
    protected string $pdfPath;

    public function __construct(
        int $userId,
        int $patientId,
        string $invoiceNo,
        array $services,
        string $pdfPath
    ) {
        $this->userId    = $userId;
        $this->patientId = $patientId;
        $this->invoiceNo = $invoiceNo;
        $this->services  = $services;
        $this->pdfPath   = $pdfPath;
    }

    public function handle(): void
    {
        if (empty($this->services)) {
            Log::warning('Billing email skipped: services empty', [
                'invoice_no' => $this->invoiceNo,
            ]);
            return;
        }

        $firstService = reset($this->services);

        $user = User::find($this->userId);
        if (! $user || empty($user->billing_email)) {
            return;
        }

        $patient = PatientDetails::find($this->patientId);
        if (! $patient) {
            return;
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
         * 📧 SEND MAIL
         */
        Mail::to($user->billing_email)->send(
            new ResendBillingDetails(
                $user,
                $decryptedPatient,
                $this->services,
                $this->invoiceNo,
                $firstService,
                storage_path('app/public/' . $this->pdfPath)
            )
        );

        Log::info('Billing email sent', [
            'invoice_no' => $this->invoiceNo,
            'email' => $user->billing_email,
            'services' => count($this->services),
        ]);
    }
}
