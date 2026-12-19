<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Orientações, disciplinas e cursos de extensão do momento e já concluídos, copiados pelo comando atividades:sync. */
class Atividades extends Model
{
    protected $table = 'atividades';

    protected $guarded = ['id'];

    /** Página pública da atividade de extensão no Apolo; null nos cursos gravados antes do código (até o próximo atividades:sync) */
    public static function linkApolo(array $curso): ?string
    {
        return empty($curso['atividade']) ? null
            : 'https://uspdigital.usp.br/apolo/apoObterAtividade?cod_oferecimentoatv='.(int) $curso['atividade'];
    }

    protected function casts(): array
    {
        return [
            'orientacoes' => 'array',
            'disciplinas' => 'array',
            'extensao' => 'array',
            // null até o primeiro atividades:sync depois de criadas as colunas
            'orientacoes_concluidas' => 'array',
            'disciplinas_anteriores' => 'array',
            'extensao_concluida' => 'array',
            'programas' => 'array', // ['credenciamentos' => [...]]
        ];
    }
}
