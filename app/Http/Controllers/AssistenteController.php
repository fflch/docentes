<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Support\PaginasProntas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Passo a passo do botão "Configurar minha página": uma pergunta por tela, que pode ser refeito quando a pessoa quiser.
 * Grava pelas mesmas rotas da tela completa (engrenagem); o campo "passo" diz para onde ir depois de salvar.
 */
class AssistenteController extends Controller
{
    const PASSOS = [
        'ter-pagina' => 'Ter página',
        'foto' => 'Foto',
        'cores' => 'Cores',
        'link' => 'Link',
        'prontas' => 'Páginas prontas',
        'paginas' => 'Páginas',
        'menu' => 'Menu',
        'pronto' => 'Pronto',
    ];

    const SUGESTOES = ['Pesquisa', 'Ensino', 'Publicações', 'Orientações', 'Projetos', 'Contato'];

    public function show(Request $request, string $passo = 'ter-pagina')
    {
        $site = $request->user()->site();
        $prontas = PaginasProntas::disponiveis($site);
        $passos = $this->passos($site, $prontas);
        if (! isset($passos[$passo])) {
            return redirect()->route('assistente');
        }

        $chaves = array_keys($passos);
        $posicao = array_search($passo, $chaves, true);

        return view('configuracoes.assistente', [
            'site' => $site,
            'prontas' => $prontas,
            'menuItens' => $site->menuItens()->with('pagina')->get(),
            'paginas' => $site->paginas,
            'alternativo' => $site->alternativo,
            'passos' => $passos,
            'atual' => $passo,
            'numero' => $posicao + 1,
            'anterior' => $chaves[$posicao - 1] ?? null,
            'proximo' => $chaves[$posicao + 1] ?? null,
            'sugestoes' => array_diff(self::SUGESTOES, $site->paginas->pluck('titulo')->all()),
        ]);
    }

    /** Quais páginas prontas ficam no menu; a posição é escolhida no passo do menu */
    public function prontas(Request $request)
    {
        $escolhidas = $request->validate(['prontas' => 'array', 'prontas.*' => 'string'])['prontas'] ?? [];
        $site = $request->user()->site();
        DB::transaction(function () use ($site, $escolhidas) {
            foreach (array_keys(PaginasProntas::disponiveis($site)) as $tipo) {
                $site->alternarNoMenu($tipo, null, in_array($tipo, $escolhidas, true));
            }
        });

        return $this->voltar('Escolha das páginas prontas salva.');
    }

    /** Só os passos que fazem sentido para a pessoa */
    private function passos(Site $site, array $prontas): array
    {
        $passos = self::PASSOS;
        if ($site->sem_pagina) {
            return array_intersect_key($passos, array_flip(['ter-pagina', 'foto', 'pronto'])); // a foto aparece na lista de docentes
        }
        if (! $prontas) {
            unset($passos['prontas']);
        }
        if (! $prontas && $site->paginas->isEmpty()) {
            unset($passos['menu']); // não há o que ordenar
        }

        return $passos;
    }
}
