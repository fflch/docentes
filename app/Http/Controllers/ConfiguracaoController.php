<?php

namespace App\Http\Controllers;

use App\Models\Pagina;
use App\Support\Paleta;
use App\Support\Slug;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class ConfiguracaoController extends Controller
{
    public function index(Request $request)
    {
        $site = $request->user()->site();

        return view('configuracoes.index', [
            'site' => $site,
            'alternativo' => $site->alternativo,
            'paginas' => $site->paginas,
            'temLattes' => (bool) $site->docente?->lattes()->exists(),
        ]);
    }

    /** Link alternativo: um por pessoa, além do endereço do e-mail. Em branco, é removido. */
    public function endereco(Request $request)
    {
        $alternativo = $request->user()->site()->alternativo;
        $request->merge(['slug' => Str::lower(trim((string) $request->slug, " \t/"))]);

        if ($request->slug === '') {
            $alternativo?->delete();

            return $this->voltar('Link alternativo removido.');
        }

        $request->validate([
            'slug' => [
                'string', 'min:2', 'max:60', 'regex:'.Slug::FORMATO,
                Rule::unique('enderecos')->ignore($alternativo?->id),
                function ($atributo, $valor, $falha) {
                    if (Slug::reservado($valor)) {
                        $falha('Este endereço é reservado pelo sistema.');
                    }
                },
            ],
        ], [
            'slug.min' => 'O endereço precisa ter pelo menos 2 caracteres.',
            'slug.max' => 'O endereço pode ter no máximo 60 caracteres.',
            'slug.regex' => 'Use só letras sem acento, números, ponto, hífen e sublinhado.',
            'slug.unique' => 'Este endereço já está em uso.',
        ]);

        $request->user()->site()->alternativo()->updateOrCreate(['padrao' => false], ['slug' => $request->slug]);

        return $this->voltar('Link alternativo salvo.');
    }

    /** Paleta de cores do site; os logos acompanham */
    public function cores(Request $request)
    {
        $dados = $request->validate(
            ['paleta' => ['required', Rule::in(array_keys(Paleta::TODAS))]],
            ['paleta.*' => 'Escolha uma das combinações de cores.'],
        );
        $request->user()->site()->update($dados);

        return $this->voltar('Cores salvas.');
    }

    /** Ordem das páginas, quais aparecem no menu e nos blocos laterais e qual abre o site */
    public function menu(Request $request)
    {
        $dados = $request->validate([
            'ordem' => 'required|array',
            'ordem.*' => 'integer',
            'no_menu' => 'array',
            'no_menu.*' => 'integer',
            'pagina_inicial' => 'nullable|integer',
            'lateral' => 'array',
            'lateral.*' => ['nullable', Rule::in(array_keys(Pagina::LATERAIS))],
        ]);
        $noMenu = $dados['no_menu'] ?? [];
        $site = $request->user()->site();

        DB::transaction(function () use ($dados, $noMenu, $site) {
            foreach (array_values($dados['ordem']) as $posicao => $id) {
                if ((int) $id === 0) { // a linha do Lattes
                    $site->update(['lattes_ordem' => $posicao + 1, 'mostrar_lattes' => in_array(0, $noMenu)]);

                    continue;
                }
                $site->paginas()->whereKey($id)->update([
                    'ordem' => $posicao + 1,
                    'no_menu' => in_array($id, $noMenu),
                    'lateral' => $dados['lateral'][$id] ?? null,
                ]);
            }
            // a busca parte do site da pessoa: página de outro site vira null
            $site->update(['pagina_inicial_id' => $site->paginas()->find($dados['pagina_inicial'] ?? null)?->id]);
        });

        return $this->voltar('Páginas e menu atualizados.');
    }
}
