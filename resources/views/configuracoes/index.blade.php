@extends('layout')

@section('title', 'Configurar meu site')

@section('content')
<h1 class="h3 mb-3">Configurar meu site</h1>

@include('configuracoes.foto')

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
    @if ($temLattes)
      <p>Seu site abre com as informações do seu Lattes, a menos que você escolha outra página inicial. Para mostrar o Lattes também no menu, marque "No menu" na linha Currículo Lattes.</p>
    @endif
    @include('configuracoes.menu')
  </div>
</div>
@endsection
