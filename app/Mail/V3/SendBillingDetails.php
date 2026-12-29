<?php

namespace App\Mail\V3;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Queue\SerializesModels;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;

class SendBillingDetails extends Mailable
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
    public $pdfPath; // Add this property


    public function __construct($user, $patient, $billingData, $invoice_number, $service, $utcOffsetInSeconds = null)
    {

        $this->user = $user;
        $this->patient = $patient;  // This is already decrypted from controller

        $this->patient->dob = Carbon::parse($this->patient->dob)->format('d/m/Y');

        $this->billingData = $billingData;
        // $this->billingDate = now()->format('d/m/Y');
        // $this->billingDate = Carbon::now('Australia/Adelaide')
        //     ->format('d/m/Y h:i A');

        // Calculate billing date based on UTC offset
        if ($utcOffsetInSeconds !== null) {
            // Convert offset from seconds to minutes for Carbon
            $offsetMinutes = $utcOffsetInSeconds / 60;
            $this->billingDate = Carbon::now('UTC')
                ->addMinutes($offsetMinutes)
                ->format('d/m/Y h:i A');
        } else {
            // Default to Australia/Adelaide timezone
            $this->billingDate = Carbon::now('Australia/Adelaide')
                ->format('d/m/Y h:i A');
        }
        $this->invoice_number = $invoice_number;
        $this->service = $service;

        // Services are already decrypted objects from controller, just use them directly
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
            // "INVOICE Last, First" (e.g. "INVOICE Smith, John") so secretaries can search by name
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
        $pdf = PDF::loadView('emails.billing-pdf', [
            'user' => $this->user,
            'patient' => $this->patient,
            'services' => $this->services,
            'totalMbsPrice' => $this->totalMbsPrice,
            'totalAmaPrice' => $this->totalAmaPrice,
            'billingDate' => $this->billingDate,
            'invoice_number' => $this->invoice_number,
        ]);

        // Invoice PDF → private S3; the email attaches it from memory (no local copy)
        $pdfBytes = $pdf->output();

        $this->pdfPath = \App\Services\BillingPdfStorage::put(
            \App\Services\BillingPdfStorage::invoiceKey($this->user->id, $this->invoice_number),
            $pdfBytes
        );

        return [
            Attachment::fromData(fn () => $pdfBytes, \App\Models\PatientDetails::pdfFileName($this->patient->patient_name ?? null))
                ->withMime('application/pdf'),
        ];
    }
}
