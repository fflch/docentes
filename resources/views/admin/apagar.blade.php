@extends('layout')

@section('title', 'Apagar o site de '.$site->nome)

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
@php
  $docente = $site->docente;
  $porIdioma = $site->todasAsPaginas->groupBy('idioma');
@endphp
<div class="admin" style="max-width: 46rem">
  <h1>Apagar o site de {{ $site->nome }}</h1>

  <div class="card mb-3">
    <div class="card-body">
      <p class="mb-1"><strong>{{ $site->nome }}</strong> · número USP {{ $site->codpes }}@if ($docente?->email) · {{ $docente->email }}@endif</p>
      <p class="mb-0 text-muted">{{ $docente ? implode(' · ', array_filter([$docente->funcao, $docente->departamento?->nome])) : 'Sem cadastro de docente (admin).' }}</p>
      @if ($site->desativado_em)
        <p class="mb-0 mt-1 text-danger font-weight-bold">Desativado pelo admin desde {{ $site->desativado_em->format('d/m/Y') }}.</p>
      @endif
    </div>
  </div>

  <p>Será apagado <strong>de vez</strong>, sem como recuperar:</p>
  <ul>
    @forelse ($porIdioma as $codigo => $paginas)
      <li>{{ $paginas->count() }} {{ $paginas->count() === 1 ? 'página' : 'páginas' }} em {{ $codigo === 'pt' ? 'português' : App\Support\Idiomas::TODOS[$codigo]['pt'] ?? $codigo }}
        ({{ $paginas->pluck('titulo')->join(', ', ' e ') }}), com o histórico de versões e o menu;</li>
    @empty
      <li>nenhuma página criada;</li>
    @endforelse
    <li>{{ $site->imagens_count }} {{ $site->imagens_count === 1 ? 'imagem' : 'imagens' }} (foto incluída) e {{ $site->arquivos_count }} {{ $site->arquivos_count === 1 ? 'arquivo' : 'arquivos' }}, {{ App\Support\Disco::formatar($usado) }} no total;</li>
    <li>@if ($site->enderecos->isNotEmpty()) o endereço {{ $site->enderecos->map(fn ($e) => '/'.$e->slug)->join(', ') }} e as configurações do site; @else as configurações do site; @endif</li>
  </ul>
  <p class="text-muted">O cadastro do docente e o Lattes continuam. Se o docente entrar de novo, começa um site novo, só com as páginas automáticas.
    Para só tirar o site do ar, guardando o conteúdo, use <a href="{{ route('admin.sites.desativar', $site) }}">Desativar o site</a>.</p>

  <form method="post" action="{{ route('admin.sites.destroy', $site) }}">
    @csrf
    @method('DELETE')
    <div class="form-group">
      <label for="confirmacao">Para confirmar, digite o número USP: <strong>{{ $site->codpes }}</strong></label>
      <input class="form-control @error('confirmacao') is-invalid @enderror" id="confirmacao" name="confirmacao" inputmode="numeric" autocomplete="off" required style="max-width: 14rem">
      @error('confirmacao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <button class="btn btn-danger"><i class="fas fa-trash-alt"></i> Apagar tudo</button>
    <a class="btn btn-link" href="{{ route('admin.paginas') }}">Cancelar</a>
  </form>
</div>
@endsection
