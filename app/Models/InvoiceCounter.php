<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
class InvoiceCounter extends Model
{
    use SoftDeletes;

    protected $table;
    protected $fillable = ['user_id', 'last_number'];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.invoice_counters');

    }

}
