@extends('laravel-usp-theme::master')

@section('styles')
@include('partials.paleta')
@endsection

@section('flash')
@can('configurar-site')
  {{-- em todas as telas: o passo a passo pode ser refeito a qualquer momento --}}
  <div class="d-flex flex-wrap justify-content-end mb-3" style="gap: .5rem">
    {{-- sem e-mail @usp.br e sem link alternativo, o site ainda não tem endereço --}}
    @if ($meuEndereco = auth()->user()->site()->endereco)
      <a class="btn btn-outline-success font-weight-bold" href="{{ route('site', $meuEndereco->slug) }}"><i class="fas fa-user"></i> Acessar minha página</a>
    @endif
    <a class="btn btn-success font-weight-bold" href="{{ route('assistente') }}"><i class="fas fa-cog"></i> Configurar minha página</a>
  </div>
@endcan
@parent
@endsection
