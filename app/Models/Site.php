<?php

namespace App\Models;

use App\Support\PaginasProntas;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Site extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['sem_pagina' => 'boolean', 'blocos_prontos' => 'array', 'secoes_prontas' => 'array'];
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

    /** Endereço para links públicos: null se a pessoa não quer ter página ou ainda não tem endereço */
    public function enderecoPublico(): ?Endereco
    {
        return $this->sem_pagina ? null : $this->endereco;
    }

    public function paginas(): HasMany
    {
        return $this->hasMany(Pagina::class)->orderBy('ordem')->orderBy('id');
    }

    /** Itens e subitens, na ordem em que aparecem */
    public function menuItens(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('ordem')->orderBy('id');
    }

    /** Põe no fim do menu ou tira dele uma página própria (pagina_id) ou pronta */
    public function alternarNoMenu(string $tipo, ?int $paginaId, bool $mostrar): void
    {
        $item = $this->menuItens()->where('tipo', $tipo)->where('pagina_id', $paginaId)->first();
        if ($mostrar && ! $item) {
            $this->menuItens()->create(['tipo' => $tipo, 'pagina_id' => $paginaId, 'ordem' => $this->menuItens()->max('ordem') + 1]);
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

    /** No ar enquanto a pessoa quiser ter página e puder administrá-la: docente não desativado ou admin */
    public function publicado(): bool
    {
        return ! $this->sem_pagina && User::autorizado($this->codpes);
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
