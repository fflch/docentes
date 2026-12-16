{{-- Ter ou não uma página. No passo a passo recebe $passo: para onde ir depois de salvar. --}}
<form method="post" action="{{ route('configuracoes.ter-pagina') }}">
  @csrf @method('put')
  @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
  <fieldset class="escolhas" aria-label="Ter uma página">
    <div><label><input type="radio" name="ter_pagina" value="1" @checked(! $site->sem_pagina)>
      <span>Sim, quero ter uma página <small class="d-block text-muted">Ela já vem com o seu Lattes e as outras páginas prontas, e você muda o que quiser.</small></span></label></div>
    <div><label><input type="radio" name="ter_pagina" value="0" @checked($site->sem_pagina)>
      <span>Não quero ter uma página <small class="d-block text-muted">Seu nome continua na lista de docentes, sem link. Nada é apagado, e você pode ativar a página de novo quando quiser.</small></span></label></div>
  </fieldset>
  <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar' }}</button>
</form>
