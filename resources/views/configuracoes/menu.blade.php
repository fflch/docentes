{{-- Ordem das páginas, itens do menu e página inicial. No passo a passo recebe $passo: para onde ir depois de salvar. --}}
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
</style>
@php
  $linhas = $paginas->map(fn ($p) => ['ordem' => $p->ordem, 'pagina' => $p]);
  if ($temLattes) {
      $linhas->push(['ordem' => $site->lattes_ordem, 'pagina' => null]);
  }
@endphp
@if ($paginas->isNotEmpty() || $temLattes)
  <p class="text-muted">Use as setas, ou arraste as linhas no computador, para mudar a ordem. Uma página pode estar no menu, em um bloco ao lado do texto, nos dois ou em nenhum. No fim, salve.</p>
  <form method="post" action="{{ route('configuracoes.menu') }}">
    @csrf @method('put')
    @isset ($passo) <input type="hidden" name="passo" value="{{ $passo }}"> @endisset
    <table class="table paginas">
      <thead><tr><th>Ordem</th><th>Página</th><th>No menu</th><th>Bloco lateral</th><th>Página inicial</th><th></th></tr></thead>
      <tbody id="paginas">
        @foreach ($linhas->sortBy('ordem')->pluck('pagina') as $pagina)
          <tr>
            <td class="text-nowrap" style="cursor: move">
              <input type="hidden" name="ordem[]" value="{{ $pagina->id ?? 0 }}">
              <button type="button" class="btn btn-sm btn-light sobe" aria-label="Subir {{ $pagina->titulo ?? 'Lattes' }}">&uarr;</button>
              <button type="button" class="btn btn-sm btn-light desce" aria-label="Descer {{ $pagina->titulo ?? 'Lattes' }}">&darr;</button>
            </td>
            @if ($pagina)
            <td>{{ $pagina->titulo }} <small class="text-muted">/{{ $pagina->slug }}</small></td>
            <td><label><input type="checkbox" name="no_menu[]" value="{{ $pagina->id }}" aria-label="Mostrar {{ $pagina->titulo }} no menu" @checked($pagina->no_menu)> <span aria-hidden="true">No menu</span></label></td>
            <td><label><select class="form-control form-control-sm w-auto" name="lateral[{{ $pagina->id }}]" aria-label="Bloco lateral de {{ $pagina->titulo }}">
              <option value="">Nenhum</option>
              @foreach (App\Models\Pagina::LATERAIS as $lado => $nome)
                <option value="{{ $lado }}" @selected($pagina->lateral === $lado)>{{ $nome }}</option>
              @endforeach
            </select> <span aria-hidden="true">Bloco lateral</span></label></td>
            <td><label><input type="radio" name="pagina_inicial" value="{{ $pagina->id }}" aria-label="Usar {{ $pagina->titulo }} como página inicial" @checked($pagina->id === $site->pagina_inicial_id)> <span aria-hidden="true">Página inicial</span></label></td>
            <td class="text-right text-nowrap">
              @empty ($passo)
              <a class="btn btn-sm btn-outline-primary" href="{{ route('paginas.edit', $pagina) }}">Editar</a>
              <a class="btn btn-sm btn-outline-secondary" href="{{ route('versoes.index', $pagina) }}">Versões</a>
              <button class="btn btn-sm btn-outline-danger" form="apagar-{{ $pagina->id }}">Apagar</button>
              @endempty
            </td>
            @else
              <td>Currículo Lattes <small class="text-muted">/lattes</small></td>
              <td><label><input type="checkbox" name="no_menu[]" value="0" aria-label="Mostrar Lattes no menu" @checked($site->mostrar_lattes)> <span aria-hidden="true">No menu</span></label></td>
              <td></td>
              <td><label><input type="radio" name="pagina_inicial" value="" aria-label="Usar o Lattes como página inicial" @checked($site->pagina_inicial_id === null)> <span aria-hidden="true">Página inicial</span></label></td>
              <td></td>
            @endif
          </tr>
        @endforeach
      </tbody>
    </table>
    @unless ($temLattes)
    <p>
      <label><input type="radio" name="pagina_inicial" value="" @checked($site->pagina_inicial_id === null)>
        Sem página inicial: abrir o site só com meu nome e departamento</label>
    </p>
    @endunless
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
</script>
@endsection
