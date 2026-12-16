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

    protected $description = 'Copia do replicado as orientações em andamento, as disciplinas do semestre e os cursos de extensão ativos';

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

        // Todas as consultas já terminaram: grava tudo de uma vez. Quem não tem nada fica com listas vazias.
        DB::transaction(function () use ($docentes, $orientacoes, $disciplinas, $extensao) {
            foreach ($docentes as $codpes => $id) {
                Atividades::updateOrCreate(['docente_id' => $id], [
                    'semestre' => ReplicadoAtividades::semestre(),
                    'orientacoes' => $orientacoes[$codpes] ?? [],
                    'disciplinas' => $disciplinas[$codpes] ?? [],
                    'extensao' => $extensao[$codpes] ?? [],
                ]);
            }
        });

        $this->info(sprintf('OK: %d docentes com orientações, %d com disciplinas, %d com cursos de extensão.',
            count($orientacoes), count($disciplinas), count($extensao)));

        return self::SUCCESS;
    }
}
