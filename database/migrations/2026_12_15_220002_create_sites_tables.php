<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Um site por pessoa (docente ou admin), ligado pelo número USP
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('codpes')->unique();
            $table->string('nome');
            $table->string('paleta', 20)->nullable(); // chave de App\Support\Paleta::TODAS; null = a padrão
            $table->boolean('mostrar_lattes')->default(false); // item "Lattes" no menu
            $table->unsignedInteger('lattes_ordem')->default(9999);
            $table->timestamps();
        });

        // Todos os endereços que levam a um site: o do e-mail (padrao) e o link alternativo
        Schema::create('enderecos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('slug', 60)->unique();
            $table->boolean('padrao')->default(false);
            $table->timestamps();
        });

        Schema::create('paginas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('titulo');
            $table->string('slug', 100);
            $table->longText('conteudo')->nullable();
            $table->boolean('no_menu')->default(true);
            $table->string('lateral', 10)->nullable(); // bloco ao lado do texto: "esquerda", "direita" ou nenhum
            $table->unsignedInteger('ordem')->default(0);
            $table->timestamps();
            $table->unique(['site_id', 'slug']);
        });

        // Uma linha a cada gravação da página, inclusive a atual
        Schema::create('versoes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pagina_id')->constrained('paginas')->cascadeOnDelete();
            $table->string('titulo');
            $table->longText('conteudo')->nullable();
            $table->timestamps();
        });

        // Imagens das páginas e fotos das pessoas
        Schema::create('imagens', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('caminho');
            $table->timestamps();
        });

        // Anexos das páginas: pdf, Word, planilhas...
        Schema::create('arquivos', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('caminho');
            $table->string('nome'); // como a pessoa o enviou; é o nome usado ao baixar
            $table->timestamps();
        });

        // Ficam por último porque apontam para tabelas que também apontam para sites
        Schema::table('sites', function (Blueprint $table) {
            // página que abre no endereço do site; null = o Lattes ou, sem ele, só os dados da pessoa
            $table->foreignId('pagina_inicial_id')->nullable()->constrained('paginas')->nullOnDelete();
            // foto na lista de docentes; null = as iniciais
            $table->foreignUuid('foto_id')->nullable()->constrained('imagens')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sites', function (Blueprint $table) {
            $table->dropConstrainedForeignId('foto_id');
            $table->dropConstrainedForeignId('pagina_inicial_id');
        });
        Schema::dropIfExists('arquivos');
        Schema::dropIfExists('imagens');
        Schema::dropIfExists('versoes');
        Schema::dropIfExists('paginas');
        Schema::dropIfExists('enderecos');
        Schema::dropIfExists('sites');
    }
};
