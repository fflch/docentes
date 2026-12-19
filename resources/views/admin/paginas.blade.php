@extends('layout')

{{-- Páginas criadas pelos docentes: as em português ($idiomas false) ou as em outros idiomas, agrupadas por idioma --}}
@php $titulo = $idiomas ? 'Páginas criadas em outros idiomas' : 'Docentes com páginas criadas'; @endphp

@section('title', $titulo)

@section('styles')
@parent
@include('admin.estilos')
<style>
  .admin .idioma { display: flex; align-items: center; gap: .4rem; margin-top: .35rem; font-size: .8rem; font-weight: 600; color: var(--suave); text-transform: uppercase; letter-spacing: .04em; }
  .admin .idioma:first-child { margin-top: 0; }
  .admin .bandeira { border-radius: 2px; box-shadow: 0 0 0 1px rgba(0,0,0,.12); }
  .admin .acoes { display: flex; flex-wrap: wrap; gap: .35rem; justify-content: flex-end; }
  .admin .desativado { display: inline-block; padding: .1rem .5rem; border-radius: 1rem; background: #fdecea; color: #b42318; font-size: .75rem; font-weight: 600; }
</style>
@endsection

@section('content')
@php $logarComo = Route::has('SenhaunicaLoginAs'); @endphp
<div class="admin">
  <h1>{{ $titulo }}</h1>
  <p class="mb-3">
    <a class="btn btn-sm {{ $idiomas ? 'btn-outline-primary' : 'btn-primary' }}" href="{{ route('admin.paginas') }}">Em português</a>
    <a class="btn btn-sm {{ $idiomas ? 'btn-primary' : 'btn-outline-primary' }}" href="{{ route('admin.idiomas') }}"><i class="fas fa-language"></i> Em outros idiomas</a>
  </p>
  @if ($docentes->isEmpty())
    <p class="alert alert-info">{{ $idiomas ? 'Nenhum docente criou páginas em outros idiomas ainda.' : 'Nenhum docente criou páginas ainda.' }}</p>
  @else
    <p class="explica">{{ $docentes->count() }} {{ $docentes->count() === 1 ? 'docente criou' : 'docentes criaram' }} ao menos uma página{{ $idiomas ? ' em outro idioma' : '' }}.
      Quem mexeu por último vem primeiro. Desativar ou apagar vale para o site inteiro, em todos os idiomas.</p>
    @if ($logarComo)
      <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
    @endif
    <div class="ferramentas">
      <input type="search" class="form-control" id="busca-admin" placeholder="Buscar por nome, departamento ou página" aria-label="Buscar">
    </div>
    <table class="table admin-lista">
      <thead><tr><th>Docente</th><th>Departamento</th><th>Páginas</th><th>Última alteração</th><th></th></tr></thead>
      <tbody>
        @foreach ($docentes as $docente)
          @php
            $site = $docente->site;
            $slug = $site->enderecoPublico()?->slug;
          @endphp
          <tr>
            <td>
              <div class="pessoa">
                @include('partials.bolinha', ['nome' => $docente->nome, 'foto' => $site->foto])
                <div>
                  @if ($slug)
                    <a href="{{ route('site', $slug) }}">{{ $docente->nome }}</a><br><small class="text-muted">/{{ $slug }}</small>
                  @else
                    {{ $docente->nome }}<br>
                    @if ($site->desativado_em)
                      <span class="desativado">Desativado pelo admin</span>
                    @else
                      <small class="text-muted">{{ $site->sem_pagina ? 'Página desativada pelo docente' : 'Sem endereço' }}</small>
                    @endif
                  @endif
                </div>
              </div>
            </td>
            <td data-nome="Departamento">{{ $docente->departamento?->nome ?? 'Não informado' }}</td>
            <td>
              <ul class="paginas">
                @foreach ($site->todasAsPaginas->groupBy('idioma') as $codigo => $paginas)
                  @if ($idiomas)
                    @php $ligado = in_array($codigo, $site->idiomasAtivos(), true); @endphp
                    <li class="idioma">@include('partials.bandeira', ['codigo' => $codigo]) {{ App\Support\Idiomas::TODOS[$codigo]['pt'] ?? $codigo }}
                      @unless ($ligado) <small class="text-lowercase">(desligado)</small> @endunless</li>
                  @endif
                  @foreach ($paginas as $pagina)
                    <li>
                      @if ($slug && ($codigo === 'pt' || $ligado))
                        <a href="{{ $codigo === 'pt' ? route('site', [$slug, $pagina->slug]) : route('site.idioma', [$slug, $codigo, $pagina->slug]) }}">{{ $pagina->titulo }}</a>
                      @else
                        {{ $pagina->titulo }}
                      @endif
                    </li>
                  @endforeach
                @endforeach
              </ul>
            </td>
            <td class="numero" data-nome="Última alteração">{{ $docente->alterado_em ? \Illuminate\Support\Carbon::parse($docente->alterado_em)->format('d/m/Y H:i') : '' }}</td>
            <td>
              <div class="acoes">
                @if ($logarComo)
                  <button class="btn btn-sm btn-outline-primary text-nowrap" form="logar-como" name="codpes" value="{{ $docente->codpes }}" aria-label="Logar como {{ $docente->nome }}">Logar como</button>
                @endif
                @if ($site->desativado_em)
                  <form method="post" action="{{ route('admin.sites.reativar', $site) }}" onsubmit="return confirm('Reativar o site de {{ e(addslashes($docente->nome)) }}? O docente será avisado por e-mail.')">
                    @csrf <button class="btn btn-sm btn-outline-success text-nowrap">Reativar</button>
                  </form>
                @else
                  <a class="btn btn-sm btn-outline-warning text-nowrap" href="{{ route('admin.sites.desativar', $site) }}" aria-label="Desativar o site de {{ $docente->nome }}">Desativar</a>
                @endif
                <a class="btn btn-sm btn-outline-danger text-nowrap" href="{{ route('admin.sites.apagar', $site) }}" aria-label="Apagar o site de {{ $docente->nome }}">Apagar</a>
              </div>
            </td>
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
