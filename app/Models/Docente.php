<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Docente copiado do replicado pelo comando docentes:sync.
 * "situacao" diz se é ativo ou aposentado; "desativado_em" diz se deixou de aparecer (faleceu ou saiu da unidade).
 */
class Docente extends Model
{
    const ATIVO = 'ativo';

    const APOSENTADO = 'aposentado';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'codpes' => 'integer',
            'falecido_em' => 'date',
            'desativado_em' => 'datetime',
        ];
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }

    public function site(): HasOne
    {
        return $this->hasOne(Site::class, 'codpes', 'codpes');
    }

    public function lattes(): HasOne
    {
        return $this->hasOne(Lattes::class);
    }

    public function atividades(): HasOne
    {
        return $this->hasOne(Atividades::class);
    }

    /** Ativos e aposentados que não foram desativados */
    public function scopeVisiveis(Builder $query): void
    {
        $query->whereNull('desativado_em');
    }

    public function scopeAtivos(Builder $query): void
    {
        $query->visiveis()->where('situacao', self::ATIVO);
    }

    public function scopeAposentados(Builder $query): void
    {
        $query->visiveis()->where('situacao', self::APOSENTADO);
    }
}
