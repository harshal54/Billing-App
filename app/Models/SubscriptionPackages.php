<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionPackages extends Model
{
    //

    protected $table;

    protected $fillable = [
        'plan_name',
        'type',
        'duration',
        'amount',
        'description',
        'product_id',
        'active',
    ];


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.subscription_package');
    }

    public function subscriptions()
    {
        return $this->hasMany(UserSubscription::class, 'subscription_id');
    }

        // Scopes

    /**
     * Only active packages
     */
    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }

    /**
     * Only inactive packages
     */
    public function scopeInactive($query)
    {
        return $query->where('active', 0);
    }
}
