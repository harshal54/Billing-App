<?php

namespace App\Mail;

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
    public $pdfPath;

    public function __construct($user, $patient, $billingData, $invoice_number, $service, $pdfPath)
    {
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
            subject: 'Billing Details - ' . config('app.name') . ' - ' . $this->invoice_number,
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
        return [
            Attachment::fromPath($this->pdfPath)
                ->as('billing-invoice.pdf')
                ->withMime('application/pdf'),
        ];
    }
}
