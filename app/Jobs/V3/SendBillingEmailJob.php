<?php

namespace App\Jobs\V3;

use App\Mail\V3\ResendBillingDetails;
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
    // Path on the private "bill_photos" disk; default keeps jobs queued
    // before this deploy working.
    protected ?string $photoPdfPath = null;

    public function __construct(
        int $userId,
        int $patientId,
        string $invoiceNo,
        array $services,
        string $pdfPath,
        ?string $photoPdfPath = null
    ) {
        $this->userId       = $userId;
        $this->patientId    = $patientId;
        $this->invoiceNo    = $invoiceNo;
        $this->services     = $services;
        $this->pdfPath      = $pdfPath;
        $this->photoPdfPath = $photoPdfPath;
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
        // One email: primary in To, extra billing addresses in CC
        $recipients = $user->billingRecipients();
        Mail::to($recipients['to'])->cc($recipients['cc'])->send(
            new ResendBillingDetails(
                $user,
                $decryptedPatient,
                $this->services,
                $this->invoiceNo,
                $firstService,
                $this->pdfPath,       // S3 key (or old local path)
                $this->photoPdfPath   // S3 key or null
            )
        );

        Log::info('Billing email sent', [
            'invoice_no' => $this->invoiceNo,
            'email' => $recipients['to'],
            'cc' => $recipients['cc'],
            'with_photos' => (bool) $this->photoPdfPath,
            'services' => count($this->services),
        ]);
    }
}
