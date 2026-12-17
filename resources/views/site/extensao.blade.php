@php $concluidos = $atividades->extensao_concluida ?? []; @endphp
@extends('site.pronta', ['titulo' => 'Cursos de extensão', 'vazia' => ! $atividades->extensao && ! $concluidos, 'mensagem' => 'Nenhum curso de extensão em andamento no momento.'])

@section('lista')
@php $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y'); @endphp
@if ($concluidos)
  <h2>Em andamento</h2>
  @unless ($atividades->extensao)
    <p>Nenhum curso de extensão em andamento no momento.</p>
  @endunless
@endif
@if ($atividades->extensao)
  <ul>
    @foreach ($atividades->extensao as $c)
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

@if ($concluidos)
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
@endsection
