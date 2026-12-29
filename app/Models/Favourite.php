<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Favourite extends Model
{
    
    protected $hidden = [
        'created_at',
        'updated_at'
    ];

    protected $table;

    protected $fillable = [
        'service_id',
        'user_id',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.favourites');
    }

    public function service()
    {
        return $this->belongsTo(Service::class);
    }
}
