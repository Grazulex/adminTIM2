<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Erase extends Model
{
    protected $table = 'erases';

    const TYPE_INVOICE = 1;
    const TYPE_CREDIT = 2;

    protected $fillable = [
        'created',
        'type',
        'number',
    ];

    protected $casts = [
        'created' => 'datetime',
        'type' => 'integer',
    ];
}
