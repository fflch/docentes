<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Cópia local dos docentes do replicado. Ninguém é apagado: quem falece ou deixa a unidade é desativado.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('docentes', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->unique();
            $table->string('nome');
            $table->string('situacao'); // ativo ou aposentado (última situação conhecida)
            $table->string('funcao')->nullable();
            $table->string('email')->nullable();
            $table->foreignId('departamento_id')->nullable()->constrained()->nullOnDelete();
            $table->date('falecido_em')->nullable();
            $table->timestamp('desativado_em')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('docentes');
    }
};
