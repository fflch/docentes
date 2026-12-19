@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES); os fechados vêm só com o título
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('orientacoes', null);
  $fechadas ??= [];
  $concluidas = in_array('concluidas', $secoes, true) ? $atividades->orientacoes_concluidas ?? [] : [];
  $andamento = in_array('andamento', $secoes, true) ? App\Support\OrientacoesLattes::todas($atividades, $lattes) : [];
@endphp
@extends('site.pronta', ['titulo' => 'Orientações', 'vazia' => ! $andamento && ! $concluidas, 'mensagem' => 'Nenhuma orientação em andamento no momento.'])

@section('lista')
@foreach ($secoes as $secao)
  @if ($secao === 'andamento')
    @php $fechado = in_array('andamento', $fechadas, true); @endphp
    {{-- sozinho e aberto, cada tipo é um título da página; com as concluídas, ou fechado, ficam sob "Em andamento" --}}
    @if ($concluidas || ($fechado && $andamento))
      <x-bloco titulo="Em andamento" :fechado="$fechado" :total="$andamento ? array_sum(array_map('count', $andamento)) : null">
        @unless ($andamento)
          <p>Nenhuma orientação em andamento no momento.</p>
        @endunless
        @include('site.orientacoes-andamento', ['nivel' => 'h3'])
      </x-bloco>
    @else
      @include('site.orientacoes-andamento', ['nivel' => 'h2'])
    @endif
  @elseif ($secao === 'concluidas' && $concluidas)
    <x-bloco titulo="Concluídas" :fechado="in_array('concluidas', $fechadas, true)" :total="count($concluidas)">
      <p class="suave">{{ count($concluidas) }} {{ count($concluidas) === 1 ? 'orientação' : 'orientações' }}, da mais recente para a mais antiga</p>
      <div class="historico">
        <table>
          <thead><tr><th scope="col">Ano</th><th scope="col">Orientando(a)</th><th scope="col">Tipo</th><th scope="col">Trabalho</th></tr></thead>
          <tbody>
            @foreach ($concluidas as $o)
              <tr>
                <td class="numero">{{ $o['ano'] }}</td>
                <td>{{ $o['nome'] }}</td>
                <td class="tipo">{{ $o['tipo'] }}@if ($o['coorientacao']) <br>(coorientação)@endif</td>
                <td>{{ $o['detalhe'] }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </x-bloco>
  @endif
@endforeach
@endsection
