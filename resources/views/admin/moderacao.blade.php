@extends('layout')

@section('title', 'Sites desativados')

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
<div class="admin">
  <h1>Sites desativados</h1>
  <p class="explica">Um site que descumpre as regras do portal pode ser desativado: sai do ar em todos os idiomas, com as imagens e os arquivos.
    Nada é apagado, e o docente ainda entra e pode corrigir o conteúdo. Ele recebe um e-mail com o motivo a cada mudança.
    Para desativar ou apagar um site, use os botões em <a href="{{ route('admin.paginas') }}">Páginas criadas</a>.</p>

  @if ($sites->isEmpty())
    <p class="alert alert-info">Nenhum site desativado.</p>
  @else
    <table class="table">
      <thead><tr><th>Site</th><th>Número USP</th><th>Desativado em</th><th>Motivo</th><th></th></tr></thead>
      <tbody>
        @foreach ($sites as $site)
          <tr>
            <td>
              <div class="pessoa">
                @include('partials.bolinha', ['nome' => $site->nome, 'foto' => $site->foto])
                <div><strong>{{ $site->nome }}</strong>@if ($site->endereco) <small class="d-block text-muted">/{{ $site->endereco->slug }}</small>@endif</div>
              </div>
            </td>
            <td class="numero" data-nome="Número USP">{{ $site->codpes }}</td>
            <td class="numero" data-nome="Desativado em">{{ $site->desativado_em->format('d/m/Y H:i') }}</td>
            <td data-nome="Motivo">{!! nl2br(e($site->desativado_motivo)) !!}</td>
            <td>
              <div class="d-flex flex-wrap" style="gap: .35rem">
                <form method="post" action="{{ route('admin.sites.reativar', $site) }}" onsubmit="return confirm('Reativar o site de {{ e(addslashes($site->nome)) }}? O docente será avisado por e-mail.')">
                  @csrf <button class="btn btn-sm btn-outline-success text-nowrap">Reativar</button>
                </form>
                <a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.sites.apagar', $site) }}">Apagar</a>
              </div>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
  @endif
</div>
@endsection
