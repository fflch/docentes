<?php

namespace App\Http\Controllers;

use App\Models\Docente;
use App\Models\Site;
use App\Support\Disco;
use App\Support\Idiomas;
use App\Support\Moderacao;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/** Telas só do admin (gate "admin") */
class AdminController extends Controller
{
    /** Docentes que criaram ao menos uma página em português; quem mexeu por último vem primeiro */
    public function paginas()
    {
        return view('admin.paginas', ['docentes' => $this->comPaginas(fn ($q) => $q->where('idioma', Idiomas::PADRAO)), 'idiomas' => false]);
    }

    /** Docentes que criaram páginas em outros idiomas, com as páginas de cada idioma */
    public function idiomas()
    {
        return view('admin.paginas', ['docentes' => $this->comPaginas(fn ($q) => $q->where('idioma', '!=', Idiomas::PADRAO)), 'idiomas' => true]);
    }

    /** Espaço em disco: o total e o de cada site, do maior para o menor */
    public function disco()
    {
        $sites = Site::with(['endereco', 'foto'])
            ->withSum('imagens', 'tamanho')->withSum('arquivos', 'tamanho')
            ->withCount(['imagens', 'arquivos'])
            ->get()
            ->each(fn ($s) => $s->usado = (int) $s->imagens_sum_tamanho + (int) $s->arquivos_sum_tamanho)
            ->where('usado', '>', 0)
            ->sortByDesc('usado');

        return view('admin.disco', [
            'sites' => $sites,
            'total' => Disco::total(),
            'arquivos' => $sites->sum('imagens_count') + $sites->sum('arquivos_count'),
        ]);
    }

    /** Sites desativados, com o motivo */
    public function moderacao()
    {
        return view('admin.moderacao', [
            'sites' => Site::whereNotNull('desativado_em')->with(['endereco', 'foto'])->latest('desativado_em')->get(),
        ]);
    }

    public function desativarForm(Site $site)
    {
        return view('admin.motivo', [
            'site' => $site,
            'email' => Moderacao::email($site),
        ]);
    }

    public function desativar(Request $request, Site $site)
    {
        $motivo = $request->validate(
            ['motivo' => 'required|string|min:10|max:2000'],
            ['motivo.*' => 'Explique o motivo (de 10 a 2000 caracteres): ele vai no e-mail ao docente.'],
        )['motivo'];
        $enviado = Moderacao::desativarSite($site, $motivo, (int) $request->user()->codpes);

        return redirect()->route('admin.moderacao')->with('alert-success', "Site de {$site->nome} desativado.".$this->sobreEmail($enviado));
    }

    public function reativar(Site $site)
    {
        $enviado = Moderacao::reativarSite($site);

        return back()->with('alert-success', "Site de {$site->nome} reativado.".$this->sobreEmail($enviado));
    }

    /** Confirmação: mostra o dono e tudo o que será apagado, em todos os idiomas */
    public function apagarForm(Site $site)
    {
        $site->load(['docente', 'enderecos', 'todasAsPaginas'])->loadCount(['imagens', 'arquivos']);

        return view('admin.apagar', ['site' => $site, 'usado' => Disco::usado($site)]);
    }

    public function apagar(Request $request, Site $site)
    {
        $request->validate(['confirmacao' => ['required', 'in:'.$site->codpes]],
            ['confirmacao.*' => 'Digite o número USP ('.$site->codpes.') para confirmar.']);

        $nome = $site->nome;
        $arquivos = $site->apagarTudo();
        Log::info('Site apagado pelo admin', ['codpes' => $site->codpes, 'admin' => $request->user()->codpes, 'arquivos' => $arquivos]);

        return redirect()->route('admin.paginas')->with('alert-success', "Site de {$nome} apagado, com todas as páginas, imagens e arquivos.");
    }

    /** Docentes cujo site tem páginas que passam no filtro, com elas; quem mexeu por último vem primeiro */
    private function comPaginas(callable $filtro)
    {
        return Docente::visiveis()
            ->whereHas('site.todasAsPaginas', $filtro)
            ->with(['departamento', 'site.endereco', 'site.foto',
                // a data vem das versões: salvar o menu também muda o updated_at das páginas
                'site.todasAsPaginas' => fn ($q) => $filtro($q->withMax('versoes', 'created_at')->orderBy('idioma')->orderBy('ordem')->orderBy('id'))])
            ->get()
            ->each(fn ($d) => $d->alterado_em = $d->site->todasAsPaginas->max('versoes_max_created_at'))
            ->sortByDesc('alterado_em');
    }

    private function sobreEmail(bool $enviado): string
    {
        return $enviado ? ' O docente foi avisado por e-mail.' : ' Atenção: não foi possível enviar o e-mail ao docente (sem e-mail cadastrado ou falha no envio).';
    }
}
