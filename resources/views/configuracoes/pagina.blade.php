@extends('layout')

@section('title', $pagina->exists ? 'Editar página' : 'Nova página')

@section('content')
<h1 class="h3">{{ $pagina->exists ? 'Editar página' : 'Nova página' }}</h1>
<form method="post" action="{{ $pagina->exists ? route('paginas.update', $pagina) : route('paginas.store') }}">
  @csrf
  @if ($pagina->exists) @method('put') @endif
  @if (request('passo') === 'paginas') <input type="hidden" name="passo" value="paginas"> @endif
  <div class="form-group">
    <label for="titulo">Título</label>
    <input type="text" class="form-control" id="titulo" name="titulo" value="{{ old('titulo', $pagina->titulo) }}" maxlength="150" required>
  </div>
  <div class="form-group">
    <label for="slug">Endereço da página</label>
    <input type="text" class="form-control" id="slug" name="slug" value="{{ old('slug', $pagina->slug) }}" maxlength="100">
    <small class="text-muted">Deixe em branco para usar o título. Exemplo: "Minha página" vira /minha-pagina.</small>
  </div>
  @include('configuracoes.editor', ['conteudo' => $pagina->conteudo])
  <div class="form-group form-check">
    <input type="checkbox" class="form-check-input" id="no_menu" name="no_menu" value="1"
      @checked(session()->hasOldInput() ? old('no_menu') : $pagina->no_menu)>
    <label class="form-check-label" for="no_menu">Mostrar no menu</label>
  </div>
  <div class="form-group">
    <label for="lateral">Bloco lateral</label>
    <select class="form-control" id="lateral" name="lateral" style="max-width: 20rem">
      <option value="">Não mostrar em bloco lateral</option>
      @foreach (App\Models\Pagina::LATERAIS as $lado => $nome)
        <option value="{{ $lado }}" @selected(old('lateral', $pagina->lateral) === $lado)>{{ $nome }}</option>
      @endforeach
    </select>
    <small class="text-muted">O conteúdo aparece ao lado do texto em todo o seu site. Bom para textos curtos, como contato e horários.</small>
  </div>
  <button class="btn btn-primary">Salvar</button>
  <a class="btn btn-link" href="{{ request('passo') === 'paginas' ? route('assistente', 'paginas') : route('configuracoes') }}">Cancelar</a>
</form>
@endsection
