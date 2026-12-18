<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\ArquivoController;
use App\Http\Controllers\AssistenteController;
use App\Http\Controllers\ConfiguracaoController;
use App\Http\Controllers\FotoController;
use App\Http\Controllers\ImagemController;
use App\Http\Controllers\IndexController;
use App\Http\Controllers\PaginaController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\VersaoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [IndexController::class, 'index'])->name('home');
Route::get('/imagens/{imagem}', [ImagemController::class, 'show'])->name('imagens.show');
Route::get('/arquivos/{arquivo}', [ArquivoController::class, 'show'])->name('arquivos.show');

Route::get('/admin/paginas', [AdminController::class, 'paginas'])->middleware(['auth', 'can:admin'])->name('admin.paginas');

// Cada pessoa (docente ou admin) configura só o próprio site
Route::middleware(['auth', 'can:configurar-site'])->prefix('configuracoes')->group(function () {
    Route::get('/', [ConfiguracaoController::class, 'index'])->name('configuracoes');
    Route::get('/passo-a-passo/{passo?}', [AssistenteController::class, 'show'])->name('assistente');
    Route::put('/ter-pagina', [ConfiguracaoController::class, 'terPagina'])->name('configuracoes.ter-pagina');
    Route::put('/paginas-prontas', [AssistenteController::class, 'prontas'])->name('configuracoes.prontas');
    Route::put('/paginas-prontas/conteudo', [ConfiguracaoController::class, 'secoes'])->name('configuracoes.secoes');
    Route::put('/endereco', [ConfiguracaoController::class, 'endereco'])->name('configuracoes.endereco');
    Route::put('/cores', [ConfiguracaoController::class, 'cores'])->name('configuracoes.cores');
    Route::put('/foto', [FotoController::class, 'update'])->name('configuracoes.foto');
    Route::delete('/foto', [FotoController::class, 'destroy']);
    Route::put('/menu', [ConfiguracaoController::class, 'menu'])->name('configuracoes.menu');
    Route::get('/arquivos', [ArquivoController::class, 'index'])->name('arquivos.index');
    Route::post('/arquivos', [ArquivoController::class, 'store'])->name('arquivos.store');
    Route::post('/imagens', [ImagemController::class, 'store'])->name('imagens.store');
    Route::delete('/imagens/{imagem}', [ImagemController::class, 'destroy'])->name('imagens.destroy');
    Route::delete('/arquivos/{arquivo}', [ArquivoController::class, 'destroy'])->name('arquivos.destroy');
    Route::put('/paginas/{pagina}/conteudo', [PaginaController::class, 'updateConteudo'])->name('paginas.conteudo');
    Route::get('/paginas/{pagina}/versoes', [VersaoController::class, 'index'])->name('versoes.index');
    Route::get('/paginas/{pagina}/versoes/{versao}', [VersaoController::class, 'show'])->name('versoes.show');
    Route::post('/paginas/{pagina}/versoes/{versao}/reverter', [VersaoController::class, 'reverter'])->name('versoes.reverter');
    Route::resource('paginas', PaginaController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
});

// Sites dos docentes. fallback() deixa esta rota por último: as rotas do sistema sempre vencem.
Route::get('/{slug}/{pagina?}', [SiteController::class, 'show'])->name('site')->fallback();
