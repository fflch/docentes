<?php

namespace App\Models;

use App\Support\Idiomas;
use App\Support\PaginasProntas;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Site extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sem_pagina' => 'boolean', 'blocos_prontos' => 'array', 'secoes_prontas' => 'array', 'idiomas' => 'array', 'paginas_iniciais' => 'array', 'desativado_em' => 'datetime'];
    }

    /** O site de um docente já nasce com todas as páginas prontas no menu */
    protected static function booted(): void
    {
        static::created(function (Site $site) {
            if ($site->docente()->exists()) {
                foreach (array_keys(PaginasProntas::TODAS) as $tipo) {
                    $site->alternarNoMenu($tipo, null, true);
                }
            }
        });
    }

    public function docente(): BelongsTo
    {
        return $this->belongsTo(Docente::class, 'codpes', 'codpes');
    }

    /** Todos os endereços: o do e-mail e o link alternativo */
    public function enderecos(): HasMany
    {
        return $this->hasMany(Endereco::class);
    }

    /** Endereço do e-mail @usp.br */
    public function padrao(): HasOne
    {
        return $this->hasOne(Endereco::class)->where('padrao', true);
    }

    /** Link alternativo escolhido pela pessoa (um só) */
    public function alternativo(): HasOne
    {
        return $this->hasOne(Endereco::class)->where('padrao', false);
    }

    /** Endereço usado na listagem: o alternativo ou, se não houver, o do e-mail */
    public function endereco(): HasOne
    {
        return $this->hasOne(Endereco::class)->ofMany(['padrao' => 'min', 'id' => 'min']);
    }

    /** Endereço para links públicos: null se a pessoa não quer ter página, se o admin desativou o site ou se ainda não tem endereço */
    public function enderecoPublico(): ?Endereco
    {
        return $this->sem_pagina || $this->desativado_em ? null : $this->endereco;
    }

    /** Páginas de um idioma (sem dizer qual, as em português). create() já grava o idioma. */
    public function paginas(string $idioma = Idiomas::PADRAO): HasMany
    {
        return $this->hasMany(Pagina::class)->withAttributes(['idioma' => $idioma])->orderBy('ordem')->orderBy('id');
    }

    /** As páginas de todos os idiomas: para achar uma pelo número ou ver onde um anexo é usado */
    public function todasAsPaginas(): HasMany
    {
        return $this->hasMany(Pagina::class);
    }

    /** Itens e subitens do menu de um idioma, na ordem em que aparecem */
    public function menuItens(string $idioma = Idiomas::PADRAO): HasMany
    {
        return $this->hasMany(MenuItem::class)->withAttributes(['idioma' => $idioma])->orderBy('ordem')->orderBy('id');
    }

    /** Outros idiomas ligados pela pessoa, na ordem de Idiomas::TODOS */
    public function idiomasAtivos(): array
    {
        return array_values(array_intersect(array_keys(Idiomas::TODOS), $this->idiomas ?? []));
    }

    /** O português ou um idioma ligado? */
    public function temIdioma(?string $idioma): bool
    {
        return $idioma === Idiomas::PADRAO || in_array($idioma, $this->idiomasAtivos(), true);
    }

    /** Página que abre em /fulano/en; null = só o nome da pessoa. Em português, ver inicial(). */
    public function paginaInicialEm(string $idioma): ?Pagina
    {
        $id = $this->paginas_iniciais[$idioma] ?? null;

        return $id ? $this->paginas($idioma)->find($id) : null;
    }

    /** Põe no fim do menu ou tira dele uma página própria (pagina_id) ou pronta */
    public function alternarNoMenu(string $tipo, ?int $paginaId, bool $mostrar, string $idioma = Idiomas::PADRAO): void
    {
        $item = $this->menuItens($idioma)->where('tipo', $tipo)->where('pagina_id', $paginaId)->first();
        if ($mostrar && ! $item) {
            $this->menuItens($idioma)->create(['tipo' => $tipo, 'pagina_id' => $paginaId, 'ordem' => $this->menuItens($idioma)->max('ordem') + 1]);
        } elseif (! $mostrar) {
            $item?->delete(); // os subitens dele viram itens
        }
    }

    public function paginaInicial(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_inicial_id');
    }

    /**
     * O que abre no endereço do site: "pagina:12", o tipo de uma página pronta ou null (só os dados da pessoa).
     * Sem escolha, ou se a página pronta escolhida não existir mais, é o Lattes. $prontas: PaginasProntas::disponiveis()
     */
    public function inicial(array $prontas): ?string
    {
        if ($this->pagina_inicial_id) {
            return MenuItem::PAGINA.':'.$this->pagina_inicial_id;
        }

        return isset($prontas[$this->pagina_inicial_pronta]) ? $this->pagina_inicial_pronta : (isset($prontas['lattes']) ? 'lattes' : null);
    }

    /** Blocos que uma página automática mostra, na ordem escolhida pela pessoa (PaginasProntas::secoes) */
    public function secoes(string $tipo): array
    {
        return PaginasProntas::secoes($tipo, $this->secoes_prontas);
    }

    /** Blocos de uma página automática que vêm fechados, só com o título (PaginasProntas::fechadas) */
    public function fechadas(string $tipo): array
    {
        return PaginasProntas::fechadas($tipo, $this->secoes_prontas);
    }

    public function imagens(): HasMany
    {
        return $this->hasMany(Imagem::class);
    }

    public function arquivos(): HasMany
    {
        return $this->hasMany(Arquivo::class);
    }

    /** Foto enviada pela pessoa; sem ela a lista mostra as iniciais */
    public function foto(): BelongsTo
    {
        return $this->belongsTo(Imagem::class, 'foto_id');
    }

    /** No ar enquanto a pessoa quiser ter página, for docente não desativado e o admin não o tiver desativado. Admin não tem página. */
    public function publicado(): bool
    {
        return ! $this->sem_pagina && ! $this->desativado_em && Docente::visiveis()->where('codpes', $this->codpes)->exists();
    }

    /** Apaga o site com tudo: endereços, páginas de todos os idiomas, versões, menu, imagens e arquivos (também do disco). Devolve quantos arquivos saíram do disco. */
    public function apagarTudo(): int
    {
        $caminhos = $this->imagens()->pluck('caminho')->merge($this->arquivos()->pluck('caminho'))->all();
        DB::transaction(function () {
            $this->update(['foto_id' => null, 'pagina_inicial_id' => null]);
            $this->delete(); // o resto sai em cascata
        });
        Storage::delete($caminhos);

        return count($caminhos);
    }

    /** Imagens e arquivos de um site desativado pelo admin só abrem para o dono, que pode corrigi-lo, e para o admin */
    public function visivelPara(?User $user): bool
    {
        return ! $this->desativado_em || ($user && ($user->codpes == $this->codpes || $user->can('admin')));
    }

    /**
     * Garante o endereço padrão (o que vem antes do @usp.br). Devolve false se ele já é de
     * outra pessoa ou é reservado: nesse caso o site fica com os endereços que já tinha.
     */
    public function definirEnderecoPadrao(?string $email): bool
    {
        $slug = Slug::doEmail($email);
        if ($slug === null) {
            return true; // sem e-mail @usp.br não há endereço padrão
        }

        $existente = Endereco::where('slug', $slug)->first();
        if (($existente && $existente->site_id !== $this->id) || Slug::reservado($slug)) {
            return false;
        }
        if ($existente?->padrao) {
            return true;
        }

        // O e-mail mudou: o endereço antigo só fica, como link alternativo, se a pessoa ainda não tiver um
        $padrao = Endereco::where('site_id', $this->id)->where('padrao', true);
        if ($existente || ! $this->alternativo()->exists()) {
            $padrao->update(['padrao' => false]);
        } else {
            $padrao->delete();
        }
        Endereco::updateOrCreate(['slug' => $slug], ['site_id' => $this->id, 'padrao' => true]);

        return true;
    }
}
