<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserSubscription extends Model
{
    //

    protected $table;

    protected $fillable = [
        'user_id',
        'subscription_id',
        'transaction_id',
        'originalTransactionId',
        'payment_gateway',
        'subscribed_at',
        'expires_at',
        'is_recurring',
        'amount',
        'currency',
        'status',
        'cancelled_reason',
        'transaction_type',
        'is_expire_email_sent',
        'product_id',
        'pending_subscription_id'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'amount' => 'decimal:2',
        'is_recurring' => 'boolean',
        'transaction_type' => 'integer',
        'subscribed_at' => 'datetime',  // ← Add this if missing
        'expires_at' => 'datetime',
    ];


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.user_subscription');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function package()
    {
        return $this->belongsTo(SubscriptionPackages::class, 'subscription_id');
    }
}
