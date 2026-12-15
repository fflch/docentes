<?php

namespace App\Support;

use App\Models\Site;

/**
 * Cores prontas que o docente escolhe para o próprio site. O resto do sistema usa a padrão.
 * Para criar outra, basta acrescentar aqui: os logos são pintados com a cor principal (partials/paleta.blade.php).
 * "cor" e "escura" precisam contrastar com branco, com "fundo" e com "destaque".
 */
class Paleta
{
    const PADRAO = 'fflch';

    const TODAS = [
        'fflch' => ['nome' => 'Azul FFLCH', 'cor' => '#062b6f', 'escura' => '#041f52', 'fundo' => '#f6f4ef', 'destaque' => '#fcb421'],
        'petroleo' => ['nome' => 'Petróleo', 'cor' => '#0f5560', 'escura' => '#0a3d45', 'fundo' => '#eef5f4', 'destaque' => '#f7b978'],
        'floresta' => ['nome' => 'Floresta', 'cor' => '#1f5a41', 'escura' => '#15402e', 'fundo' => '#f1f5ef', 'destaque' => '#efc250'],
        'oliva' => ['nome' => 'Oliva', 'cor' => '#4f5a1b', 'escura' => '#394113', 'fundo' => '#f6f6ec', 'destaque' => '#f0cb78'],
        'terracota' => ['nome' => 'Terracota', 'cor' => '#8f3b1b', 'escura' => '#6b2b13', 'fundo' => '#faf3ed', 'destaque' => '#f6c47c'],
        'vinho' => ['nome' => 'Vinho', 'cor' => '#751d3a', 'escura' => '#54142a', 'fundo' => '#f9f2f2', 'destaque' => '#e5ac4d'],
        'ameixa' => ['nome' => 'Ameixa', 'cor' => '#57296b', 'escura' => '#3e1c4d', 'fundo' => '#f6f2f8', 'destaque' => '#eab04a'],
        'grafite' => ['nome' => 'Grafite', 'cor' => '#2f3437', 'escura' => '#1d2123', 'fundo' => '#f4f4f2', 'destaque' => '#eb9a3c'],
    ];

    /** Cores do site do docente ou, nas telas de configuração, do site de quem está logado */
    public static function atual(?Site $site): array
    {
        if (! $site && request()->is('configuracoes*')) {
            $site = request()->user()?->site();
        }

        return self::TODAS[$site?->paleta] ?? self::TODAS[self::PADRAO];
    }
}
