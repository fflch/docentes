<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // páginas automáticas postas em bloco lateral: [{"tipo": "disciplinas", "lado": "direita", "ordem": 2}, ...]
        // A ordem é a mesma sequência de paginas.ordem, para as duas se intercalarem. null = nenhuma.
        Schema::table('sites', fn (Blueprint $table) => $table->json('blocos_prontos')->nullable());
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('blocos_prontos'));
    }
};
