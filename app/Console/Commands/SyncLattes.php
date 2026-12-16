<?php

namespace App\Console\Commands;

use App\Models\Docente;
use App\Models\Lattes;
use App\Services\ReplicadoLattes;
use App\Support\LattesXml;
use Illuminate\Console\Command;

class SyncLattes extends Command
{
    protected $signature = 'lattes:sync {--todos : baixa de novo todos os currículos, mesmo os que não mudaram}';

    protected $description = 'Copia do replicado as informações do Lattes dos docentes (só os currículos que mudaram)';

    public function handle(ReplicadoLattes $replicado): int
    {
        $docentes = Docente::visiveis()->pluck('id', 'codpes');
        $datas = $replicado->datas($docentes->keys()->all());
        if (! $datas) {
            $this->error('Nenhum currículo encontrado. Rode antes o docentes:sync.');

            return self::FAILURE;
        }

        $locais = Lattes::get(['docente_id', 'atualizado_em'])->keyBy('docente_id');
        // copiados por uma versão anterior da extração: baixa de novo mesmo que o currículo não tenha mudado
        $emDia = Lattes::whereNotNull('producao')->where('perfil->versao', LattesXml::VERSAO)->pluck('docente_id', 'docente_id');
        $pendentes = array_filter($datas, function ($d, $codpes) use ($docentes, $locais, $emDia) {
            $local = $locais->get($docentes[$codpes]);

            return $this->option('todos') || ! $local || ! $emDia->has($docentes[$codpes])
                || $local->atualizado_em?->toDateString() !== $d['data'];
        }, ARRAY_FILTER_USE_BOTH);
        $this->info(count($datas).' docentes com Lattes, '.count($pendentes).' para atualizar.');

        // Grava um por um: se a conexão cair, a próxima execução continua de onde parou
        $falhas = 0;
        foreach ($pendentes as $codpes => $d) {
            $xml = $replicado->xml($d['id']);
            if (! $xml) {
                $this->warn("Lattes {$d['id']}: arquivo ilegível, mantida a cópia anterior.");
                $falhas++;

                continue;
            }
            Lattes::updateOrCreate(['docente_id' => $docentes[$codpes]],
                ['id_lattes' => $d['id'], 'atualizado_em' => $d['data']] + LattesXml::extrair($xml));
        }

        $this->info('OK: '.(count($pendentes) - $falhas)." atualizados, {$falhas} com falha.");

        return self::SUCCESS;
    }
}
