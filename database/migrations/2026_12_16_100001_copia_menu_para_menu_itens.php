<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Monta em menu_itens o menu que cada site já tinha, na mesma ordem. Só lê as colunas antigas
// (paginas.no_menu, sites.mostrar_lattes e sites.lattes_ordem), que ficam no banco sem uso
// para que a versão anterior do sistema continue funcionando se for preciso voltar a ela.
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            DB::table('menu_itens')->delete(); // permite rodar de novo se algo falhar no meio

            foreach (DB::table('sites')->get(['id', 'mostrar_lattes', 'lattes_ordem']) as $site) {
                $itens = DB::table('paginas')->where('site_id', $site->id)->where('no_menu', true)
                    ->orderBy('ordem')->orderBy('id')->get(['id', 'ordem'])
                    ->map(fn ($p) => ['ordem' => $p->ordem, 'tipo' => 'pagina', 'pagina_id' => $p->id]);
                if ($site->mostrar_lattes) {
                    $itens->push(['ordem' => $site->lattes_ordem, 'tipo' => 'lattes', 'pagina_id' => null]);
                }
                foreach ($itens->sortBy('ordem')->values() as $posicao => $item) {
                    DB::table('menu_itens')->insert([
                        'site_id' => $site->id,
                        'tipo' => $item['tipo'],
                        'pagina_id' => $item['pagina_id'],
                        'ordem' => $posicao + 1,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        // nada a desfazer: a tabela é apagada pela migration anterior
    }
};
