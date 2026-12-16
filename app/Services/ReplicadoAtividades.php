<?php

namespace App\Services;

use App\Support\LattesProducao;
use Illuminate\Support\Str;
use Uspdev\Replicado\DB;

/**
 * O que os docentes fazem no momento: orientações, disciplinas e cursos de extensão.
 * Cada método devolve [codpes => lista]. As consultas partem do que está em andamento, que é pouco;
 * só onde não há índice para isso é que vão em lotes de docentes. Datas são comparadas em 'AAAAMMDD',
 * formato que o Sybase entende em qualquer configuração.
 */
class ReplicadoAtividades extends ReplicadoDocentes
{
    const NIVEIS = ['DO' => 'Doutorado', 'DD' => 'Doutorado direto', 'ME' => 'Mestrado'];

    /** Ordem em que aparecem no site */
    const TIPOS_ORIENTACAO = ['Doutorado', 'Doutorado direto', 'Mestrado', 'Pós-doutorado', 'Pesquisa colaborativa', 'Iniciação científica'];

    const DIAS = [
        'seg' => 'segunda', 'ter' => 'terça', 'qua' => 'quarta', 'qui' => 'quinta', 'sex' => 'sexta', 'sab' => 'sábado', 'dom' => 'domingo',
        '2SG' => 'segunda', '3TR' => 'terça', '4QA' => 'quarta', '5QI' => 'quinta', '6SX' => 'sexta', '7SB' => 'sábado', '1DM' => 'domingo',
    ];

    /** Semestre da graduação no começo de codtur: 20262 = 2º de 2026 */
    public static function semestre(): string
    {
        return now()->year.(now()->month <= 6 ? '1' : '2');
    }

    /** Pós-graduação (orientador e coorientador), pós-doutorado, pesquisador colaborador e iniciação científica */
    public function orientacoes(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        $linhas = [];

        // VINCULOPESSOAUSP leva cerca de um minuto por consulta, com ou sem filtro de pessoas:
        // lê uma vez só todos os alunos ativos e cruza aqui com as orientações
        $niveis = [];
        foreach (DB::fetchAll("SELECT codpes, codare, nivpgm FROM VINCULOPESSOAUSP
            WHERE sitatl = 'A' AND tipvin IN ('ALUNOPOS', 'INSCRITOPOS')") as $v) {
            $niveis[$v['codpes'].'-'.$v['codare']] = trim((string) $v['nivpgm']);
        }
        // nompesttd é o nome social, quando a pessoa tem um
        $pg = DB::fetchAll("SELECT DISTINCT r.codpes, r.codpespgm, r.codare, r.tiport, p.nompesttd AS nome, n.nomare AS detalhe
            FROM R39PGMORIDOC r
            JOIN PESSOA p ON p.codpes = r.codpespgm
            LEFT JOIN NOMEAREA n ON n.codare = r.codare AND n.dtafimare IS NULL
            WHERE r.dtafimort IS NULL AND r.staort = 'AT'");
        foreach ($pg as $l) {
            $nivel = self::NIVEIS[$niveis[$l['codpespgm'].'-'.$l['codare']] ?? ''] ?? null;
            if ($nivel) { // sem vínculo ativo, a orientação só não foi encerrada no sistema
                $linhas[$l['codpes'].'-'.$l['codpespgm']] = ['tipo' => $nivel, 'coorientacao' => $l['tiport'] === 'COO'] + $l;
            }
        }

        $pos = DB::fetchAll("SELECT s.codpesspv AS codpes, p.nompesttd AS nome, j.titprj AS detalhe, j.codmdl, j.codprj, j.anoprj
            FROM PDPROJETO j
            JOIN PDPROJETOSUPERVISOR s ON s.anoprj = j.anoprj AND s.codprj = j.codprj
            JOIN PESSOA p ON p.codpes = j.codpes_pd
            WHERE j.staatlprj = 'Ativo' AND j.codmdl IN (2, 24) AND j.dtainiprj <= '{$hoje}' AND j.dtafimprj >= '{$hoje}'
              AND (s.dtafimspv IS NULL OR s.dtafimspv >= '{$hoje}')");
        foreach ($pos as $l) {
            $linhas['pd-'.$l['codpes'].'-'.$l['anoprj'].'-'.$l['codprj']] = ['tipo' => (int) $l['codmdl'] === 2 ? 'Pós-doutorado' : 'Pesquisa colaborativa'] + $l;
        }

        $ic = DB::fetchAll("SELECT j.codpesrsp AS codpes, p.nompesttd AS nome, j.titprj AS detalhe
            FROM ICTPROJETO j
            JOIN PESSOA p ON p.codpes = j.codpesalu
            WHERE j.staprj = 'Ativo' AND j.dtacanprj IS NULL AND j.dtainiprj <= '{$hoje}' AND j.dtafimprj >= '{$hoje}'");
        foreach ($ic as $l) {
            $linhas[] = ['tipo' => 'Iniciação científica'] + $l;
        }

        // sem o número USP de quem é orientado: só vai para o banco o que o site mostra
        return $this->porDocente($linhas, $codpes, fn ($l) => [
            'tipo' => $l['tipo'],
            'nome' => trim($l['nome']),
            'detalhe' => trim((string) $l['detalhe']),
            'coorientacao' => $l['coorientacao'] ?? false,
        ], fn ($l) => array_search($l['tipo'], self::TIPOS_ORIENTACAO, true).mb_strtolower($l['nome']));
    }

    /** Graduação: turmas do semestre. Pós-graduação: oferecimentos entre a data de início e a de fim. */
    public function disciplinas(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        $semestre = self::semestre();
        $linhas = [];

        foreach (array_chunk(array_map('intval', $codpes), 50) as $lote) {
            // statur D = turma não ativa
            array_push($linhas, ...DB::fetchAll("SELECT DISTINCT 'graduacao' AS nivel, m.codpes, m.coddis AS codigo, m.codtur AS turma,
                    d.nomdis AS nome, m.diasmnocp AS dia, h.horent AS inicio, h.horsai AS fim
                FROM MINISTRANTE m
                JOIN TURMAGR t ON t.coddis = m.coddis AND t.verdis = m.verdis AND t.codtur = m.codtur
                JOIN DISCIPLINAGR d ON d.coddis = m.coddis AND d.verdis = m.verdis
                LEFT JOIN PERIODOHORARIO h ON h.codperhor = m.codperhor
                WHERE m.codpes IN (".implode(',', $lote).") AND m.codtur LIKE '{$semestre}%' AND t.statur <> 'D'"));
        }
        array_push($linhas, ...DB::fetchAll("SELECT DISTINCT 'pos' AS nivel, r.codpes, o.sgldis AS codigo, o.numofe AS turma,
                d.nomdis AS nome, e.diasmnofe AS dia, e.horiniofe AS inicio, e.horfimofe AS fim,
                convert(varchar(10), o.dtainiofe, 23) AS de, convert(varchar(10), o.dtafimofe, 23) AS ate
            FROM OFERECIMENTO o
            JOIN R32TURMINDOC r ON r.sgldis = o.sgldis AND r.numseqdis = o.numseqdis AND r.numofe = o.numofe
            JOIN DISCIPLINA d ON d.sgldis = o.sgldis AND d.numseqdis = o.numseqdis
            LEFT JOIN ESPACOTURMA e ON e.sgldis = o.sgldis AND e.numseqdis = o.numseqdis AND e.numofe = o.numofe
            WHERE o.dtacantur IS NULL AND o.dtainiofe <= '{$hoje}' AND o.dtafimofe >= '{$hoje}'"));

        // cada linha é um horário: junta os da mesma turma
        $dias = array_flip(array_keys(self::DIAS));
        usort($linhas, fn ($a, $b) => [$dias[trim((string) $a['dia'])] ?? 99, $a['inicio']] <=> [$dias[trim((string) $b['dia'])] ?? 99, $b['inicio']]);
        $turmas = [];
        foreach ($linhas as $l) {
            $chave = $l['codpes'].'-'.$l['codigo'].'-'.$l['turma'];
            $turmas[$chave] ??= $l + ['horarios' => []];
            if ($dia = self::DIAS[trim((string) $l['dia'])] ?? null) {
                $turmas[$chave]['horarios'][] = trim($dia.' '.self::hora($l['inicio']).'–'.self::hora($l['fim']), ' –');
            }
        }

        return $this->porDocente($turmas, $codpes, fn ($l) => [
            'nivel' => $l['nivel'],
            'codigo' => trim($l['codigo']),
            'nome' => trim($l['nome']),
            'turma' => (string) $l['turma'],
            'horarios' => array_values(array_unique($l['horarios'])),
            'inicio' => $l['de'] ?? null,
            'fim' => $l['ate'] ?? null,
        ], fn ($l) => $l['codigo'].$l['turma']);
    }

    /** Edições aprovadas (APR) ou homologadas (HMG) e em andamento, que a pessoa ministra ou coordena */
    public function extensao(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        $campos = 'c.codcurceu, e.codedicurceu, c.nomcurceu AS nome, m.dscmdlceu AS modalidade, c.fmtcurceu AS formato,
            convert(varchar(10), e.dtainiofeedi, 23) AS inicio, convert(varchar(10), e.dtafimofeedi, 23) AS fim';
        $edicoes = 'FROM EDICAOCURSOOFECEU e
            JOIN EDICAOCURSOCEU ec ON ec.codund = e.codund AND ec.codcurceu = e.codcurceu AND ec.codedicurceu = e.codedicurceu
            JOIN CURSOCEU c ON c.codund = e.codund AND c.codcurceu = e.codcurceu
            LEFT JOIN MODALIDCURSOCEU m ON m.codmdlceu = c.codmdlceu';
        $ativas = "ec.staedi IN ('APR', 'HMG') AND e.dtainiofeedi <= '{$hoje}' AND e.dtafimofeedi >= '{$hoje}'";
        $mesmaEdicao = 'x.codund = e.codund AND x.codcurceu = e.codcurceu AND x.codedicurceu = e.codedicurceu AND x.numseqofeedi = e.numseqofeedi';

        // papéis 1 e 2 de PAPELRESPONSAVELCEU; os outros são de quem assina certificados
        $linhas = array_merge(
            DB::fetchAll("SELECT DISTINCT x.codpes, {$campos}, CASE WHEN x.codpaprsp = 1 THEN 'Coordenação' ELSE 'Vice-coordenação' END AS papel
                {$edicoes} JOIN RESPONSAVELEDICAOCEU x ON {$mesmaEdicao} WHERE {$ativas} AND x.codpaprsp IN (1, 2)"),
            DB::fetchAll("SELECT DISTINCT n.codpes, {$campos}, 'Docente' AS papel
                {$edicoes} JOIN OFERECIMENTOATIVIDADECEU x ON {$mesmaEdicao}
                JOIN MINISTRANTECEU n ON n.codofeatvceu = x.codofeatvceu WHERE {$ativas}"),
        );
        $cursos = [];
        foreach ($linhas as $l) {
            $chave = $l['codpes'].'-'.$l['codcurceu'].'-'.$l['codedicurceu'];
            $cursos[$chave] ??= $l + ['papeis' => []];
            $cursos[$chave]['papeis'][] = $l['papel'];
        }

        return $this->porDocente($cursos, $codpes, fn ($l) => [
            'nome' => trim($l['nome']),
            'modalidade' => trim((string) $l['modalidade']),
            'a_distancia' => trim((string) $l['formato']) === 'DIST',
            'papeis' => array_values(array_unique($l['papeis'])),
            'inicio' => $l['inicio'],
            'fim' => $l['fim'],
        ], fn ($l) => mb_strtolower($l['nome']));
    }

    /** Separa as linhas dos docentes pedidos, no formato que vai para o banco e em ordem */
    private function porDocente(array $linhas, array $codpes, callable $formato, callable $ordem): array
    {
        $pedidos = array_flip(array_map('intval', $codpes));
        $saida = [];
        foreach ($linhas as $l) {
            if (isset($pedidos[(int) $l['codpes']])) {
                // títulos e nomes podem vir com entidades HTML (&#x201c;), como no Lattes
                $l = array_map(fn ($v) => is_string($v) ? LattesProducao::texto($v) : $v, $l);
                $saida[(int) $l['codpes']][] = $formato($l);
            }
        }
        foreach ($saida as &$lista) {
            usort($lista, fn ($a, $b) => strcmp(Str::ascii($ordem($a)), Str::ascii($ordem($b)))); // sem acentos: Álvaro antes de Bruno
        }

        return $saida;
    }

    /** "0800" ou "08:00" => "8h"; "18:30" => "18h30" */
    private static function hora(?string $hora): string
    {
        $h = str_replace(':', '', trim((string) $hora));
        if (! preg_match('/^\d{4}$/', $h)) {
            return '';
        }

        return (int) substr($h, 0, 2).'h'.(substr($h, 2) === '00' ? '' : substr($h, 2));
    }
}
