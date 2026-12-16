{{-- Itens e subitens do menu, ordem das páginas, blocos laterais e página inicial. No passo a passo recebe $passo: para onde ir depois de salvar. --}}
<style>
  /* no celular cada linha da tabela vira um bloco, com o nome da coluna ao lado do campo */
  @media (max-width: 767px) {
    .paginas thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .paginas, .paginas tbody, .paginas tr, .paginas td { display: block; }
    .paginas tr { border: 1px solid #dee2e6; border-radius: .5rem; padding: .75rem; margin-bottom: .75rem; }
    .paginas td { border: 0; padding: .3rem 0; text-align: left !important; white-space: normal !important; overflow-wrap: anywhere; }
    .paginas td:empty { display: none; }
    .paginas label { display: flex; align-items: center; gap: .6rem; min-height: 2.5rem; margin: 0; }
    .paginas input[type=checkbox], .paginas input[type=radio] { width: 1.25rem; height: 1.25rem; }
    .paginas .btn { padding: .5rem .85rem; }
  }
  @media (min-width: 768px) {
    .paginas label { margin: 0; }
    .paginas label span { display: none; }
  }
  .itens-menu { list-style: none; margin: 0 0 1rem; padding: 0; }
  .itens-menu li { display: flex; flex-wrap: wrap; align-items: center; gap: .5rem; padding: .5rem; margin-bottom: .4rem; border: 1px solid #dee2e6; border-radius: .5rem; }
  .itens-menu .subitem { margin-left: 2.5rem; }
  .itens-menu .nome { flex: 1 1 12rem; width: auto; min-width: 0; }
  .itens-menu .origem { flex: 0 1 14rem; overflow-wrap: anywhere; }
  .itens-menu .subitem .entra, .itens-menu li:not(.subitem) .sai, .itens-menu li:first-child .entra, .itens-menu li[data-alvo=grupo] .entra { visibility: hidden; }
  .acrescentar { display: flex; flex-wrap: wrap; gap: .5rem; margin-bottom: 2rem; }
  @media (max-width: 767px) { .itens-menu .subitem { margin-left: 1.25rem; } .itens-menu .btn { padding: .5rem .85rem; } }
</style>
@php
  // depois de um erro de validação, volta o que a pessoa tinha montado
  $titulos = collect($prontas)->map(fn ($p) => $p['titulo'])
      ->union($paginas->mapWithKeys(fn ($p) => ['pagina:'.$p->id => $p->titulo]));
  $linhas = old('com_menu')
      ? collect(old('itens', []))->map(fn ($i) => ['alvo' => $i['alvo'] ?? '', 'titulo' => $i['titulo'] ?? '', 'subitem' => (bool) ($i['subitem'] ?? false),
          'padrao' => $titulos[$i['alvo'] ?? ''] ?? App\Support\PaginasProntas::TODAS[$i['alvo'] ?? '']['titulo'] ?? ''])->values()
      : $menuItens->where('pai_id', null)->flatMap(fn ($i) => [$i, ...$menuItens->where('pai_id', $i->id)])
          ->map(fn ($i) => ['alvo' => $i->alvo(), 'titulo' => $i->titulo, 'subitem' => $i->pai_id !== null, 'padrao' => $i->tituloPadrao()])->values();
  $noMenu = $linhas->pluck('alvo')->all();
@endphp
@if ($paginas->isNotEmpty() || $prontas || $menuItens->isNotEmpty())
  @if ($errors->has('itens*')) <p class="alert alert-danger">{{ $errors->first('itens*') }}</p> @endif
  <form method="post" action="{{ route('configuracoes.menu') }}">
    @csrf @method('put')
    @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
    <input type="hidden" name="com_menu" value="1">

    <h3 class="h6">Itens do menu</h3>
    <p class="text-muted">Use &uarr; e &darr; para mudar a ordem e &rarr; para pôr um item dentro do item de cima. Para usar outro nome no menu, escreva no campo; em branco, vale o título da página.
      Quando uma página tem subitens, ela aparece como a primeira da lista que se abre.</p>
    <ul class="itens-menu" id="itens-menu">
      @foreach ($linhas as $linha)
        @include('configuracoes.menu-item', ['n' => $loop->index] + $linha)
      @endforeach
    </ul>
    <p class="mb-2">Acrescentar ao menu:</p>
    <div class="acrescentar" id="acrescentar">
      @foreach ($titulos as $alvo => $titulo)
        <button type="button" class="btn btn-sm btn-outline-primary" data-alvo="{{ $alvo }}" data-titulo="{{ $titulo }}" @style(['display: none' => in_array($alvo, $noMenu, true)])>+ {{ $titulo }}</button>
      @endforeach
      <button type="button" class="btn btn-sm btn-outline-secondary" data-alvo="grupo" data-titulo="">+ Título para agrupar subitens</button>
    </div>
    <template id="modelo-item">@include('configuracoes.menu-item', ['n' => '__N__', 'alvo' => '', 'titulo' => '', 'subitem' => false, 'padrao' => ''])</template>

    <div class="form-group">
      <label class="h6" for="pagina_inicial">Página inicial</label>
      <select class="form-control" id="pagina_inicial" name="pagina_inicial" style="max-width: 30rem" aria-describedby="ajuda-inicial">
        @unless (isset($prontas['lattes']))
          <option value="">Nenhuma: só meu nome e departamento</option>
        @endunless
        @foreach ($titulos as $alvo => $titulo)
          <option value="{{ $alvo }}" @selected(old('pagina_inicial', $site->inicial($prontas)) === $alvo)>{{ $titulo }}</option>
        @endforeach
      </select>
      <small class="text-muted" id="ajuda-inicial">É a que abre no endereço do seu site. Pode ser qualquer página, mesmo fora do menu.</small>
    </div>

    @if ($paginas->isNotEmpty())
    <h3 class="h6">Suas páginas</h3>
    <p class="text-muted">Uma página pode estar no menu, em um bloco ao lado do texto, nos dois ou em nenhum. A ordem daqui vale para os blocos laterais.</p>
    <table class="table paginas">
      <thead><tr><th>Ordem</th><th>Página</th><th>Bloco lateral</th><th></th></tr></thead>
      <tbody id="paginas">
        @foreach ($paginas as $pagina)
          <tr>
            <td class="text-nowrap" style="cursor: move">
              <input type="hidden" name="ordem[]" value="{{ $pagina->id }}">
              <button type="button" class="btn btn-sm btn-light sobe" aria-label="Subir {{ $pagina->titulo }}">&uarr;</button>
              <button type="button" class="btn btn-sm btn-light desce" aria-label="Descer {{ $pagina->titulo }}">&darr;</button>
            </td>
            <td>{{ $pagina->titulo }} <small class="text-muted">/{{ $pagina->slug }}</small></td>
            <td><label><select class="form-control form-control-sm w-auto" name="lateral[{{ $pagina->id }}]" aria-label="Bloco lateral de {{ $pagina->titulo }}">
              <option value="">Nenhum</option>
              @foreach (App\Models\Pagina::LATERAIS as $lado => $nome)
                <option value="{{ $lado }}" @selected($pagina->lateral === $lado)>{{ $nome }}</option>
              @endforeach
            </select> <span aria-hidden="true">Bloco lateral</span></label></td>
            <td class="text-right text-nowrap">
              @empty ($passo)
              <a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', $pagina) }}">Editar</a>
              <a class="btn btn-sm btn-outline-secondary" href="{{ route('versoes.index', $pagina) }}">Versões</a>
              <button class="btn btn-sm btn-outline-danger" form="apagar-{{ $pagina->id }}">Apagar</button>
              @endempty
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    @endif
    <button class="btn btn-primary">{{ isset($passo) ? 'Salvar e continuar' : 'Salvar' }}</button>
  </form>
  @foreach (isset($passo) ? [] : $paginas as $pagina)
    <form id="apagar-{{ $pagina->id }}" method="post" action="{{ route('paginas.destroy', $pagina) }}"
      onsubmit="return confirm('Apagar esta página e todas as versões dela? Não dá para desfazer.')">
      @csrf @method('delete')
    </form>
  @endforeach
@endif

@section('javascripts_bottom')
@parent
<script>
  $('#paginas').sortable({ axis: 'y', cancel: 'a,button,input,select' });
  $('#paginas').on('click', '.sobe', function () { const tr = $(this).closest('tr'); tr.prev().before(tr); this.focus(); });
  $('#paginas').on('click', '.desce', function () { const tr = $(this).closest('tr'); tr.next().after(tr); this.focus(); });

  (function () {
    const lista = $('#itens-menu');
    let n = lista.children().length;
    // um item e os subitens que vêm logo depois dele andam juntos
    const bloco = li => li.add(li.hasClass('subitem') ? [] : li.nextUntil(':not(.subitem)'));
    const nivel = (li, sub) => li.toggleClass('subitem', sub).find('.nivel').val(sub ? 1 : 0);

    lista.on('click', '.sobe', function () {
      const li = $(this).closest('li');
      if (li.hasClass('subitem')) {
        if (li.prev().index() > 0) li.prev().before(li); // o primeiro da lista nunca é subitem
      } else {
        li.prevAll(':not(.subitem)').first().before(bloco(li));
      }
      this.focus();
    });
    lista.on('click', '.desce', function () {
      const li = $(this).closest('li');
      if (li.hasClass('subitem')) {
        li.next().after(li);
      } else {
        const proximo = li.nextAll(':not(.subitem)').first();
        if (proximo.length) bloco(proximo).last().after(bloco(li));
      }
      this.focus();
    });
    // quem já tinha subitens, ao virar subitem, fica ao lado deles
    lista.on('click', '.entra', function () { nivel($(this).closest('li'), true); $(this).siblings('.sai').focus(); });
    lista.on('click', '.sai', function () { nivel($(this).closest('li'), false); $(this).siblings('.entra').focus(); });
    lista.on('click', '.tira', function () {
      const li = $(this).closest('li');
      nivel(bloco(li).not(li), false);
      $('#acrescentar button').filter((i, b) => b.dataset.alvo === li.attr('data-alvo')).show();
      li.remove();
    });
    $('#acrescentar').on('click', 'button', function () {
      const { alvo, titulo } = this.dataset;
      const li = $($('#modelo-item').html().replace(/__N__/g, n++).trim());
      li.attr('data-alvo', alvo).find('.alvo').val(alvo);
      li.find('.nome').attr('placeholder', alvo === 'grupo' ? 'Nome do título' : titulo).prop('required', alvo === 'grupo');
      li.find('.origem').text(alvo === 'grupo' ? 'Título sem página' : titulo);
      lista.append(li);
      if (alvo !== 'grupo') $(this).hide();
      li.find('.nome').focus();
    });
  })();
</script>
@endsection
