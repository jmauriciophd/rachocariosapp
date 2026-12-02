<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HotelLocation extends Model
{
    public const TYPES = [
        'quarto' => ['Quarto', 'suites'],
        'suite' => ['Suíte', 'suites'],
        'piscina' => ['Piscina', 'lazer'],
        'lazer' => ['Outro local de lazer', 'lazer'],
        'comum' => ['Área comum', 'comum'],
    ];

    protected $fillable = ['name', 'type', 'area'];
}
