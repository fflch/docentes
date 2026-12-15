<?php

namespace App\Http\Controllers;

use App\Models\Departamento;
use App\Models\Docente;

class IndexController extends Controller
{
    public function index()
    {
        $docentes = Docente::visiveis()->with(['site.endereco', 'site.foto'])->orderBy('nome')->get()->groupBy('departamento_id');

        $grupos = Departamento::orderBy('nome')->get()
            ->map(fn ($d) => ['id' => $d->sigla, 'nome' => $d->nome, 'docentes' => $docentes->get($d->id, collect())]);
        // aposentados sem departamento não são copiados; só cairia aqui um ativo ainda sem lotação
        $grupos->push(['id' => 'outros', 'nome' => 'Sem departamento informado', 'docentes' => $docentes->get('', collect())]);

        return view('index', [
            'grupos' => $grupos->filter(fn ($g) => $g['docentes']->isNotEmpty())
                ->map(fn ($g) => $g + [
                    'ativos' => $g['docentes']->where('situacao', Docente::ATIVO),
                    'aposentados' => $g['docentes']->where('situacao', Docente::APOSENTADO),
                ]),
        ]);
    }
}
