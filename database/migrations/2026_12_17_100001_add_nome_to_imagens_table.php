<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // nome do arquivo como a pessoa o enviou, para reconhecer a imagem na lista; null nas enviadas antes desta coluna
        Schema::table('imagens', fn (Blueprint $table) => $table->string('nome')->nullable());
    }

    public function down(): void
    {
        Schema::table('imagens', fn (Blueprint $table) => $table->dropColumn('nome'));
    }
};
