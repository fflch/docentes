{{--
  Blocos de uma página automática: desmarcar tira o bloco; arrastar pela alça (ou usar as setas) muda a ordem.
  Recebe $site e $tipo; os campos vão num formulário para configuracoes.secoes. Usado na aba "Páginas automáticas" e no passo a passo.
--}}
@php
  $todas = App\Support\PaginasProntas::secoesDe($tipo);
  $visiveis = $site->secoes($tipo);
  // as escondidas ficam no lugar em que estavam na ordem escolhida
  $ordem = App\Support\PaginasProntas::secoes($tipo, [$tipo => ['ordem' => ($site->secoes_prontas ?? [])[$tipo]['ordem'] ?? []]]);
@endphp
<ul class="lista-secoes" data-padrao="{{ implode(',', array_keys($todas)) }}" aria-label="Blocos de {{ App\Support\PaginasProntas::TODAS[$tipo]['titulo'] }}">
  @foreach ($ordem as $chave)
    @php $id = 'secao-'.$tipo.'-'.$chave; $mostra = in_array($chave, $visiveis, true); @endphp
    <li data-chave="{{ $chave }}" @class(['oculta' => ! $mostra])>
      <span class="arrastar" aria-hidden="true"><i class="fas fa-grip-vertical"></i></span>
      <input type="hidden" name="secoes[{{ $tipo }}][ordem][]" value="{{ $chave }}">
      <label for="{{ $id }}"><input type="checkbox" id="{{ $id }}" name="secoes[{{ $tipo }}][mostrar][]" value="{{ $chave }}" @checked($mostra)> {{ $todas[$chave] }}</label>
      <button type="button" class="btn btn-sm btn-outline-secondary subir" aria-label="Subir {{ $todas[$chave] }}"><i class="fas fa-arrow-up"></i></button>
      <button type="button" class="btn btn-sm btn-outline-secondary descer" aria-label="Descer {{ $todas[$chave] }}"><i class="fas fa-arrow-down"></i></button>
    </li>
  @endforeach
</ul>
<button type="button" class="btn btn-sm btn-link px-0 restaurar">Voltar ao padrão: tudo, na ordem original</button>

@once
<style>
  .lista-secoes { list-style: none; margin: 0 0 .75rem; padding: 0; }
  .lista-secoes li { display: flex; align-items: center; gap: .5rem; padding: .35rem .5rem; margin-bottom: .35rem; border: 1px solid #dee2e6; border-radius: .5rem; background: #fff; }
  .lista-secoes li.oculta label { color: var(--fflch-muted, #5f6368); text-decoration: line-through; }
  .lista-secoes .arrastar { cursor: grab; padding: .25rem .4rem; color: var(--fflch-muted, #5f6368); touch-action: none; }
  .lista-secoes label { flex: 1; min-width: 0; margin: 0; display: flex; align-items: center; gap: .5rem; cursor: pointer; overflow-wrap: anywhere; }
  .lista-secoes .btn { padding: .1rem .45rem; }
  .lista-secoes li:first-child .subir, .lista-secoes li:last-child .descer { visibility: hidden; }
  .lista-secoes .lugar { height: 2.6rem; border: 2px dashed var(--fflch-blue, #062b6f); background: transparent; }
  .lista-secoes .ui-sortable-helper { box-shadow: 0 .5rem 1rem rgba(0,0,0,.15); cursor: grabbing; }
</style>
@section('javascripts_bottom')
@parent
<script>
  (function () {
    $('.lista-secoes').sortable({ handle: '.arrastar', axis: 'y', placeholder: 'lugar', tolerance: 'pointer' });
    $(document).on('change', '.lista-secoes input[type=checkbox]', function () { $(this).closest('li').toggleClass('oculta', !this.checked); });
    $(document).on('click', '.lista-secoes .subir, .lista-secoes .descer', function () {
      const li = $(this).closest('li');
      if ($(this).hasClass('subir')) li.prev().before(li); else li.next().after(li);
      this.focus();
    });
    $(document).on('click', '.restaurar', function () {
      const lista = $(this).prevAll('.lista-secoes').first();
      String(lista.data('padrao')).split(',').forEach(c => lista.append(lista.children('[data-chave="' + c + '"]')));
      lista.find('input[type=checkbox]').prop('checked', true).trigger('change');
    });
  })();
</script>
@endsection
@endonce
