<?php

namespace App\Services;

use App\Models\PatientDetails;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\UploadedFile;

/**
 * Photos attached to a bill (e.g. handwritten notes).
 * Photos arrive with /data/push, are normalised (rotation, size, JPEG) and
 * combined into ONE separate PDF that is emailed alongside the invoice.
 */
class BillPhotoService
{
    public const DISK = 'bill_photos';
    public const MAX_PHOTOS = 5;                  // per bill / invoice
    public const MAX_BYTES = 5 * 1024 * 1024;     // per photo (decoded)
    public const MAX_DIMENSION = 2000;            // px, long edge — keeps handwriting readable
    public const JPEG_QUALITY = 85;

    /**
     * Decode a base64 string (plain or "data:image/jpeg;base64,...").
     *
     * @return array{0: ?string, 1: ?string} [bytes, error]
     */
    public static function decodeBase64(mixed $value): array
    {
        if (! is_string($value) || trim($value) === '') {
            return [null, 'Photo is empty.'];
        }

        if (preg_match('/^data:[\w\/+.-]+;base64,/', $value, $m)) {
            $value = substr($value, strlen($m[0]));
        }

        $value = preg_replace('/\s+/', '', $value);

        // Cheap size check before decoding (base64 is ~4/3 of the binary size)
        if (strlen($value) > (int) ceil(self::MAX_BYTES * 4 / 3) + 4) {
            return [null, 'Photo is larger than 5 MB.'];
        }

        $bytes = base64_decode($value, true);

        if ($bytes === false || $bytes === '') {
            return [null, 'Photo is not valid base64.'];
        }

        return [$bytes, null];
    }

    /**
     * @return array{0: ?string, 1: ?string} [bytes, error]
     */
    public static function readUploadedFile(mixed $file): array
    {
        if (! $file instanceof UploadedFile || ! $file->isValid()) {
            return [null, 'Photo upload failed.'];
        }

        if ($file->getSize() > self::MAX_BYTES) {
            return [null, 'Photo is larger than 5 MB.'];
        }

        return [file_get_contents($file->getRealPath()), null];
    }

    /**
     * Validate and normalise a photo: JPG/PNG only, fix phone EXIF rotation,
     * shrink to MAX_DIMENSION, flatten transparency, re-encode as JPEG.
     *
     * @return array{0: ?string, 1: ?string} [jpegBytes, error]
     */
    public static function normalize(string $bytes): array
    {
        if (strlen($bytes) > self::MAX_BYTES) {
            return [null, 'Photo is larger than 5 MB.'];
        }

        $info = @getimagesizefromstring($bytes);
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return [null, 'Only JPG and PNG photos are supported.'];
        }

        if (! function_exists('imagecreatefromstring')) {
            // GD missing: only JPEG can be used safely as-is
            return $info[2] === IMAGETYPE_JPEG
                ? [$bytes, null]
                : [null, 'PNG photos need the PHP GD extension on the server.'];
        }

        self::raiseMemoryLimit();

        $src = @imagecreatefromstring($bytes);
        if (! $src) {
            return [null, 'Photo could not be read.'];
        }

        // 1. Resize first (cheaper to rotate a smaller image)
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_DIMENSION / max($w, $h));
        $nw = max(1, (int) round($w * $scale));
        $nh = max(1, (int) round($h * $scale));

        $img = imagecreatetruecolor($nw, $nh);
        imagefill($img, 0, 0, imagecolorallocate($img, 255, 255, 255)); // white behind PNG transparency
        imagecopyresampled($img, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        unset($src);

        // 2. Apply EXIF orientation (photos taken on phones are often stored sideways)
        if ($info[2] === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $stream = fopen('php://memory', 'r+');
            fwrite($stream, $bytes);
            rewind($stream);
            $exif = @exif_read_data($stream);
            fclose($stream);

            $rotated = match ((int) ($exif['Orientation'] ?? 1)) {
                3 => imagerotate($img, 180, 0),
                6 => imagerotate($img, -90, 0),
                8 => imagerotate($img, 90, 0),
                default => null,
            };
            if ($rotated) {
                $img = $rotated;
            }
        }

        ob_start();
        imagejpeg($img, null, self::JPEG_QUALITY);
        $jpeg = ob_get_clean();

        return [$jpeg, null];
    }

    /**
     * Build the photos PDF (one photo per A4 page) and save it on the private disk.
     *
     * @param  string[]  $jpegs  normalised JPEG bytes
     * @return string path relative to the bill_photos disk
     */
    public static function buildPdf(int $userId, string $invoiceNo, ?string $patientName, mixed $billingDate, array $jpegs): string
    {
        self::raiseMemoryLimit();

        $pdf = Pdf::loadView('pdf.bill-photos', [
            'patientName' => PatientDetails::nameLastFirst($patientName, ''),
            'billingDate' => $billingDate,
            'photos'      => array_map(fn ($b) => self::fitOnPage($b), array_values($jpegs)),
        ])->setPaper('a4', 'portrait');

        // Photos PDF → private S3 (key saved in photo_pdf_path)
        return BillingPdfStorage::put(BillingPdfStorage::photosKey($userId, $invoiceNo), $pdf->output());
    }

    /**
     * Photo box on an A4 page (DomPDF 96 dpi → 794×1123px; minus page margins and header).
     * DomPDF ignores max-height, so the exact size is computed here: as big as possible,
     * aspect ratio kept, never outside the page, centred horizontally and vertically.
     */
    private const BOX_WIDTH = 730;
    private const BOX_HEIGHT = 1000;

    private static function fitOnPage(string $jpeg): array
    {
        $size = @getimagesizefromstring($jpeg);
        $w = $size[0] ?? self::BOX_WIDTH;
        $h = $size[1] ?? self::BOX_HEIGHT;

        $scale = min(self::BOX_WIDTH / $w, self::BOX_HEIGHT / $h);   // small photos are enlarged too
        $width = (int) floor($w * $scale);
        $height = (int) floor($h * $scale);

        return [
            'src'    => 'data:image/jpeg;base64,' . base64_encode($jpeg),
            'width'  => $width,
            'height' => $height,
            'top'    => (int) floor((self::BOX_HEIGHT - $height) / 2),   // vertical centring
        ];
    }

    private static function raiseMemoryLimit(): void
    {
        $current = ini_get('memory_limit');
        if ($current !== '-1' && self::toBytes($current) < 512 * 1024 * 1024) {
            @ini_set('memory_limit', '512M');
        }
    }

    private static function toBytes(string $v): int
    {
        $n = (int) $v;
        return match (strtolower(substr(trim($v), -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }
}
