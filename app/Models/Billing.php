<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Billing extends Model
{
    use SoftDeletes;

    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];


    protected $fillable = [
        'user_id',
        'patient_id',
        'service_id',
        'quantity',
        'mbs_price',
        'ama_price',
        'description',
        'invoice_no',
        'location',
        'service_datetime',
        'bill_created_at',
        'pdf_path',
        'photo_pdf_path',
    ];

    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.billing');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id')->withTrashed();
    }


    public function category()
    {
        return $this->belongsTo(ServiceCategories::class)->withTrashed();
    }

    public function patient()
    {
        return $this->belongsTo(PatientDetails::class, 'patient_id');
    }
}
