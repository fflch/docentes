<?php

namespace App\Models;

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
        return ['mostrar_lattes' => 'boolean'];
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

    public function paginas(): HasMany
    {
        return $this->hasMany(Pagina::class)->orderBy('ordem')->orderBy('id');
    }

    public function paginaInicial(): BelongsTo
    {
        return $this->belongsTo(Pagina::class, 'pagina_inicial_id');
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

    /** No ar enquanto a pessoa puder administrá-lo: docente não desativado ou admin */
    public function publicado(): bool
    {
        return User::autorizado($this->codpes);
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
