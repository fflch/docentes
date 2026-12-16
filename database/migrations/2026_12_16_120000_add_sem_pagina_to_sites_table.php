<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // a pessoa declarou que não quer uma página: o site sai do ar, mas nada é apagado
        Schema::table('sites', fn (Blueprint $table) => $table->boolean('sem_pagina')->default(false));
    }

    public function down(): void
    {
        Schema::table('sites', fn (Blueprint $table) => $table->dropColumn('sem_pagina'));
    }
};
