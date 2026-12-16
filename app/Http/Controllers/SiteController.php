<?php

namespace App\Http\Controllers;

use App\Models\Endereco;
use App\Models\MenuItem;
use App\Models\Pagina;
use App\Models\Site;
use App\Support\PaginasProntas;
use Uspdev\UspTheme\Facades\UspTheme;

class SiteController extends Controller
{
    public function show(string $slug, ?string $pagina = null)
    {
        $endereco = Endereco::where('slug', strtolower($slug))->first();
        $site = $endereco?->site;
        abort_unless($site && $site->publicado(), 404);

        // no site do docente, o topo do tema mostra o nome dele e leva à página inicial do site
        // "endereco" é o que se divulga: o link alternativo ou, se não houver, o do e-mail
        $topo = ['nome' => $site->nome, 'url' => route('site', $endereco->slug), 'endereco' => route('site', $site->endereco->slug)];

        $prontas = PaginasProntas::disponiveis($site);
        $inicial = $site->inicial($prontas);
        $pronta = $pagina === null
            ? (isset($prontas[$inicial]) ? $inicial : null)
            : array_search(strtolower($pagina), array_map(fn ($p) => $p['slug'], $prontas), true);
        if ($pronta) {
            // fora do menu, uma página pronta só é pública se for a página inicial
            abort_unless($pronta === $inicial || $site->menuItens()->where('tipo', $pronta)->exists(), 404);
            $this->montarMenu($site, $endereco->slug, $prontas, $pronta);

            return view('site.'.$pronta, [
                'topo' => $topo,
                'lattes' => $site->docente->lattes,
                'atividades' => $site->docente->atividades,
            ] + $this->comum($site, null));
        }

        $atual = $pagina === null
            ? $site->paginaInicial
            : $site->paginas()->where('slug', strtolower($pagina))->firstOrFail();
        $this->montarMenu($site, $endereco->slug, $prontas, $atual);

        return view('site.show', [
            'topo' => $topo,
            'docente' => $site->docente?->load('departamento'),
            'pagina' => $atual,
        ] + $this->comum($site, $atual));
    }

    /** O que toda página do site usa (site/layout.blade.php) */
    private function comum(Site $site, ?Pagina $atual): array
    {
        return [
            'site' => $site,
            // o dono edita as páginas ali mesmo
            'dono' => auth()->check() && auth()->user()->codpes == $site->codpes,
            // a página aberta não se repete no bloco lateral
            'laterais' => $site->paginas()->whereIn('lateral', array_keys(Pagina::LATERAIS))
                ->when($atual, fn ($q) => $q->whereKeyNot($atual->id))
                ->get()->groupBy('lateral'),
        ];
    }

    /** Menu escolhido pela pessoa, com o endereço que o visitante usou. $atual: a página aberta ou o tipo da página pronta */
    private function montarMenu(Site $site, string $slug, array $prontas, Pagina|string|null $atual): void
    {
        $inicio = route('site', $slug);
        $inicial = $site->inicial($prontas);
        $url = fn (Pagina|string|null $p) => $p === null || ($p instanceof Pagina ? MenuItem::PAGINA.':'.$p->id : $p) === $inicial
            ? $inicio
            : route('site', [$slug, $p->slug ?? $prontas[$p]['slug']]);

        // o tema imprime "text" sem escapar
        $link = fn (MenuItem $i) => match (true) {
            $i->tipo === MenuItem::PAGINA => ['text' => e($i->rotulo()), 'title' => $i->rotulo(), 'url' => $url($i->pagina)],
            isset($prontas[$i->tipo]) => ['text' => e($i->rotulo()), 'title' => $i->rotulo(), 'url' => $url($i->tipo)],
            default => null, // título sem página ou página pronta ainda sem dados
        };

        $porPai = $site->menuItens()->with('pagina')->get()->groupBy(fn ($i) => $i->pai_id ?? 0);
        $itens = [];
        $urls = [];
        foreach ($porPai->get(0, []) as $item) {
            $proprio = $link($item);
            $subitens = collect($porPai->get($item->id, []))->map($link)->filter()->values()->all();
            array_push($urls, ...array_column(array_filter([$proprio, ...$subitens]), 'url'));
            if ($subitens) {
                // no tema, um item com subitens só abre a lista: a página dele vai como a primeira da lista
                $itens[] = ['text' => e($item->rotulo()), 'title' => $item->rotulo(), 'submenu' => array_values(array_filter([$proprio, ...$subitens]))];
            } elseif ($proprio) {
                $itens[] = $proprio;
            }
        }

        // sem a página inicial no menu, o nome da pessoa faz esse papel
        if (! in_array($inicio, $urls, true)) {
            array_unshift($itens, ['text' => e($site->nome), 'title' => $site->nome, 'url' => $inicio]);
        }

        UspTheme::addMenu('site', $itens);
        UspTheme::activeUrl($url($atual));
    }
}
