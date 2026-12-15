<?php

namespace App\Services;

use RuntimeException;
use Uspdev\Replicado\DB;
use Uspdev\Replicado\Replicado;

/** Consultas ao replicado usadas pelo docentes:sync. */
class ReplicadoDocentes
{
    protected function conectar(): void
    {
        $config = array_filter(config('replicado'), fn ($v) => $v !== null && $v !== '');
        foreach (['host', 'port', 'database', 'username', 'password'] as $chave) {
            if (empty($config[$chave])) {
                throw new RuntimeException('Replicado não configurado: preencha REPLICADO_'.strtoupper($chave).' no .env');
            }
        }
        Replicado::setConfig($config);
    }

    /** Docentes ativos e aposentados da unidade, com o departamento. Aposentados sem departamento ficam de fora. */
    public function docentes(): array
    {
        $this->conectar();
        $unidade = (int) config('replicado.codundclg');

        return DB::fetchAll("SELECT l.codpes, l.nompes, l.tipvinext, l.nomfnc, s.codset, s.nomabvset, s.nomset
            FROM LOCALIZAPESSOA l
            LEFT JOIN SETOR s ON s.codset = l.codset
            WHERE l.codundclg = {$unidade}
              AND ((l.tipvinext = 'Docente' AND l.sitatl = 'A')
                OR (l.tipvinext = 'Docente Aposentado' AND l.sitatl = 'P' AND s.codset IS NOT NULL))");
    }

    /**
     * E-mail @usp.br de cada docente: [codpes => email]. LOCALIZAPESSOA.codema traz o e-mail
     * principal, que muitas vezes não é da USP; em EMAILPESSOA estão todos.
     */
    public function emailsUsp(array $codpes): array
    {
        $this->conectar();
        $emails = [];
        foreach (array_chunk(array_map('intval', $codpes), 500) as $lote) {
            $linhas = DB::fetchAll("SELECT codpes, codema FROM EMAILPESSOA
                WHERE codema LIKE '%@usp.br' AND codpes IN (".implode(',', $lote).")
                ORDER BY codpes,
                    CASE WHEN stausp = 'S' THEN 0 ELSE 1 END,
                    CASE WHEN stamtr = 'S' THEN 0 ELSE 1 END,
                    codema");
            foreach ($linhas as $l) {
                $emails[(int) $l['codpes']] ??= strtolower($l['codema']);
            }
        }

        return $emails;
    }

    /**
     * Dos números USP informados, os de quem faleceu: [codpes => 'AAAA-MM-DD'].
     * Quem falece some de LOCALIZAPESSOA, por isso a consulta é feita em COMPLPESSOA.
     */
    public function falecidos(array $codpes): array
    {
        $this->conectar();
        $falecidos = [];
        foreach (array_chunk(array_map('intval', $codpes), 500) as $lote) {
            $linhas = DB::fetchAll('SELECT codpes, convert(varchar(10), dtaflc, 23) AS dtaflc FROM COMPLPESSOA
                WHERE dtaflc IS NOT NULL AND codpes IN ('.implode(',', $lote).')');
            foreach ($linhas as $l) {
                $falecidos[(int) $l['codpes']] = $l['dtaflc'];
            }
        }

        return $falecidos;
    }
}
