<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaginaRequest;
use App\Models\Pagina;
use App\Support\Html;
use Illuminate\Http\Request;

/** Subpáginas do site da pessoa logada. As buscas partem sempre do site dela. */
class PaginaController extends Controller
{
    public function create(Request $request)
    {
        return view('configuracoes.pagina', ['pagina' => new Pagina(['no_menu' => true, 'titulo' => $request->string('titulo')->limit(150, '')->toString()])]);
    }

    public function store(PaginaRequest $request)
    {
        $site = $request->user()->site();
        $site->paginas()->create($this->dados($request) + ['ordem' => $site->paginas()->max('ordem') + 1]);

        return $this->voltar('Página criada.');
    }

    public function edit(Request $request, int $pagina)
    {
        return view('configuracoes.pagina', ['pagina' => $request->user()->site()->paginas()->findOrFail($pagina)]);
    }

    public function update(PaginaRequest $request, int $pagina)
    {
        $request->user()->site()->paginas()->findOrFail($pagina)->update($this->dados($request));

        return $this->voltar('Página atualizada.');
    }

    /** Edição em contexto, feita na própria página pública: só o título e o texto */
    public function updateConteudo(Request $request, int $pagina)
    {
        $pagina = $request->user()->site()->paginas()->findOrFail($pagina);
        $request->validate([
            'titulo' => 'required|string|max:150',
            'conteudo' => 'nullable|string|max:1000000',
        ], ['titulo.required' => 'Informe o título da página.']);

        $pagina->update(['titulo' => $request->titulo, 'conteudo' => Html::limpar($request->conteudo)]);

        return back()->with('alert-success', 'Página atualizada.');
    }

    public function destroy(Request $request, int $pagina)
    {
        $request->user()->site()->paginas()->findOrFail($pagina)->delete();

        return $this->voltar('Página apagada.');
    }

    private function dados(PaginaRequest $request): array
    {
        return [
            'titulo' => $request->titulo,
            'slug' => $request->slug,
            'conteudo' => Html::limpar($request->conteudo),
            'no_menu' => $request->boolean('no_menu'),
            'lateral' => $request->lateral,
        ];
    }
}
