<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class ServiceCategoryMap extends Model
{
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $table;

    protected $fillable = [
        'category_id',
        'service_id'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.service_category_map');
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategories::class, 'category_id', 'id');
    }
}
