<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TransactionHistory extends Model
{
    use SoftDeletes;

    protected $table;

    protected $fillable = [
        'user_id',
        'transaction_id',
        'price',
        'renew_at'
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'renew_at' => 'datetime',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.transaction_history');
    }

    /**
     * Get the user associated with the transaction
     */
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}