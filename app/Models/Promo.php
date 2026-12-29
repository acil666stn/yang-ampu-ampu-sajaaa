<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Promo extends Model
{
    protected $fillable = [
        'title',
        'code',
        'description',
        'type',
        'value',
        'minimum_order',
        'start_at',
        'end_at',
        'is_active',
    ];
}
