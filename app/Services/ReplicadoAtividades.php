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
        $hoje = now()->format('Ymd');

        return $this->edicoesExtensao($codpes,
            "ec.staedi IN ('APR', 'HMG') AND e.dtainiofeedi <= '{$hoje}' AND e.dtafimofeedi >= '{$hoje}'",
            fn ($l) => mb_strtolower($l['nome']));
    }

    /** Edições que atendem a $condicao, que a pessoa ministra ou coordena. $condicao usa e (EDICAOCURSOOFECEU) e ec (EDICAOCURSOCEU). */
    private function edicoesExtensao(array $codpes, string $condicao, callable $ordem): array
    {
        $this->conectar();
        $campos = 'c.codcurceu, e.codedicurceu, c.nomcurceu AS nome, m.dscmdlceu AS modalidade, c.fmtcurceu AS formato,
            convert(varchar(10), e.dtainiofeedi, 23) AS inicio, convert(varchar(10), e.dtafimofeedi, 23) AS fim';
        $edicoes = 'FROM EDICAOCURSOOFECEU e
            JOIN EDICAOCURSOCEU ec ON ec.codund = e.codund AND ec.codcurceu = e.codcurceu AND ec.codedicurceu = e.codedicurceu
            JOIN CURSOCEU c ON c.codund = e.codund AND c.codcurceu = e.codcurceu
            LEFT JOIN MODALIDCURSOCEU m ON m.codmdlceu = c.codmdlceu';
        $mesmaEdicao = 'x.codund = e.codund AND x.codcurceu = e.codcurceu AND x.codedicurceu = e.codedicurceu AND x.numseqofeedi = e.numseqofeedi';

        // codofeatvceu é o cod_oferecimentoatv da página da atividade no Apolo (Atividades::linkApolo).
        // Quem coordena não está ligado a um oferecimento: vale o primeiro da edição.
        $primeiraAtividade = '(SELECT min(o.codofeatvceu) FROM OFERECIMENTOATIVIDADECEU o WHERE '.str_replace('x.', 'o.', $mesmaEdicao).') AS codofeatvceu';

        // papéis 1 e 2 de PAPELRESPONSAVELCEU; os outros são de quem assina certificados
        $linhas = array_merge(
            DB::fetchAll("SELECT DISTINCT x.codpes, {$campos}, {$primeiraAtividade}, CASE WHEN x.codpaprsp = 1 THEN 'Coordenação' ELSE 'Vice-coordenação' END AS papel
                {$edicoes} JOIN RESPONSAVELEDICAOCEU x ON {$mesmaEdicao} WHERE {$condicao} AND x.codpaprsp IN (1, 2)"),
            DB::fetchAll("SELECT DISTINCT n.codpes, {$campos}, x.codofeatvceu, 'Docente' AS papel
                {$edicoes} JOIN OFERECIMENTOATIVIDADECEU x ON {$mesmaEdicao}
                JOIN MINISTRANTECEU n ON n.codofeatvceu = x.codofeatvceu WHERE {$condicao}"),
        );
        $cursos = [];
        foreach ($linhas as $l) {
            $chave = $l['codpes'].'-'.$l['codcurceu'].'-'.$l['codedicurceu'];
            $cursos[$chave] ??= $l + ['papeis' => []];
            $cursos[$chave]['papeis'][] = $l['papel'];
            // mais de um oferecimento na edição: o link vai para o de menor código
            $cursos[$chave]['codofeatvceu'] = min(array_filter([$cursos[$chave]['codofeatvceu'] ?? null, $l['codofeatvceu'] ?? null]) ?: [null]);
        }

        return $this->porDocente($cursos, $codpes, fn ($l) => [
            'nome' => trim($l['nome']),
            'modalidade' => trim((string) $l['modalidade']),
            'a_distancia' => trim((string) $l['formato']) === 'DIST',
            'papeis' => array_values(array_unique($l['papeis'])),
            'inicio' => $l['inicio'],
            'fim' => $l['fim'],
            'atividade' => (int) ($l['codofeatvceu'] ?? 0) ?: null, // cod_oferecimentoatv do Apolo
        ], $ordem);
    }

    /**
     * Orientações que terminaram. Pós-graduação: defendidas, de quem orientava ou coorientava na defesa
     * (a orientação não terminou antes dela; o orientador provisório, PGM, fica de fora), com o título do trabalho depositado.
     * Pós-doutorado, pesquisa colaborativa e iniciação científica: projetos não cancelados que já passaram da data de fim.
     * Só aparecem as dos programas que o replicado da unidade traz em R39PGMORIDOC.
     */
    public function orientacoesConcluidas(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        $linhas = [];

        // um trabalho pode ter sido depositado mais de uma vez: vale o último depósito
        $pg = DB::fetchAll("SELECT r.codpes, r.tiport, a.nivpgm, p.nompesttd AS nome, t.tittrb AS detalhe,
                convert(varchar(10), a.dtadfapgm, 23) AS data
            FROM R39PGMORIDOC r
            JOIN AGPROGRAMA a ON a.codpes = r.codpespgm AND a.codare = r.codare AND a.numseqpgm = r.numseqpgm
            JOIN PESSOA p ON p.codpes = r.codpespgm
            LEFT JOIN TRABALHOPROG t ON t.codpes = a.codpes AND t.codare = a.codare AND t.numseqpgm = a.numseqpgm
                AND t.dtadpotrb = (SELECT max(t2.dtadpotrb) FROM TRABALHOPROG t2
                    WHERE t2.codpes = a.codpes AND t2.codare = a.codare AND t2.numseqpgm = a.numseqpgm)
            WHERE r.tiport IN ('ORI', 'COO', 'EXC') AND a.dtadfapgm IS NOT NULL AND a.dtadfapgm <= '{$hoje}'
              AND (r.dtafimort IS NULL OR r.dtafimort >= a.dtadfapgm)");
        foreach ($pg as $l) {
            if ($nivel = self::NIVEIS[trim((string) $l['nivpgm'])] ?? null) {
                $linhas[] = ['tipo' => $nivel, 'coorientacao' => $l['tiport'] === 'COO'] + $l;
            }
        }

        // a pessoa supervisionava o projeto até o fim dele
        $pos = DB::fetchAll("SELECT DISTINCT s.codpesspv AS codpes, p.nompesttd AS nome, j.titprj AS detalhe, j.codmdl,
                convert(varchar(10), j.dtafimprj, 23) AS data
            FROM PDPROJETO j
            JOIN PDPROJETOSUPERVISOR s ON s.anoprj = j.anoprj AND s.codprj = j.codprj
            JOIN PESSOA p ON p.codpes = j.codpes_pd
            WHERE j.staatlprj IN ('Ativo', 'Aprovado', 'Encerrado') AND j.codmdl IN (2, 24) AND j.dtafimprj < '{$hoje}'
              AND (s.dtafimspv IS NULL OR s.dtafimspv >= j.dtafimprj)");
        foreach ($pos as $l) {
            $linhas[] = ['tipo' => (int) $l['codmdl'] === 2 ? 'Pós-doutorado' : 'Pesquisa colaborativa'] + $l;
        }

        $ic = DB::fetchAll("SELECT j.codpesrsp AS codpes, p.nompesttd AS nome, j.titprj AS detalhe, convert(varchar(10), j.dtafimprj, 23) AS data
            FROM ICTPROJETO j
            JOIN PESSOA p ON p.codpes = j.codpesalu
            WHERE j.staprj IN ('Ativo', 'Aprovado', 'Finalizado') AND j.dtacanprj IS NULL AND j.dtafimprj < '{$hoje}'");
        foreach ($ic as $l) {
            $linhas[] = ['tipo' => 'Iniciação científica'] + $l;
        }

        // do mais recente para o mais antigo
        return $this->porDocente($linhas, $codpes, fn ($l) => [
            'tipo' => $l['tipo'],
            'nome' => trim($l['nome']),
            'detalhe' => trim((string) $l['detalhe']),
            'coorientacao' => $l['coorientacao'] ?? false,
            'ano' => (int) substr($l['data'], 0, 4),
        ], fn ($l) => (9999 - $l['ano']).mb_strtolower($l['nome']));
    }

    /**
     * Disciplinas ministradas antes do semestre atual (graduação) ou já encerradas (pós), uma linha por disciplina,
     * com os períodos em que foram dadas: "2025/2" na graduação e o ano de início do oferecimento na pós.
     */
    public function disciplinasAnteriores(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        $semestre = self::semestre();
        $linhas = [];

        foreach (array_chunk(array_map('intval', $codpes), 50) as $lote) {
            // codtur começa pelo semestre: '2026143' < '20262'
            array_push($linhas, ...DB::fetchAll("SELECT DISTINCT 'graduacao' AS nivel, m.codpes, m.coddis AS codigo, d.nomdis AS nome,
                    substring(m.codtur, 1, 5) AS periodo
                FROM MINISTRANTE m
                JOIN TURMAGR t ON t.coddis = m.coddis AND t.verdis = m.verdis AND t.codtur = m.codtur
                JOIN DISCIPLINAGR d ON d.coddis = m.coddis AND d.verdis = m.verdis
                WHERE m.codpes IN (".implode(',', $lote).") AND m.codtur < '{$semestre}' AND t.statur <> 'D'"));
            array_push($linhas, ...DB::fetchAll("SELECT DISTINCT 'pos' AS nivel, r.codpes, o.sgldis AS codigo, d.nomdis AS nome,
                    convert(varchar(4), year(o.dtainiofe)) AS periodo
                FROM OFERECIMENTO o
                JOIN R32TURMINDOC r ON r.sgldis = o.sgldis AND r.numseqdis = o.numseqdis AND r.numofe = o.numofe
                JOIN DISCIPLINA d ON d.sgldis = o.sgldis AND d.numseqdis = o.numseqdis
                WHERE r.codpes IN (".implode(',', $lote).") AND o.dtacantur IS NULL AND o.dtafimofe < '{$hoje}'"));
        }

        // o nome que vale é o do período mais recente: a disciplina pode ter mudado de nome entre versões
        usort($linhas, fn ($a, $b) => strcmp($a['periodo'], $b['periodo']));
        $disciplinas = [];
        foreach ($linhas as $l) {
            $chave = $l['codpes'].'-'.$l['nivel'].'-'.trim($l['codigo']);
            $disciplinas[$chave] = ['nome' => $l['nome'], 'periodos' => $disciplinas[$chave]['periodos'] ?? []] + $l;
            $disciplinas[$chave]['periodos'][] = $l['nivel'] === 'pos' ? $l['periodo'] : substr($l['periodo'], 0, 4).'/'.substr($l['periodo'], 4);
        }

        // as dadas mais recentemente primeiro
        return $this->porDocente($disciplinas, $codpes, fn ($l) => [
            'nivel' => $l['nivel'],
            'codigo' => trim($l['codigo']),
            'nome' => trim($l['nome']),
            'periodos' => array_values(array_unique($l['periodos'])), // o mesmo semestre em duas turmas conta uma vez
        ], fn ($l) => (9999 - (int) end($l['periodos'])).$l['codigo']);
    }

    /** Edições que já terminaram e foram oferecidas (não as solicitadas, reprovadas ou canceladas), que a pessoa ministrou ou coordenou */
    public function extensaoConcluida(array $codpes): array
    {
        $hoje = now()->format('Ymd');

        return $this->edicoesExtensao($codpes,
            "ec.staedi IN ('APR', 'HMG', 'PCE', 'PCA', 'PCD', 'PCR', 'INV') AND e.dtafimofeedi < '{$hoje}'",
            fn ($l) => (9999 - (int) substr($l['fim'], 0, 4)).mb_strtolower($l['nome']));
    }

    /**
     * Pós-graduação: programas em que a pessoa está credenciada para orientar agora (R25CRECREDOC), um por área,
     * com o nível mais alto, o ano do primeiro credenciamento na área e a validade do atual.
     * Devolve [codpes => ['credenciamentos' => [...]]]. Como as orientações, só vêm os programas que o replicado da unidade traz.
     * A coordenação de programa (R10DOCCOOCUR) ficou de fora: os dados não batiam com a realidade.
     */
    public function programas(array $codpes): array
    {
        $this->conectar();
        $hoje = now()->format('Ymd');
        // nome do programa; sem nome atual em NOMECURSO, vale o da área
        $nome = "coalesce((SELECT max(c.nomcur) FROM NOMECURSO c WHERE c.codcur = n.codcur AND c.dtafimcur IS NULL), n.nomare)";

        $credenciamentos = DB::fetchAll("SELECT r.codpes, r.codare, r.nivare, {$nome} AS programa, n.nomare AS area,
                convert(varchar(10), r.dtavalfim, 23) AS ate,
                (SELECT year(min(p.dtavalini)) FROM R25CRECREDOC p WHERE p.codpes = r.codpes AND p.codare = r.codare) AS desde
            FROM R25CRECREDOC r
            JOIN NOMEAREA n ON n.codare = r.codare AND n.dtafimare IS NULL
            WHERE r.dtavalini <= '{$hoje}' AND (r.dtavalfim IS NULL OR r.dtavalfim >= '{$hoje}')");
        $porArea = [];
        foreach ($credenciamentos as $l) {
            $chave = $l['codpes'].'-'.$l['codare'];
            $niveis = array_unique([...($porArea[$chave]['niveis'] ?? []), trim($l['nivare'])]);
            $ate = max($porArea[$chave]['ate'] ?? '', (string) $l['ate']) ?: null;
            $porArea[$chave] = ['niveis' => $niveis, 'ate' => $ate] + $l;
        }
        $saida = [];
        foreach ($this->porDocente($porArea, $codpes, fn ($l) => [
            'programa' => trim($l['programa']),
            'area' => trim($l['area']),
            // desde 2000, quem orienta doutorado orienta também mestrado
            'nivel' => in_array('DO', $l['niveis'], true) ? 'Mestrado e doutorado' : 'Mestrado',
            'desde' => (int) $l['desde'] ?: null,
            'ate' => $l['ate'],
        ], fn ($l) => mb_strtolower($l['programa'])) as $pessoa => $lista) {
            $saida[$pessoa]['credenciamentos'] = $lista;
        }

        return $saida;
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
