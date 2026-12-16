<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // O que o docente faz no momento, copiado do replicado pelo atividades:sync
        Schema::create('atividades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('docente_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('semestre', 5); // semestre das disciplinas da graduação: 20262 = 2º de 2026
            $table->json('orientacoes');
            $table->json('disciplinas');
            $table->json('extensao');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('atividades');
    }
};
