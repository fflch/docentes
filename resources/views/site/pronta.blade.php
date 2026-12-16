@extends('site.layout')

{{-- Base das páginas prontas copiadas pelo atividades:sync. Espera @section('lista') e as variáveis $titulo, $vazia e $mensagem. --}}
@section('title', $titulo.' - '.$site->nome)

@section('styles')
@parent
<style>
  /* usa as cores da skin fflch; em outra skin valem as cores depois da vírgula */
  .pronta { --cor: var(--fflch-blue, #062b6f); --suave: var(--fflch-muted, #5d6a85); --linha: var(--fflch-line, #e3e8f1); margin-bottom: 3rem; max-width: 85ch; }
  .pronta h1 { font-size: 2.25rem; font-weight: 700; letter-spacing: -.02em; margin: 0 0 .25rem; color: var(--cor); }
  .pronta h2 { font-size: 1.35rem; font-weight: 700; letter-spacing: -.01em; margin: 2rem 0 .5rem; color: var(--cor); }
  .pronta .suave { color: var(--suave); }
  .pronta ul { list-style: none; margin: 0; padding: 0; }
  .pronta li { padding: .8rem 0; border-bottom: 1px solid var(--linha); overflow-wrap: anywhere; }
  .pronta li strong, .pronta li .suave { display: block; }
  .pronta li .suave { font-size: .95rem; }
  .pronta li a { text-decoration: underline; }
</style>
@endsection

@section('miolo')
<article class="pronta">
  <h1>{{ $titulo }}</h1>
  <p class="suave">Atualizado em {{ $atividades->updated_at->format('d/m/Y') }}</p>
  @if ($vazia)
    <p>{{ $mensagem }}</p>
  @else
    @yield('lista')
  @endif
</article>
@endsection
