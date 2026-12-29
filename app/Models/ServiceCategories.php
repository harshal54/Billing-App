<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class ServiceCategories extends Model
{
    use SoftDeletes;
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];

    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.service_categories');
    }

    public function getIconAttribute($value)
    {
        if (! $value) {
            return null;
        }

        // Already absolute URL
        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        // ✅ Just prepend app URL (no storage, no replace)
        return url(ltrim($value, '/'));
    }

    public function old_new_getIconAttribute($value)
    {
        if (! $value) {
            return null;
        }

        // Already full URL
        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        // Static assets (optional support)
        if (Str::startsWith($value, 'assets/')) {
            return asset($value);
        }


        return url(ltrim($value, '/'));
    }

    public function old_getIconAttribute($value)
    {
        if (! $value) {
            return null;
        }

        if (Str::startsWith($value, ['http://', 'https://'])) {
            return $value;
        }

        if (Str::startsWith($value, 'assets/')) {
            return asset($value);
        }

        return asset('storage/' . $value);
    }



    public function parent()
    {
        return $this->belongsTo(ServiceCategories::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(ServiceCategories::class, 'parent_id')->where('category_status',1);
    }

    /**
     * Get all services through category map
     */
    public function services()
    {
        return $this->belongsToMany(
            Service::class,
            'mbs_service_cat_relations',
            'category_id',
            'service_id'
        );
    }

    public function servicesHasManyThrough()
    {
        return $this->hasManyThrough(
            Service::class,
            ServiceCategoryMap::class,
            'category_id', // Foreign key on service_category_map table
            'id',           // Foreign key on services table
            'id',           // Local key on service_categories table
            'service_id'    // Local key on service_category_map table
        );
    }

    /**
     * Get category maps
     */
    public function categoryMaps()
    {
        return $this->hasMany(ServiceCategoryMap::class, 'category_id');
    }

    public function childrenRecursive()
    {
        return $this->hasMany(ServiceCategories::class, 'parent_id')
            ->where('category_status', 1)
            ->orderByRaw("CASE WHEN order_number IS NULL THEN 1 ELSE 0 END")
            ->orderBy('order_number', 'asc')
            ->orderBy('category_name', 'asc')
            ->with('childrenRecursive');
    }


    public function category()
    {
        return $this->belongsTo(ServiceCategories::class, 'category_id');
    }

    public function service()
    {
        return $this->belongsTo(Service::class, 'service_id');
    }
}
