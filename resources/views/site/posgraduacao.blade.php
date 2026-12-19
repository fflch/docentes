@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES); os fechados vêm só com o título
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('posgraduacao', null);
  $fechadas ??= [];
  $credenciamentos = in_array('programas', $secoes, true) ? $atividades->programas['credenciamentos'] ?? [] : [];
  // linhas de pesquisa: o replicado só tem as dos programas, não as de cada docente; as da pessoa estão no Lattes
  $linhas = in_array('linhas', $secoes, true) ? $lattes?->perfil['linhas'] ?? [] : [];
@endphp
@extends('site.pronta', ['titulo' => 'Pós-graduação', 'vazia' => ! $credenciamentos && ! $linhas, 'mensagem' => 'Nenhum programa de pós-graduação no momento.'])

@section('lista')
@foreach ($secoes as $secao)
  @if ($secao === 'programas' && $credenciamentos)
    <x-bloco titulo="Programas em que orienta" :fechado="in_array('programas', $fechadas, true)" :total="count($credenciamentos)">
      <ul>
        @foreach ($credenciamentos as $p)
          <li>
            <strong>{{ $p['programa'] }}</strong>
            <span class="suave">
              {{ implode(' · ', array_filter([
                  $p['area'] !== $p['programa'] && ! str_contains($p['programa'], $p['area']) ? 'Área: '.$p['area'] : null,
                  $p['nivel'],
                  $p['desde'] ? 'orienta no programa desde '.$p['desde'] : null,
              ])) }}
            </span>
          </li>
        @endforeach
      </ul>
    </x-bloco>
  @elseif ($secao === 'linhas' && $linhas)
    <x-bloco titulo="Linhas de pesquisa" :fechado="in_array('linhas', $fechadas, true)" :total="count($linhas)">
      <ul>
        @foreach ($linhas as $l)
          <li>
            <strong>{{ Str::ucfirst($l['titulo']) }}</strong>
            @if ($l['descricao'] ?? null) <span class="suave">{{ $l['descricao'] }}</span> @endif
          </li>
        @endforeach
      </ul>
      <p class="suave mt-2">Do Currículo Lattes{{ $lattes->atualizado_em ? ', atualizado em '.$lattes->atualizado_em->format('d/m/Y') : '' }}.</p>
    </x-bloco>
  @endif
@endforeach
@endsection
