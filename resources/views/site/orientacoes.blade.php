@php
  $concluidas = $atividades->orientacoes_concluidas ?? [];
  $andamento = App\Support\OrientacoesLattes::todas($atividades, $lattes);
  $doLattes = collect($andamento)->flatten(1)->contains('lattes', true);
@endphp
@extends('site.pronta', ['titulo' => $concluidas ? 'Orientações' : 'Orientações em andamento', 'vazia' => ! $andamento && ! $concluidas, 'mensagem' => 'Nenhuma orientação em andamento no momento.'])

@section('lista')
@if ($concluidas)
  <h2>Em andamento</h2>
  @unless ($andamento)
    <p>Nenhuma orientação em andamento no momento.</p>
  @endunless
@endif
@foreach ($andamento as $tipo => $orientacoes)
  <section>
    @if ($concluidas) <h3>{{ $tipo }}</h3> @else <h2>{{ $tipo }}</h2> @endif
    <ul>
      @foreach ($orientacoes as $o)
        <li>
          <strong>{{ $o['nome'] }}@if ($o['coorientacao']) (coorientação)@endif</strong>@if ($o['lattes'] ?? false)<span class="fonte" title="Informação do Currículo Lattes">Lattes</span>@endif
          @if ($o['detalhe']) <span class="suave">{{ $o['detalhe'] }}</span> @endif
        </li>
      @endforeach
    </ul>
  </section>
@endforeach
@if ($doLattes)
  <p class="suave nota-fonte">As marcadas com <span class="fonte">Lattes</span> vêm do Currículo Lattes: são de programas e unidades
    fora da FFLCH, que os sistemas da Faculdade não alcançam.</p>
@endif

@if ($concluidas)
  <section>
    <h2>Concluídas</h2>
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
  </section>
@endif
@endsection
