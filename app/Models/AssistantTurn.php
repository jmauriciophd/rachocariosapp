<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class AssistantTurn extends Model
{
    protected $fillable = ['user_id', 'conversation_id', 'question', 'answer', 'tool', 'pending_action', 'results', 'outcome', 'ticket_id', 'rating'];
    protected $casts = ['question' => 'encrypted', 'answer' => 'encrypted', 'pending_action' => 'encrypted:array', 'results' => 'encrypted:array'];
}
