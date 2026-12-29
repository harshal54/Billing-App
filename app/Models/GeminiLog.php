<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GeminiLog extends Model
{
    //

    protected $table;
    protected $fillable = [
        'user_id',
        'image_path',
        'request',
        'response',
    ];

    public function __construct(array $attributes = [])
    {
        parent::__construct($attributes);
        $this->table = config('tables.gemini_logs');

    }

}
