<?php

namespace App\Console\Commands;

use App\Services\BillPhotoService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\View;

/**
 * Checks everything bill photos need on this server.
 * Usage: php artisan bill-photos:check
 */
class CheckBillPhotos extends Command
{
    protected $signature = 'bill-photos:check';

    protected $description = 'Check server setup for bill photos (DB column, storage, PHP extensions, limits, PDF build)';

    public function handle(): int
    {
        $ok = true;
        $check = function (string $label, bool $pass, string $fix = '') use (&$ok) {
            $this->line(($pass ? '<info>[OK]  </info> ' : '<error>[FAIL]</error> ') . $label . (! $pass && $fix ? "\n        → $fix" : ''));
            $ok = $ok && $pass;
        };

        // 1. Database column
        $table = config('tables.billing');
        $check(
            "DB column {$table}.photo_pdf_path exists",
            Schema::hasColumn($table, 'photo_pdf_path'),
            'php artisan migrate --path=database/migrations/2026_12_03_000001_add_photo_pdf_path_to_billing_table.php --force'
        );

        // 2. Code / view present
        $check('Class App\Services\BillPhotoService exists', class_exists(BillPhotoService::class), 'Upload app/Services/BillPhotoService.php');
        $check('View pdf/bill-photos.blade.php exists', View::exists('pdf.bill-photos'), 'Upload resources/views/pdf/bill-photos.blade.php, then php artisan view:clear');
        $pdfDisk = \App\Services\BillingPdfStorage::disk();
        $check("PDF disk '{$pdfDisk}' configured" . ($pdfDisk === 'pdf_s3' ? ' (bucket: ' . config('filesystems.disks.pdf_s3.bucket') . ', folder: ' . config('filesystems.disks.pdf_s3.root') . ')' : ''),
            is_array(config("filesystems.disks.{$pdfDisk}")),
            'Upload config/filesystems.php + set AWS_*, PDF_DISK, PDF_S3_ROOT in .env, then php artisan config:clear');

        // 3. PHP extensions
        $check('PHP extension gd (resize, PNG)', extension_loaded('gd'), 'Enable/install php-gd and restart PHP-FPM / web server');
        $check('PHP extension exif (phone rotation)', extension_loaded('exif'), 'Enable/install php exif and restart PHP-FPM / web server');

        // 4. Limits (CLI values may differ from the web server — also check phpinfo() on the web)
        $this->line('      post_max_size=' . ini_get('post_max_size') . ' upload_max_filesize=' . ini_get('upload_max_filesize')
            . ' memory_limit=' . ini_get('memory_limit') . '  (CLI values; web PHP may differ — recommended post_max_size 40M)');

        // 5. Storage writable + real PDF build
        if (is_array(config("filesystems.disks.{$pdfDisk}")) && class_exists(BillPhotoService::class)) {
            try {
                $im = imagecreatetruecolor(400, 300);
                imagefill($im, 0, 0, imagecolorallocate($im, 255, 255, 255));
                imagestring($im, 5, 20, 20, 'bill-photos:check', imagecolorallocate($im, 0, 0, 0));
                ob_start();
                imagejpeg($im);
                [$jpeg, $err] = BillPhotoService::normalize(ob_get_clean());
                if ($err) {
                    throw new \RuntimeException($err);
                }
                $path = BillPhotoService::buildPdf(0, 'CHECK', 'Check Test', now(), [$jpeg]);
                // Uploads to S3 (falls back to pdf_local if S3 fails) — check it really landed on the PDF disk
                $exists = Storage::disk($pdfDisk)->exists($path);
                Storage::disk($pdfDisk)->delete($path);
                Storage::disk(\App\Services\BillingPdfStorage::FALLBACK_DISK)->delete($path);
                $check("Build + upload a photos PDF to '{$pdfDisk}'", $exists,
                    'Upload failed — see "Bill PDF upload to S3 failed" in storage/logs/laravel.log. Check AWS keys/region/bucket in .env and IAM (PutObject, GetObject, DeleteObject on bucket/' . config('filesystems.disks.pdf_s3.root') . '/*)');
            } catch (\Throwable $e) {
                $check('Build + upload a photos PDF', false, $e->getMessage()
                    . "\n        → make storage/app/private writable by the web server user (e.g. chown -R www-data:www-data storage && chmod -R 775 storage)");
            }
        }

        $this->newLine();
        $this->line($ok
            ? '<info>All checks passed.</info> If photos still do not arrive: php artisan queue:restart, then check storage/logs/laravel.log for "Bill photos".'
            : '<error>Fix the FAIL items above, then run: php artisan optimize:clear && php artisan queue:restart</error>');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
