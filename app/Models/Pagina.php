<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pagina extends Model
{
    /** Blocos laterais em que a página pode aparecer, além de poder estar no menu */
    const LATERAIS = ['esquerda' => 'Esquerda', 'direita' => 'Direita'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['no_menu' => 'boolean'];
    }

    /** Cada gravação que muda o título ou o texto vira uma versão */
    protected static function booted(): void
    {
        static::saved(function (Pagina $pagina) {
            if ($pagina->wasRecentlyCreated || $pagina->wasChanged(['titulo', 'conteudo'])) {
                $pagina->versoes()->create($pagina->only(['titulo', 'conteudo']));
            }
        });
    }

    public function versoes(): HasMany
    {
        return $this->hasMany(Versao::class)->orderByDesc('id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }
}
