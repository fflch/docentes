<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Orientações, disciplinas e cursos de extensão do momento, copiados pelo comando atividades:sync. */
class Atividades extends Model
{
    protected $table = 'atividades';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'orientacoes' => 'array',
            'disciplinas' => 'array',
            'extensao' => 'array',
        ];
    }
}
