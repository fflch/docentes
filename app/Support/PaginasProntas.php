<?php

namespace App\Support;

use App\Models\Site;

/** Páginas de conteúdo automático, copiado do replicado. Vêm todas no menu (Site::booted); a pessoa só escolhe se e onde aparecem. */
class PaginasProntas
{
    const TODAS = [
        'lattes' => ['titulo' => 'Lattes', 'slug' => 'lattes', 'descricao' => 'Currículo Lattes'],
        'orientacoes' => ['titulo' => 'Orientações em andamento', 'slug' => 'orientacoes-em-andamento', 'descricao' => 'Pós-graduação, pós-doutorado e iniciação científica'],
        'disciplinas' => ['titulo' => 'Disciplinas', 'slug' => 'disciplinas-do-semestre', 'descricao' => 'Graduação e pós-graduação que você está ministrando'],
        'extensao' => ['titulo' => 'Cursos de extensão', 'slug' => 'cursos-de-extensao-ativos', 'descricao' => 'Cursos em andamento que você ministra ou coordena'],
        // nova em 12/2026: entra no menu dos sites criados daqui em diante; quem já tinha site a acrescenta se quiser
        'posgraduacao' => ['titulo' => 'Pós-graduação', 'slug' => 'pos-graduacao', 'descricao' => 'Programas em que você orienta e suas linhas de pesquisa'],
    ];

    /** @return string[] */
    public static function slugs(): array
    {
        return array_column(self::TODAS, 'slug');
    }

    /**
     * As que o site pode mostrar, no formato de TODAS: precisam já ter sido copiadas do replicado.
     * Se a pessoa já tinha uma página própria com o mesmo endereço, a dela continua valendo.
     */
    public static function disponiveis(Site $site): array
    {
        $docente = $site->docente;
        $ocupados = $site->paginas()->whereIn('slug', self::slugs())->pluck('slug')->all();

        return array_filter(self::TODAS, fn ($p, $tipo) => ! in_array($p['slug'], $ocupados, true)
            && ($tipo === 'lattes' ? $docente?->lattes : $docente?->atividades), ARRAY_FILTER_USE_BOTH);
    }
}
