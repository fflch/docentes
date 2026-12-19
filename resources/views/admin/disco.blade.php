@extends('layout')

@section('title', 'Uso de disco')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
@php use App\Support\Disco; $maior = max(1, (int) $sites->max('usado')); @endphp
<div class="admin">
  <h1>Uso de disco</h1>
  <p class="explica">Imagens (inclusive as fotos) e arquivos enviados por todos os docentes, em todos os idiomas dos sites. A barra compara cada site com o que mais usa.</p>

  <div class="resumo">
    <div><strong>{{ Disco::formatar($total) }}</strong><span>no total</span></div>
    <div><strong>{{ number_format($arquivos, 0, ',', '.') }}</strong><span>imagens e arquivos</span></div>
    <div><strong>{{ $sites->count() }}</strong><span>sites com arquivos</span></div>
  </div>

  @if ($sites->isEmpty())
    <p class="alert alert-info">Nenhum arquivo enviado ainda.</p>
  @else
    <div class="ferramentas">
      <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome ou número USP" aria-label="Buscar">
    </div>
    <table class="table admin-lista">
      <thead><tr><th>Site</th><th>Número USP</th><th>Imagens</th><th>Arquivos</th><th>Total</th><th>Comparado ao maior</th><th></th></tr></thead>
      <tbody>
        @foreach ($sites as $site)
          @php $parte = round($site->usado / $maior * 100); @endphp
          <tr>
            <td>
              <div class="pessoa">
                @include('partials.bolinha', ['nome' => $site->nome, 'foto' => $site->foto])
                <div><strong>{{ $site->nome }}</strong>
                  @if ($site->desativado_em) <small class="d-block text-danger">Desativado pelo admin</small>
                  @elseif ($site->endereco) <small class="d-block text-muted">/{{ $site->endereco->slug }}</small> @endif</div>
              </div>
            </td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td class="numero" data-nome="Imagens">{{ $site->imagens_count }} · {{ Disco::formatar((int) $site->imagens_sum_tamanho) }}</td>
            <td class="numero" data-nome="Arquivos">{{ $site->arquivos_count }} · {{ Disco::formatar((int) $site->arquivos_sum_tamanho) }}</td>
            <td class="numero font-weight-bold" data-nome="Total">{{ Disco::formatar($site->usado) }}</td>
            <td data-nome="Comparado ao maior">
              <div class="barra" role="img" aria-label="{{ $parte }}% do site que mais usa"><span style="width: {{ $parte }}%"></span></div>
            </td>
            <td><a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.sites.apagar', $site) }}" aria-label="Apagar o site de {{ $site->nome }}">Apagar</a></td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection

@section('javascripts_bottom')
@parent
@include('admin.busca')
@endsection
