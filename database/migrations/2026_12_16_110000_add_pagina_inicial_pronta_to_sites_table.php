<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            // página pronta que abre o site (chave de PaginasProntas::TODAS), quando pagina_inicial_id é null;
            // os dois null = o padrão: o Lattes ou, sem ele, só os dados da pessoa
            $table->string('pagina_inicial_pronta', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('pagina_inicial_pronta'));
    }
};
