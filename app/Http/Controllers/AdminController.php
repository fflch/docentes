<?php

namespace App\Http\Controllers;

use App\Models\Docente;

class AdminController extends Controller
{
    /** Docentes que criaram ao menos uma página; quem mexeu por último vem primeiro */
    public function paginas()
    {
        $docentes = Docente::visiveis()
            ->whereHas('site.paginas')
            ->with(['departamento', 'site.endereco', 'site.foto',
                // a data vem das versões: salvar o menu também muda o updated_at das páginas
                'site.paginas' => fn ($q) => $q->withMax('versoes', 'created_at')])
            ->get()
            ->each(fn ($d) => $d->alterado_em = $d->site->paginas->max('versoes_max_created_at'))
            ->sortByDesc('alterado_em');

        return view('admin.paginas', ['docentes' => $docentes]);
    }
}
