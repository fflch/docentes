@extends('laravel-usp-theme::master')

@section('styles')
@include('partials.paleta')
@endsection

@section('flash')
@can('configurar-site')
  @php $meuSite = auth()->user()->site(); @endphp
  {{-- em todas as telas: o passo a passo pode ser refeito a qualquer momento (admin sem cadastro de docente não tem página) --}}
  <div class="d-flex flex-wrap justify-content-end mb-3" style="gap: .5rem">
    {{-- não aparece se a página está desativada (pela pessoa ou pelo admin) ou se o site ainda não tem endereço --}}
    @if ($meuEndereco = $meuSite->enderecoPublico())
      <a class="btn btn-outline-success font-weight-bold" href="{{ route('site', $meuEndereco->slug) }}"><i class="fas fa-user"></i> Acessar minha página</a>
    @endif
    {{-- quem desativou a página não tem o que traduzir --}}
    @unless ($meuSite->sem_pagina)
      <a class="btn btn-outline-success font-weight-bold" href="{{ route('configuracoes.idiomas') }}"><i class="fas fa-language"></i> Configurar em outros idiomas</a>
    @endunless
    <a class="btn btn-success font-weight-bold" href="{{ route('assistente') }}"><i class="fas fa-cog"></i> Configurar minha página</a>
  </div>
  @if ($meuSite->desativado_em)
    <div class="alert alert-danger">
      <strong>Seu site foi desativado pela administração</strong> em {{ $meuSite->desativado_em->format('d/m/Y') }}, em todos os idiomas: ninguém o vê.
      Nada foi apagado, e você pode corrigir o conteúdo; depois, fale com a administração para reativá-lo.
      @if ($meuSite->desativado_motivo) <br><strong>Motivo:</strong> {!! nl2br(e($meuSite->desativado_motivo)) !!} @endif
    </div>
  @endif
@endcan
@parent
@endsection
