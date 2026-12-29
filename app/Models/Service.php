<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Service extends Model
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
        $this->table = config('tables.services');
    }

    /**
     * Get all categories through category map
     */
    public function categories()
    {
        return $this->belongsToMany(
            ServiceCategories::class,
            'mbs_service_cat_relations',
            'service_id',
            'category_id'
        );
    }

    /**
     * Get category maps
     */
    public function categoryMaps()
    {
        return $this->hasMany(ServiceCategoryMap::class, 'service_id');
    }

    public function categoryMap()
    {
        return $this->hasOne(ServiceCategoryMap::class, 'service_id', 'id')
            ->with('category');
    }

    public function favourites(): HasMany
    {
        return $this->hasMany(Favourite::class, 'service_id', 'id');
    }

    public function carts()
    {
        return $this->hasMany(Cart::class, 'service_id');
    }

    protected static function booted()
    {
        static::deleting(function ($service) {
            // Delete all carts that have this service
            $service->carts()->delete();

            // Also delete favourites if needed
            $service->favourites()->delete();
        });
    }
}
