<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Item extends Model
{
    //
    protected $fillable = [
        'name',
        'price',
        'effect',
        'duration',
    ];

    protected $casts = [
        'price' => 'integer',
        'duration' => 'integer',
    ];
}
