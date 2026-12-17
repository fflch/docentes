<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // O histórico, mostrado abaixo do que está em andamento. null = ainda não copiado: o atividades:sync seguinte preenche.
        Schema::table('atividades', function (Blueprint $table) {
            $table->json('orientacoes_concluidas')->nullable();
            $table->json('disciplinas_anteriores')->nullable();
            $table->json('extensao_concluida')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('atividades', fn (Blueprint $table) => $table->dropColumn(['orientacoes_concluidas', 'disciplinas_anteriores', 'extensao_concluida']));
    }
};
