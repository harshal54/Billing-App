<?php

namespace App\Mail\V3;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use Carbon\Carbon;

class ResendBillingDetails extends Mailable
{
    use Queueable, SerializesModels;

    public $user;
    public $patient;
    public $billingData;
    public $services;
    public $totalMbsPrice;
    public $totalAmaPrice;
    public $billingDate;
    public $invoice_number;
    public $service;
    public $pdfPath;      // key of the invoice PDF (S3, or old local path)
    public $photoPdfPath; // key of the bill photos PDF (S3, or old local path), or null

    public function __construct($user, $patient, $billingData, $invoice_number, $service, $pdfPath, $photoPdfPath = null)
    {
        $this->photoPdfPath = $photoPdfPath;
        $this->user = $user;
        $this->patient = $patient;  // This is already decrypted from controller

        // Format DOB if it's not already formatted
        if ($this->patient->dob && !str_contains($this->patient->dob, '/')) {
            $this->patient->dob = Carbon::parse($this->patient->dob)->format('d/m/Y');
        }

        $this->billingData = $billingData;
        $this->billingDate = now()->format('d/m/Y');
        $this->invoice_number = $invoice_number;
        $this->service = $service;
        $this->pdfPath = $pdfPath;

        // Services are already decrypted objects from controller
        $this->services = collect($billingData);

        $this->totalMbsPrice = collect($billingData)->sum(
            fn($item) => ($item['mbs_price'] ?? 0) * ($item['quantity'] ?? 1)
        );

        $this->totalAmaPrice = collect($billingData)->sum(
            fn($item) => ($item['ama_price'] ?? 0) * ($item['quantity'] ?? 1)
        );
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            // "INVOICE Last, First" (e.g. "INVOICE Smith, John"), no invoice ID
            subject: \App\Models\PatientDetails::invoiceSubject($this->patient->patient_name ?? null),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.send-billing-details',
        );
    }

    public function attachments(): array
    {
        $name = $this->patient->patient_name ?? null;

        // Both read from S3 at send time; old bills fall back to the old local files.
        // Photos PDF is a separate attachment ("Photos Smith, John.pdf").
        return array_values(array_filter([
            \App\Services\BillingPdfStorage::attachment($this->pdfPath, \App\Models\PatientDetails::pdfFileName($name)),
            \App\Services\BillingPdfStorage::attachment($this->photoPdfPath, \App\Models\PatientDetails::pdfFileName($name, 'Photos')),
        ]));
    }
}
