<?php

namespace App\Http\Controllers;

use App\Models\Site;
use Illuminate\Http\Request;

/**
 * Passo a passo do botão "Configurar minha página": uma pergunta por tela, que pode ser refeito quando a pessoa quiser.
 * Grava pelas mesmas rotas da tela completa (engrenagem); o campo "passo" diz para onde ir depois de salvar.
 */
class AssistenteController extends Controller
{
    const PASSOS = [
        'foto' => 'Foto',
        'cores' => 'Cores',
        'link' => 'Link',
        'lattes' => 'Lattes',
        'paginas' => 'Páginas',
        'menu' => 'Menu',
        'pronto' => 'Pronto',
    ];

    const SUGESTOES = ['Pesquisa', 'Ensino', 'Publicações', 'Orientações', 'Projetos', 'Contato'];

    public function show(Request $request, string $passo = 'foto')
    {
        $site = $request->user()->site();
        $temLattes = (bool) $site->docente?->lattes()->exists();
        $passos = $this->passos($site, $temLattes);
        if (! isset($passos[$passo])) {
            return redirect()->route('assistente');
        }

        $chaves = array_keys($passos);
        $posicao = array_search($passo, $chaves, true);

        return view('configuracoes.assistente', [
            'site' => $site,
            'temLattes' => $temLattes,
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

    public function lattes(Request $request)
    {
        $dados = $request->validate(
            ['mostrar_lattes' => 'required|boolean'],
            ['mostrar_lattes.*' => 'Escolha uma das opções.'],
        );
        $request->user()->site()->update($dados);

        return $this->voltar('Escolha do Lattes salva.');
    }

    /** Só os passos que fazem sentido para a pessoa */
    private function passos(Site $site, bool $temLattes): array
    {
        $passos = self::PASSOS;
        if (! $temLattes) {
            unset($passos['lattes']);
        }
        if ($site->paginas->isEmpty()) {
            unset($passos['menu']); // não há o que ordenar
        }

        return $passos;
    }
}
