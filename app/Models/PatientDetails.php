<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use App\Models\Cart;
use Illuminate\Database\Eloquent\SoftDeletes;
class PatientDetails extends Model
{
    use SoftDeletes;
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $fillable = [
        'user_id',
        'local_id',
        'patient_name',
        'is_billed',
        'dob',
        'gender',
        'hospital_ur_number', // recommended if cart is user-scoped
        'medicare_number', // recommended if cart is user-scoped
        'health_fund', // recommended if cart is user-scoped
        'health_fund_membership_number', // recommended if cart is user-scoped
        'location', // recommended if cart is user-scoped
    ];

    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.patient_details');
    }

    // public function getDobAttribute($value)
    // {
    //     return $value ? Carbon::parse($value)->format('d/m/Y') : null;
    // }

    /**
     * "John Frances Smith" → "Smith, John Frances" (last word = surname).
     * Single-word names and names already containing a comma are kept as-is.
     * Expects the DECRYPTED name.
     */
    public static function nameLastFirst(?string $name, string $fallback = 'Patient Invoice'): string
    {
        $name = trim(preg_replace('/\s+/', ' ', (string) $name));

        if ($name === '') {
            return $fallback;
        }

        if (str_contains($name, ',')) {
            return $name; // already "Last, First"
        }

        $parts = explode(' ', $name);
        if (count($parts) === 1) {
            return $name;
        }

        $last = array_pop($parts);

        return $last . ', ' . implode(' ', $parts);
    }

    /** Invoice email subject: "INVOICE Smith, John Frances". */
    public static function invoiceSubject(?string $name): string
    {
        return 'INVOICE ' . self::nameLastFirst($name, 'Patient');
    }

    /**
     * File name: "INVOICE Smith, John Frances.pdf" (invoice) or
     * "Photos Smith, John Frances.pdf" (bill photos). Strips characters that are
     * invalid in Windows/macOS file names; keeps letters, spaces, commas, - ' .
     */
    public static function pdfFileName(?string $name, string $prefix = 'INVOICE'): string
    {
        $base = self::nameLastFirst($name, 'Patient');
        $base = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F]/u', '', $base);
        $base = trim($base, " .");

        return $prefix . ' ' . ($base !== '' ? $base : 'Patient') . '.pdf';
    }

    public function carts()
    {
        return $this->hasMany(Cart::class, 'patient_id');
    }
}
