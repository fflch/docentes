@extends('layout')

@section('styles')
@parent
<style>
  /* usa as cores da skin fflch; em outra skin valem as cores depois da vírgula */
  .docentes { --cor: var(--fflch-blue, #062b6f); --fundo: var(--fflch-blue-50, #eef2fa); --destaque: var(--fflch-accent, #fcb421); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; }
  .docentes .suave { color: var(--suave); }

  .docentes .abertura { background: var(--fundo); border-radius: 1rem; padding: 2.25rem 2.5rem; margin-bottom: 2.25rem; }
  .docentes h1 { font-size: 2.25rem; font-weight: 700; letter-spacing: -.02em; margin: 0 0 1.25rem; color: var(--cor); }
  .docentes .controles { display: flex; flex-wrap: wrap; gap: 1rem; align-items: center; }
  .docentes .busca { position: relative; flex: 1 1 18rem; max-width: 34rem; }
  .docentes .busca svg { position: absolute; left: 1.1rem; top: 1.05rem; color: var(--suave); pointer-events: none; }
  .docentes .busca input { width: 100%; height: 3.1rem; padding: 0 1.25rem 0 2.9rem; font-size: 1.05rem; border: 1px solid transparent; border-radius: 2rem; background: #fff; }
  .docentes .busca input::placeholder { color: var(--suave); }
  .docentes .busca input:focus { outline: 0; border-color: var(--cor); box-shadow: 0 0 0 3px rgba(6, 43, 111, .15); }
  .docentes .filtro { display: flex; border: 0; padding: .25rem; margin: 0; background: #fff; border-radius: 2rem; }
  .docentes .filtro label { margin: 0; cursor: pointer; }
  .docentes .filtro input { position: absolute; opacity: 0; }
  .docentes .filtro span { display: block; padding: .55rem 1rem; border-radius: 2rem; color: var(--cor); transition: background .15s, color .15s; }
  .docentes .filtro input:checked + span { background: var(--cor); color: #fff; }
  .docentes .filtro input:focus-visible + span { box-shadow: 0 0 0 3px var(--destaque); }

  .docentes .colunas { display: grid; grid-template-columns: 16rem minmax(0, 1fr); gap: 2.5rem; align-items: start; }
  .docentes nav { position: sticky; top: 1rem; }
  .docentes nav ul { list-style: none; margin: 0; padding: 0; }
  .docentes nav a { display: flex; justify-content: space-between; gap: .75rem; padding: .55rem .9rem; border-radius: .6rem; color: inherit; line-height: 1.3; transition: background .15s; }
  .docentes nav a:hover, .docentes nav a:focus { background: var(--fundo); text-decoration: none; }
  .docentes nav a[aria-current] { background: var(--fundo); font-weight: 600; color: var(--cor); }
  .docentes nav span { font-weight: 400; color: var(--suave); font-variant-numeric: tabular-nums; }

  .docentes section { margin-bottom: 3rem; scroll-margin-top: 1rem; }
  .docentes h2 { font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; color: var(--cor); margin: 0 0 1.1rem; }
  .docentes h3 { font-size: 1rem; font-weight: 600; margin: 0 0 .75rem; }
  .docentes h3 span { font-weight: 400; color: var(--suave); }
  .docentes .nomes { list-style: none; margin: 0 0 1.75rem; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(17rem, 1fr)); gap: .6rem; }
  .docentes .pessoa { display: flex; align-items: center; gap: .85rem; height: 100%; padding: .7rem .85rem; border: 1px solid var(--linha); border-radius: .8rem; color: inherit; line-height: 1.3; transition: border-color .15s, background .15s; }
  .docentes a.pessoa:hover, .docentes a.pessoa:focus { text-decoration: none; border-color: var(--cor); background: var(--fundo); }
  .docentes .iniciais { flex: 0 0 2.6rem; width: 2.6rem; height: 2.6rem; object-fit: cover; display: grid; place-items: center; border-radius: 50%; background: var(--fundo); color: var(--cor); font-size: .9rem; font-weight: 600; }
  .docentes a.pessoa:hover .iniciais { background: var(--destaque); color: var(--cor); }
  .docentes .nome { display: block; font-weight: 500; }
  .docentes a.pessoa:hover .nome { color: var(--cor); }
  .docentes .funcao { display: block; font-size: .875rem; color: var(--suave); }
  .docentes .url { display: block; margin-top: .15rem; font-size: .8rem; color: var(--cor); overflow-wrap: anywhere; }
  .docentes .nomes li { position: relative; }
  .docentes .logar-como { position: absolute; right: .7rem; bottom: .55rem; padding: .15rem .6rem; font-size: .8rem; border: 1px solid var(--linha); border-radius: 1rem; background: #fff; color: var(--cor); }
  .docentes .logar-como:hover, .docentes .logar-como:focus { background: var(--destaque); border-color: var(--destaque); }
  .com-logar .pessoa { padding-bottom: 2.9rem; } /* espaço do botão, para não cobrir nomes longos */
  .docentes [hidden] { display: none !important; }

  @media (max-width: 991px) {
    .docentes .abertura { padding: 1.5rem 1.25rem; }
    .docentes h1 { font-size: 1.75rem; }
    .docentes .filtro span { padding: .5rem .7rem; font-size: .9rem; white-space: nowrap; }
    .docentes .colunas { grid-template-columns: minmax(0, 1fr); gap: 1.75rem; }
    .docentes nav { position: static; overflow-x: auto; }
    .docentes nav ul { display: flex; gap: .4rem; padding-bottom: .5rem; }
    .docentes .logar-como { padding: .35rem .8rem; }
    .docentes nav a { white-space: nowrap; background: var(--fundo); }
  }
  @media (prefers-reduced-motion: no-preference) { html { scroll-behavior: smooth; } }
</style>
@endsection

@section('content')
@php
  $logarComo = Route::has('SenhaunicaLoginAs') && Gate::allows('admin');
@endphp
@if ($logarComo)
  {{-- mesma rota do loginas da senhaunica-socialite; cada botão envia o codpes do docente --}}
  <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
@endif
@if ($grupos->isEmpty())
  <p class="alert alert-info">Nenhum docente na base local. Rode <code>php artisan docentes:sync</code>.</p>
@else
<div class="docentes{{ $logarComo ? ' com-logar' : '' }}">
  <div class="abertura">
    <h1>Docentes por departamento</h1>
    <div class="controles">
      <div class="busca">
        <svg width="18" height="18" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="7.5" cy="7.5" r="5.5"/><path d="M12 12l4.5 4.5"/></svg>
        <input type="search" id="busca" placeholder="Buscar por nome" aria-label="Buscar por nome" autocomplete="off">
      </div>
      <fieldset class="filtro" aria-label="Situação">
        <label><input type="radio" name="situacao" value="" checked><span>Todos</span></label>
        <label><input type="radio" name="situacao" value="ativos"><span>{{ $grupos->sum(fn ($g) => $g['ativos']->count()) }} ativos</span></label>
        <label><input type="radio" name="situacao" value="aposentados"><span>{{ $grupos->sum(fn ($g) => $g['aposentados']->count()) }} aposentados</span></label>
      </fieldset>
    </div>
  </div>

  <div class="colunas">
    <nav aria-label="Departamentos">
      <ul>
        @foreach ($grupos as $grupo)
          <li><a href="{{ ltrim(request()->getPathInfo(), '/') }}#{{ $grupo['id'] }}">{{ $grupo['nome'] }} <span>{{ $grupo['docentes']->count() }}</span></a></li>
        @endforeach
      </ul>
    </nav>

    <div>
      <p id="nada" class="suave" role="status" hidden>Nenhum docente encontrado com esse nome.</p>
      @foreach ($grupos as $grupo)
        <section id="{{ $grupo['id'] }}">
          <h2>{{ $grupo['nome'] }}</h2>
          @foreach (['ativos' => 'Ativos', 'aposentados' => 'Aposentados'] as $tipo => $titulo)
            @continue($grupo[$tipo]->isEmpty())
            <div class="{{ $tipo }}">
              <h3>{{ $titulo }} <span>{{ $grupo[$tipo]->count() }}</span></h3>
              <ul class="nomes">
                @foreach ($grupo[$tipo] as $docente)
                  @php
                    $endereco = $docente->site?->enderecoPublico();
                  @endphp
                  <li>
                    {{-- sem endereço (falta o e-mail @usp.br) ou com a página desativada pela pessoa, o cartão não é link --}}
                    <{{ $endereco ? 'a' : 'div' }} class="pessoa" @if ($endereco) href="{{ route('site', $endereco->slug) }}" @endif>
                      @include('partials.bolinha', ['nome' => $docente->nome, 'foto' => $docente->site?->foto])
                      <span>
                        <span class="nome">{{ $docente->nome }}</span>
                        <span class="funcao">{{ $docente->funcao }}</span>
                        {{-- sem o https://, para caber no cartão --}}
                        @if ($endereco) <span class="url">{{ Str::after(route('site', $endereco->slug), '://') }}</span> @endif
                      </span>
                    </{{ $endereco ? 'a' : 'div' }}>
                    @if ($logarComo)
                      <button class="logar-como" form="logar-como" name="codpes" value="{{ $docente->codpes }}" aria-label="Logar como {{ $docente->nome }}">Logar como</button>
                    @endif
                  </li>
                @endforeach
              </ul>
            </div>
          @endforeach
        </section>
      @endforeach
    </div>
  </div>
</div>
@endif
@endsection

@section('javascripts_bottom')
@parent
<script>
  (() => {
    const raiz = document.querySelector('.docentes');
    if (!raiz) return;

    // Filtra por nome (sem diferenciar acentos nem maiúsculas) e situação; esconde os grupos que ficarem vazios
    const busca = document.getElementById('busca');
    const simples = t => t.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
    const itens = [...raiz.querySelectorAll('.nomes li')].map(li => [li, simples(li.querySelector('.nome').textContent)]);
    const secoes = [...raiz.querySelectorAll('section')];
    const links = new Map([...raiz.querySelectorAll('nav a')].map(a => [a.hash.slice(1), a]));
    const filtrar = () => {
      const partes = simples(busca.value).split(/\s+/).filter(Boolean);
      const situacao = raiz.querySelector('[name=situacao]:checked').value;
      itens.forEach(([li, nome]) => li.hidden = !partes.every(p => nome.includes(p)) || (situacao && !li.closest('.' + situacao)));
      raiz.querySelectorAll('.ativos, .aposentados, section').forEach(el => el.hidden = !el.querySelector('li:not([hidden])'));
      secoes.forEach(s => {
        links.get(s.id).parentNode.hidden = s.hidden;
        links.get(s.id).querySelector('span').textContent = s.querySelectorAll('li:not([hidden])').length;
      });
      document.getElementById('nada').hidden = itens.some(([li]) => !li.hidden);
      marcar();
    };

    // Marca no índice o departamento que está na tela
    const marcar = () => {
      const visiveis = secoes.filter(s => !s.hidden);
      const atual = visiveis.filter(s => s.getBoundingClientRect().top < 120).pop() || visiveis[0];
      links.forEach((a, id) => id === atual?.id ? a.setAttribute('aria-current', 'true') : a.removeAttribute('aria-current'));
    };

    busca.addEventListener('input', filtrar);
    raiz.querySelectorAll('[name=situacao]').forEach(r => r.addEventListener('change', filtrar));
    addEventListener('scroll', marcar, { passive: true });
    filtrar(); // o navegador pode manter o texto ao voltar para a página
  })();
</script>
@endsection
