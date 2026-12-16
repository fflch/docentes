@extends('layout')

@section('title', 'Configurar meu site')

@section('content')
<h1 class="h3 mb-3">Configurar meu site</h1>

<div class="card mb-4">
  <h2 class="card-header h5 mb-0">Ter uma página</h2>
  <div class="card-body">
    @include('configuracoes.ter-pagina')
  </div>
</div>

@include('configuracoes.foto')

{{-- com a página desativada, o resto não tem efeito; volta como estava ao ativar --}}
@unless ($site->sem_pagina)

<div class="card mb-4">
  <h2 class="card-header h5 mb-0">Cores</h2>
  <div class="card-body">
    @include('configuracoes.cores')
  </div>
</div>

<div class="card mb-4">
  <h2 class="card-header h5 mb-0">Endereços</h2>
  <div class="card-body">
    @include('configuracoes.link')
  </div>
</div>

<div class="card mb-4">
  <h2 class="card-header h5 mb-0">Páginas e menu</h2>
  <div class="card-body">
    <p>
      <a class="btn btn-primary" href="{{ route('paginas.create') }}">Nova página</a>
    </p>
    @if (isset($prontas['lattes']))
      <p>Seu site abre com as informações do seu Lattes, a menos que você escolha outra página inicial.</p>
    @endif
    @include('configuracoes.menu')
  </div>
</div>
@endunless
@endsection
