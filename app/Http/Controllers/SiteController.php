<?php

namespace App\Http\Controllers;

use App\Models\Endereco;
use App\Models\Pagina;
use App\Models\Site;
use Uspdev\UspTheme\Facades\UspTheme;

class SiteController extends Controller
{
    public function show(string $slug, ?string $pagina = null)
    {
        $endereco = Endereco::where('slug', strtolower($slug))->first();
        $site = $endereco?->site;
        abort_unless($site && $site->publicado(), 404);

        // no site do docente, o topo do tema mostra o nome dele e leva à página inicial do site
        $topo = ['nome' => $site->nome, 'url' => route('site', $endereco->slug)];

        $lattes = $site->docente?->lattes;
        $lattesInicial = $lattes && $site->pagina_inicial_id === null;
        if ($pagina === null ? $lattesInicial : strtolower($pagina) === 'lattes') {
            abort_unless($lattes && ($lattesInicial || $site->mostrar_lattes), 404);
            $this->montarMenu($site, $endereco->slug, null, true);

            return view('site.lattes', ['lattes' => $lattes, 'topo' => $topo] + $this->comum($site, null));
        }

        $atual = $pagina === null
            ? $site->paginaInicial
            : $site->paginas()->where('slug', strtolower($pagina))->firstOrFail();
        $this->montarMenu($site, $endereco->slug, $atual);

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

    /** Menu: só as páginas escolhidas, na ordem definida, com o endereço que o visitante usou */
    private function montarMenu(Site $site, string $slug, ?Pagina $atual, bool $noLattes = false): void
    {
        $url = fn (?Pagina $p) => route('site', $p && $p->id !== $site->pagina_inicial_id ? [$slug, $p->slug] : [$slug]);
        $paginas = $site->paginas()->where('no_menu', true)->get();
        $temLattes = (bool) $site->docente?->lattes;
        $lattesInicial = $temLattes && $site->pagina_inicial_id === null;
        $urlLattes = route('site', $lattesInicial ? [$slug] : [$slug, 'lattes']);

        // o tema imprime "text" sem escapar
        $itens = $paginas->map(fn ($p) => ['ordem' => $p->ordem, 'text' => e($p->titulo), 'title' => $p->titulo, 'url' => $url($p)]);
        if ($temLattes && $site->mostrar_lattes) {
            $itens->push(['ordem' => $site->lattes_ordem, 'text' => 'Lattes', 'url' => $urlLattes]);
        }
        $itens = $itens->sortBy('ordem')->values()->all();

        // sem a página inicial no menu, o nome da pessoa faz esse papel
        if (! in_array($url(null), array_column($itens, 'url'), true)) {
            array_unshift($itens, ['text' => e($site->nome), 'title' => $site->nome, 'url' => $url(null)]);
        }

        UspTheme::addMenu('site', $itens);
        UspTheme::activeUrl($noLattes ? $urlLattes : $url($atual));
    }
}
