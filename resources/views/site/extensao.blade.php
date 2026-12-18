@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES)
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('extensao', null);
  $concluidos = in_array('concluidos', $secoes, true) ? $atividades->extensao_concluida ?? [] : [];
  $andamento = in_array('andamento', $secoes, true) ? $atividades->extensao ?? [] : [];
@endphp
@extends('site.pronta', ['titulo' => 'Cursos de extensão', 'vazia' => ! $andamento && ! $concluidos, 'mensagem' => 'Nenhum curso de extensão em andamento no momento.'])

@section('lista')
@php $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y'); @endphp
@foreach ($secoes as $secao)
  @if ($secao === 'andamento')
    @if ($concluidos)
      <h2>Em andamento</h2>
      @unless ($andamento)
        <p>Nenhum curso de extensão em andamento no momento.</p>
      @endunless
    @endif
    @if ($andamento)
      <ul>
        @foreach ($andamento as $c)
          <li>
            <strong>{{ $c['nome'] }}</strong>
            <span class="suave">
              {{ implode(' · ', array_filter([
                  $c['modalidade'],
                  $c['a_distancia'] ? 'A distância' : 'Presencial',
                  'de '.$data($c['inicio']).' a '.$data($c['fim']),
                  implode(' e ', $c['papeis']),
              ])) }}
            </span>
          </li>
        @endforeach
      </ul>
    @endif
  @elseif ($secao === 'concluidos' && $concluidos)
    <section>
      <h2>Concluídos</h2>
      <div class="historico">
        <table>
          <thead><tr><th scope="col">Ano</th><th scope="col">Curso</th><th scope="col">Modalidade</th><th scope="col">Participação</th></tr></thead>
          <tbody>
            @foreach ($concluidos as $c)
              <tr>
                <td class="numero" title="de {{ $data($c['inicio']) }} a {{ $data($c['fim']) }}">{{ substr($c['fim'], 0, 4) }}</td>
                <td>{{ $c['nome'] }}</td>
                <td class="tipo">{{ implode(', ', array_filter([$c['modalidade'], $c['a_distancia'] ? 'a distância' : 'presencial'])) }}</td>
                <td class="tipo">{{ implode(' e ', $c['papeis']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </section>
  @endif
@endforeach
@endsection
