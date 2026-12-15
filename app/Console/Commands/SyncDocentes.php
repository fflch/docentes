<?php

namespace App\Console\Commands;

use App\Models\Departamento;
use App\Models\Docente;
use App\Models\Site;
use App\Services\ReplicadoDocentes;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncDocentes extends Command
{
    protected $signature = 'docentes:sync';

    protected $description = 'Copia do replicado os docentes ativos e aposentados e desativa os que faleceram ou deixaram a unidade';

    public function handle(ReplicadoDocentes $replicado): int
    {
        $this->info('Consultando os docentes no replicado...');
        $linhas = $replicado->docentes();

        // Sem um dos dois grupos a consulta veio incompleta: não desativa ninguém nesse caso
        $vinculos = array_count_values(array_column($linhas, 'tipvinext'));
        if (empty($vinculos['Docente']) || empty($vinculos['Docente Aposentado'])) {
            $this->error('O replicado não retornou docentes ativos e aposentados. Nada foi alterado.');

            return self::FAILURE;
        }

        // Ativo vence aposentado quando a pessoa tem os dois vínculos
        $docentes = [];
        foreach ($linhas as $l) {
            $codpes = (int) $l['codpes'];
            if (! isset($docentes[$codpes]) || $l['tipvinext'] === 'Docente') {
                $docentes[$codpes] = $l;
            }
        }

        $this->info('Consultando os e-mails @usp.br...');
        $emails = $replicado->emailsUsp(array_keys($docentes));

        $this->info('Conferindo falecimentos...');
        $conhecidos = Docente::pluck('codpes')->all();
        $falecidos = $replicado->falecidos(array_unique(array_merge($conhecidos, array_keys($docentes))));

        // Todas as consultas já terminaram: grava tudo de uma vez
        DB::transaction(function () use ($docentes, $emails, $falecidos) {
            $departamentos = $this->gravarDepartamentos($docentes);

            foreach ($docentes as $codpes => $l) {
                $docente = Docente::updateOrCreate(['codpes' => $codpes], [
                    'nome' => $l['nompes'],
                    'situacao' => $l['tipvinext'] === 'Docente' ? Docente::ATIVO : Docente::APOSENTADO,
                    'funcao' => $l['nomfnc'] ?: null,
                    'email' => $emails[$codpes] ?? null,
                    'departamento_id' => $departamentos[(int) $l['codset']] ?? null,
                    'desativado_em' => null,
                    'falecido_em' => null,
                ]);

                $site = Site::updateOrCreate(['codpes' => $codpes], ['nome' => $docente->nome]);
                if (! $site->definirEnderecoPadrao($docente->email)) {
                    $this->warn("{$docente->nome}: o endereço do e-mail {$docente->email} já está em uso ou é reservado.");
                }
            }

            foreach ($falecidos as $codpes => $data) {
                Docente::where('codpes', $codpes)->update(['falecido_em' => $data]);
            }
            Docente::visiveis()
                ->where(fn ($q) => $q->whereNotNull('falecido_em')->orWhereNotIn('codpes', array_keys($docentes)))
                ->update(['desativado_em' => now()]);
        });

        $this->info(sprintf('OK: %d ativos, %d aposentados, %d desativados no banco local.',
            Docente::ativos()->count(), Docente::aposentados()->count(), Docente::whereNotNull('desativado_em')->count()));

        return self::SUCCESS;
    }

    /** @return array<int, int> codset => id local */
    private function gravarDepartamentos(array $docentes): array
    {
        $ids = [];
        foreach ($docentes as $l) {
            $codset = (int) $l['codset'];
            if ($codset && ! isset($ids[$codset])) {
                $ids[$codset] = Departamento::updateOrCreate(
                    ['codset' => $codset],
                    ['sigla' => $l['nomabvset'], 'nome' => $l['nomset']],
                )->id;
            }
        }

        return $ids;
    }
}
