<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

final class KnowledgeArticle extends Model
{
    public const KINDS = [
        'procedimento' => 'Procedimento', 'manual' => 'Manual', 'faq' => 'Pergunta frequente',
        'regra' => 'Regra de negócio', 'norma' => 'Norma', 'tutorial' => 'Tutorial',
    ];

    protected $fillable = ['title', 'kind', 'body', 'file_path', 'file_name', 'published'];
    protected $casts = ['published' => 'boolean'];
}
