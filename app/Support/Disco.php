<?php

namespace App\Support;

use App\Models\Arquivo;
use App\Models\Imagem;
use App\Models\Site;

/** Espaço em disco: imagens (inclusive as fotos) e arquivos, em bytes (imagens.tamanho, arquivos.tamanho) */
class Disco
{
    /** Bytes usados por um site */
    public static function usado(Site $site): int
    {
        return (int) $site->imagens()->sum('tamanho') + (int) $site->arquivos()->sum('tamanho');
    }

    /** Soma de todos os sites */
    public static function total(): int
    {
        return (int) Imagem::sum('tamanho') + (int) Arquivo::sum('tamanho');
    }

    /** 1536 => "1,5 KB" */
    public static function formatar(int $bytes): string
    {
        $unidades = ['bytes', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        $valor = (float) $bytes;
        while ($valor >= 1024 && $i < count($unidades) - 1) {
            $valor /= 1024;
            $i++;
        }

        return $i === 0 ? $bytes.' bytes' : number_format($valor, $valor < 10 ? 1 : 0, ',', '.').' '.$unidades[$i];
    }
}
