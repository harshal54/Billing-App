<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FAQ extends Model
{
    protected $hidden = [
        'created_at',
        'updated_at',
        'deleted_at'
    ];


    protected $table;

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.faq');
    }
}
