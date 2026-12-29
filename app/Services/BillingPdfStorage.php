<?php

namespace App\Services;

use Illuminate\Mail\Mailables\Attachment;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One place that saves and finds bill PDFs.
 * New PDFs → private S3. Old bills → still found in the old local folders.
 */
class BillingPdfStorage
{
    const FALLBACK_DISK = 'pdf_local';

    public static function disk(): string
    {
        return config('filesystems.pdf_disk', 'pdf_s3');
    }

    /** invoices/{userId}/inv-123_{uuid}.pdf — unique per user, no clashes between users */
    public static function invoiceKey(int $userId, string $invoiceNo): string
    {
        return "invoices/{$userId}/" . Str::slug($invoiceNo) . '_' . Str::uuid() . '.pdf';
    }

    public static function photosKey(int $userId, string $invoiceNo): string
    {
        return "photos/{$userId}/" . Str::slug($invoiceNo) . '_' . Str::uuid() . '.pdf';
    }

    /** Save a PDF to S3. If S3 fails, save it locally (private) so the email still works. Returns the key for the DB. */
    public static function put(string $key, string $contents): string
    {
        try {
            Storage::disk(self::disk())->put($key, $contents, [
                'visibility' => 'private',
                'ContentType' => 'application/pdf',
            ]);
        } catch (\Throwable $e) {
            Log::error('Bill PDF upload to S3 failed — saved locally instead', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
            Storage::disk(self::FALLBACK_DISK)->put($key, $contents);
        }

        return $key;
    }

    /** Find a PDF: S3 → local fallback → old local folders (bills from before S3). Returns [disk|'file', path] or null. */
    public static function locate(?string $key): ?array
    {
        if (! $key) {
            return null;
        }

        foreach (array_unique([self::disk(), self::FALLBACK_DISK]) as $disk) {
            try {
                if (Storage::disk($disk)->exists($key)) {
                    return [$disk, $key];
                }
            } catch (\Throwable $e) {
                Log::warning('Bill PDF lookup failed', ['disk' => $disk, 'key' => $key, 'error' => $e->getMessage()]);
            }
        }

        // Old bills
        foreach ([
            storage_path('app/public/' . $key),               // push invoices: billing/billing_INV-x.pdf
            public_path($key),                                // createBilling: billing_pdfs/invoice_x.pdf
            storage_path('app/private/bill_photos/' . $key),  // photos: {userId}/photos_x.pdf
        ] as $file) {
            if (is_file($file)) {
                return ['file', $file];
            }
        }

        return null;
    }

    public static function exists(?string $key): bool
    {
        return self::locate($key) !== null;
    }

    /** Mail attachment read straight from S3 (or the old local file). Null if the PDF is missing. */
    public static function attachment(?string $key, string $as): ?Attachment
    {
        $where = self::locate($key);
        if (! $where) {
            return null;
        }

        [$disk, $path] = $where;
        $attachment = $disk === 'file'
            ? Attachment::fromPath($path)
            : Attachment::fromStorageDisk($disk, $path);

        return $attachment->as($as)->withMime('application/pdf');
    }
}
