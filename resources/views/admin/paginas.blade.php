@extends('layout')

@section('title', 'Docentes com páginas criadas')

@section('styles')
@parent
<style>
  .criadas .iniciais { display: inline-grid; place-items: center; flex: 0 0 2.6rem; width: 2.6rem; height: 2.6rem; border-radius: 50%; object-fit: cover; background: var(--fflch-blue, #062b6f); color: #fff; font-size: .9rem; font-weight: 600; }
  .criadas .pessoa { display: flex; align-items: center; gap: .75rem; }
  .criadas td { vertical-align: middle; overflow-wrap: anywhere; }
  .criadas ul { list-style: none; margin: 0; padding: 0; }
  /* no celular cada linha da tabela vira um bloco */
  @media (max-width: 767px) {
    .criadas thead { position: absolute; width: 1px; height: 1px; overflow: hidden; clip-path: inset(50%); }
    .criadas, .criadas tbody, .criadas tr, .criadas td { display: block; }
    .criadas tr { border: 1px solid #dee2e6; border-radius: .5rem; padding: .75rem; margin-bottom: .75rem; }
    .criadas td { border: 0; padding: .3rem 0; }
    .criadas td[data-nome]::before { content: attr(data-nome) ": "; color: #6c757d; }
  }
</style>
@endsection

@section('content')
@php
  $logarComo = Route::has('SenhaunicaLoginAs');
@endphp
<h1 class="h3">Docentes com páginas criadas</h1>
@if ($docentes->isEmpty())
  <p class="alert alert-info">Nenhum docente criou páginas ainda.</p>
@else
  <p class="text-muted">{{ $docentes->count() }} {{ $docentes->count() === 1 ? 'docente criou' : 'docentes criaram' }} ao menos uma página. Quem mexeu por último vem primeiro.</p>
  @if ($logarComo)
    <form id="logar-como" method="post" action="{{ route('SenhaunicaLoginAs') }}">@csrf</form>
  @endif
  <table class="table criadas">
    <thead><tr><th>Docente</th><th>Departamento</th><th>Páginas</th><th>Última alteração</th><th></th></tr></thead>
    <tbody>
      @foreach ($docentes as $docente)
        @php
          $slug = $docente->site->enderecoPublico()?->slug;
        @endphp
        <tr>
          <td>
            <div class="pessoa">
              @include('partials.bolinha', ['nome' => $docente->nome, 'foto' => $docente->site->foto])
              <div>
                @if ($slug)
                  <a href="{{ route('site', $slug) }}">{{ $docente->nome }}</a><br><small class="text-muted">/{{ $slug }}</small>
                @else
                  {{ $docente->nome }}<br><small class="text-muted">{{ $docente->site->sem_pagina ? 'Página desativada' : 'Sem endereço' }}</small>
                @endif
              </div>
            </div>
          </td>
          <td data-nome="Departamento">{{ $docente->departamento?->nome ?? 'Não informado' }}</td>
          <td>
            <ul>
              @foreach ($docente->site->paginas as $pagina)
                <li>
                  @if ($slug)
                    <a href="{{ route('site', [$slug, $pagina->slug]) }}">{{ $pagina->titulo }}</a>
                  @else
                    {{ $pagina->titulo }}
                  @endif
                </li>
              @endforeach
            </ul>
          </td>
          <td data-nome="Última alteração">{{ $docente->alterado_em ? \Illuminate\Support\Carbon::parse($docente->alterado_em)->format('d/m/Y H:i') : '' }}</td>
          <td>
            @if ($logarComo)
              <button class="btn btn-sm btn-outline-primary text-nowrap" form="logar-como" name="codpes" value="{{ $docente->codpes }}" aria-label="Logar como {{ $docente->nome }}">Logar como</button>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
@endif
@endsection
