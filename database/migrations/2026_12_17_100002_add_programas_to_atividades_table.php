<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pós-graduação: programas em que a pessoa está credenciada. null = ainda não copiado.
        Schema::table('atividades', fn (Blueprint $table) => $table->json('programas')->nullable());
    }

    public function down(): void
    {
        Schema::table('atividades', fn (Blueprint $table) => $table->dropColumn('programas'));
    }
};
