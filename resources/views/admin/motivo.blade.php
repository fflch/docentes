@extends('layout')

@section('title', 'Desativar o site de '.$site->nome)

@section('styles')
@parent
@include('admin.estilos')
@endsection

@section('content')
<div class="admin" style="max-width: 46rem">
  <h1>Desativar o site de {{ $site->nome }}</h1>
  <p class="explica">O site sai do ar em todos os idiomas, e as imagens e os arquivos deixam de abrir. Nada é apagado: o docente ainda entra
    e pode corrigir o conteúdo, e você pode reativar o site quando quiser.</p>
  <form method="post" action="{{ route('admin.sites.desativar', $site) }}">
    @csrf
    <div class="form-group">
      <label for="motivo"><strong>Motivo</strong></label>
      <textarea class="form-control @error('motivo') is-invalid @enderror" id="motivo" name="motivo" rows="5" required minlength="10" maxlength="2000"
        placeholder="Ex.: publicação de conteúdo sem relação com a universidade ou com a atividade acadêmica.">{{ old('motivo') }}</textarea>
      @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
      <small class="form-text text-muted">
        @if ($email)
          Vai no e-mail enviado ao docente, em {{ $email }}.
        @else
          Este docente não tem e-mail cadastrado: ele não será avisado.
        @endif
      </small>
    </div>
    <button class="btn btn-danger">Desativar o site</button>
    <a class="btn btn-link" href="{{ url()->previous() }}">Cancelar</a>
  </form>
</div>
@endsection
