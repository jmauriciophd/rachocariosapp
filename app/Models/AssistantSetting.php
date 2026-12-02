<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AssistantSetting extends Model
{
    protected $fillable = ['provider', 'model', 'secret'];
    protected $casts = ['secret' => 'encrypted'];
    protected $hidden = ['secret'];
}
