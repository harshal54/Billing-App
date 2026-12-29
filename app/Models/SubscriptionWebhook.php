<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscriptionWebhook extends Model
{
    //

    protected $table;

    protected $fillable = [
        'originalTransactionId',
        'notification_type',
        'data',
        'type',
        'message_id',
        'status'
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.subscription_webhook');
    }
}
