@extends('layout')

{{-- Páginas do site do docente: o texto principal (@section('miolo')) e as páginas postas nos blocos laterais --}}
@section('styles')
@parent
@include('site.estilos')
<style>
  /* o endereço do site, na faixa do login (login_bar do tema) */
  .endereco-site { display: flex; align-items: center; gap: .2rem; min-width: 0; font-size: .8rem; color: var(--fflch-muted, #5d6a85); }
  .endereco-site a { color: inherit; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
  .endereco-site a:hover, .endereco-site a:focus { color: var(--fflch-blue, #062b6f); }
  .endereco-site button { padding: .2rem .4rem; border: 0; border-radius: .4rem; background: none; color: #9aa5bb; line-height: 1; }
  .endereco-site button:hover, .endereco-site button:focus { color: var(--fflch-blue, #062b6f); }
  #skin_login_bar .endereco-site svg { color: inherit; } /* o tema pinta de azul os ícones da faixa */
  @media (max-width: 575px) {
    #skin_login_bar .fflch-login-bar { flex-wrap: wrap; gap: .25rem .75rem; }
    #skin_login_bar .fflch-login-bar-start { flex: 1 0 100%; } /* não cabem lado a lado */
  }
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

@section('javascripts_bottom')
@parent
<script>
  document.getElementById('copiar-endereco').addEventListener('click', async function () {
    const aviso = document.getElementById('endereco-copiado');
    try {
      await navigator.clipboard.writeText(this.dataset.link);
      aviso.textContent = 'Copiado';
      setTimeout(() => aviso.textContent = '', 2000);
    } catch {
      prompt('Copie o endereço:', this.dataset.link); // sem https o navegador não deixa copiar direto
    }
  });
</script>
@endsection
