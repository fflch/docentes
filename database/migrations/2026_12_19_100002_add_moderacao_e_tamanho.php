<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        // Site desativado pelo admin: fora do ar em todos os idiomas, com imagens e arquivos. Nada é apagado; o docente ainda entra e pode corrigir.
        Schema::table('sites', function (Blueprint $table) {
            $table->timestamp('desativado_em')->nullable()->index();
            $table->text('desativado_motivo')->nullable();
            $table->unsignedInteger('desativado_por')->nullable(); // codpes do admin
        });

        // Tamanho em bytes, para o uso de disco; os que já existem são medidos agora
        foreach (['imagens', 'arquivos'] as $tabela) {
            Schema::table($tabela, fn (Blueprint $table) => $table->unsignedBigInteger('tamanho')->default(0));
            DB::table($tabela)->select(['id', 'caminho'])->orderBy('id')->each(function ($linha) use ($tabela) {
                $tamanho = Storage::exists($linha->caminho) ? Storage::size($linha->caminho) : 0;
                DB::table($tabela)->where('id', $linha->id)->update(['tamanho' => $tamanho]);
            });
        }
    }

    public function down(): void
    {
        Schema::table('arquivos', fn (Blueprint $table) => $table->dropColumn('tamanho'));
        Schema::table('imagens', fn (Blueprint $table) => $table->dropColumn('tamanho'));
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn(['desativado_em', 'desativado_motivo', 'desativado_por']));
    }
};
