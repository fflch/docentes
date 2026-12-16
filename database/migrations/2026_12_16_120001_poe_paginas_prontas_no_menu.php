<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// As páginas prontas passam a vir no menu por padrão (Site::booted cuida dos sites novos).
// Aqui entram, no fim do menu, nos sites de docentes que ainda não tinham nenhuma.
// Quem já tinha alguma fez a própria escolha: o menu fica como está.
return new class extends Migration
{
    public function up(): void
    {
        $tipos = ['lattes', 'orientacoes', 'disciplinas', 'extensao'];

        DB::transaction(function () use ($tipos) {
            $sites = DB::table('sites')
                ->whereIn('codpes', DB::table('docentes')->select('codpes'))
                ->whereNotIn('id', DB::table('menu_itens')->whereIn('tipo', $tipos)->select('site_id'))
                ->pluck('id');

            foreach ($sites as $id) {
                $ordem = (int) DB::table('menu_itens')->where('site_id', $id)->max('ordem');
                DB::table('menu_itens')->insert(array_map(fn ($tipo, $i) => [
                    'site_id' => $id,
                    'tipo' => $tipo,
                    'ordem' => $ordem + $i + 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ], $tipos, array_keys($tipos)));
            }
        });
    }

    public function down(): void
    {
        // nada a desfazer: não dá para saber quais itens a pessoa manteve por escolha
    }
};
