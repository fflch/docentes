<?php

namespace App\Console\Commands;

use App\Models\Atividades;
use App\Models\Docente;
use App\Services\ReplicadoAtividades;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncAtividades extends Command
{
    protected $signature = 'atividades:sync';

    protected $description = 'Copia do replicado as orientações, disciplinas e cursos de extensão: os em andamento e os já concluídos';

    public function handle(ReplicadoAtividades $replicado): int
    {
        $docentes = Docente::visiveis()->pluck('id', 'codpes');
        $codpes = $docentes->keys()->all();
        if (! $codpes) {
            $this->error('Nenhum docente no banco local. Rode antes o docentes:sync.');

            return self::FAILURE;
        }

        $this->info('Consultando as orientações...');
        $orientacoes = $replicado->orientacoes($codpes);
        // sempre há orientações na unidade; disciplinas e cursos podem faltar entre um semestre e outro
        if (! $orientacoes) {
            $this->error('O replicado não retornou orientações. Nada foi alterado.');

            return self::FAILURE;
        }
        $this->info('Consultando as disciplinas...');
        $disciplinas = $replicado->disciplinas($codpes);
        $this->info('Consultando os cursos de extensão...');
        $extensao = $replicado->extensao($codpes);

        // Histórico e programas: se uma consulta vier vazia para todos, foi falha do replicado e fica o que já estava gravado
        $historico = [];
        $this->info('Consultando as orientações concluídas...');
        $historico['orientacoes_concluidas'] = $replicado->orientacoesConcluidas($codpes);
        $this->info('Consultando as disciplinas de outros semestres...');
        $historico['disciplinas_anteriores'] = $replicado->disciplinasAnteriores($codpes);
        $this->info('Consultando os cursos de extensão concluídos...');
        $historico['extensao_concluida'] = $replicado->extensaoConcluida($codpes);
        $this->info('Consultando os programas de pós-graduação...');
        $historico['programas'] = $replicado->programas($codpes);
        foreach (array_keys(array_filter($historico, fn ($h) => ! $h)) as $coluna) {
            $this->warn("O replicado não retornou nada para {$coluna}: fica o que já estava gravado.");
        }
        $historico = array_filter($historico);

        // Todas as consultas já terminaram: grava tudo de uma vez. Quem não tem nada fica com listas vazias.
        DB::transaction(function () use ($docentes, $orientacoes, $disciplinas, $extensao, $historico) {
            foreach ($docentes as $codpes => $id) {
                Atividades::updateOrCreate(['docente_id' => $id], [
                    'semestre' => ReplicadoAtividades::semestre(),
                    'orientacoes' => $orientacoes[$codpes] ?? [],
                    'disciplinas' => $disciplinas[$codpes] ?? [],
                    'extensao' => $extensao[$codpes] ?? [],
                ] + array_map(fn ($h) => $h[$codpes] ?? [], $historico));
            }
        });

        $this->info(sprintf('OK: %d docentes com orientações, %d com disciplinas, %d com cursos de extensão.',
            count($orientacoes), count($disciplinas), count($extensao)));
        $this->info(sprintf('Histórico: %d docentes com orientações concluídas, %d com disciplinas de outros semestres, %d com cursos de extensão concluídos.',
            count($historico['orientacoes_concluidas'] ?? []), count($historico['disciplinas_anteriores'] ?? []), count($historico['extensao_concluida'] ?? [])));

        return self::SUCCESS;
    }
}
