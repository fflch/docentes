<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menu_itens', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            // subitem: aponta para o item em que está; se ele for apagado, o subitem vira item
            $table->foreignId('pai_id')->nullable()->constrained('menu_itens')->nullOnDelete();
            $table->string('tipo', 20); // MenuItem::PAGINA, MenuItem::GRUPO ou chave de PaginasProntas::TODAS
            $table->foreignId('pagina_id')->nullable()->constrained('paginas')->cascadeOnDelete();
            $table->string('titulo', 100)->nullable(); // null = o título da própria página
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menu_itens');
    }
};
