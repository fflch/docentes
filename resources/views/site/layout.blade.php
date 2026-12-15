@extends('layout')

{{-- Páginas do site do docente: o texto principal (@section('miolo')) e as páginas postas nos blocos laterais --}}
@section('styles')
@parent
@include('site.estilos')
<style>
  .com-laterais { display: grid; gap: 2rem; }
  .com-laterais > * { min-width: 0; }
  .com-laterais .bloco { padding: 1.25rem; margin-bottom: 1.25rem; border-radius: .8rem; background: var(--fflch-blue-50, #eef2fa); }
  .com-laterais .bloco h2 { font-size: 1.15rem; font-weight: 700; color: var(--fflch-blue, #062b6f); margin: 0 0 .75rem; }
  .com-laterais .bloco .conteudo-site > :last-child { margin-bottom: 0; }
  .com-laterais .lattes .row > * { flex: 0 0 100%; max-width: 100%; } /* o miolo fica estreito para duas colunas */
  @media (min-width: 992px) {
    .com-laterais { align-items: start; }
    .com-laterais.esquerda { grid-template-columns: 16rem minmax(0, 1fr); }
    .com-laterais.direita { grid-template-columns: minmax(0, 1fr) 16rem; }
    .com-laterais.esquerda.direita { grid-template-columns: 14rem minmax(0, 1fr) 14rem; }
    .com-laterais > * { grid-row: 1; }
    .com-laterais.esquerda > main { grid-column: 2; }
    .com-laterais > .lateral-esquerda { grid-column: 1; }
  }
</style>
@endsection

@section('content')
{{-- no celular os blocos ficam abaixo do texto --}}
<div class="{{ $laterais->isNotEmpty() ? 'com-laterais '.$laterais->keys()->implode(' ') : '' }}">
  <main>@yield('miolo')</main>
  @foreach ($laterais as $lado => $blocos)
    <aside class="lateral-{{ $lado }}" aria-label="Bloco lateral {{ $lado === 'esquerda' ? 'esquerdo' : 'direito' }}">
      @foreach ($blocos as $bloco)
        <section class="bloco">
          <h2>{{ $bloco->titulo }}</h2>
          {{-- HTML já limpo ao salvar (App\Support\Html) --}}
          <div class="conteudo-site">{!! $bloco->conteudo !!}</div>
          @if ($dono)
            <p class="mt-3 mb-0"><a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', $bloco) }}" aria-label="Editar {{ $bloco->titulo }}">Editar</a></p>
          @endif
        </section>
      @endforeach
    </aside>
  @endforeach
</div>
@endsection
