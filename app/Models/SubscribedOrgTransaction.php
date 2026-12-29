<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SubscribedOrgTransaction extends Model
{
    //

    protected $table;

    protected $fillable = [
        'user_id',
        'transactionId',
        'deviceType',
        'product_id',
        'request_payload',
    ];


    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.subscribed_org_transaction');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
