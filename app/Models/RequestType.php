<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RequestType extends Model
{
    protected $fillable = ['name', 'sector_id', 'guest_priority'];

    public function sector(): BelongsTo
    {
        return $this->belongsTo(Sector::class);
    }
}
