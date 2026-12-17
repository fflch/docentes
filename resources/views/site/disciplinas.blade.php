@php $anteriores = $atividades->disciplinas_anteriores ?? []; @endphp
@extends('site.pronta', ['titulo' => 'Disciplinas', 'vazia' => ! $atividades->disciplinas && ! $anteriores, 'mensagem' => 'Nenhuma disciplina no momento.'])

@section('lista')
@php
  $semestre = substr($atividades->semestre, 4).'º semestre de '.substr($atividades->semestre, 0, 4);
  $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
  $link = fn ($nivel, $codigo, $turma = null) => $nivel === 'graduacao'
      ? 'https://uspdigital.usp.br/jupiterweb/obterDisciplina?sgldis='.urlencode($codigo)
      : 'https://uspdigital.usp.br/janus/componente/disciplinasOferecidasInicial.jsf?action=4&sgldis='.urlencode($codigo).($turma ? '&ofe='.urlencode($turma) : '');
@endphp
@if ($anteriores && ! $atividades->disciplinas)
  <p>Nenhuma disciplina no momento.</p>
@endif
@foreach (['graduacao' => 'Graduação, '.$semestre, 'pos' => 'Pós-graduação'] as $nivel => $nome)
  @if ($disciplinas = array_filter($atividades->disciplinas, fn ($d) => $d['nivel'] === $nivel))
    <section>
      <h2>{{ $nome }}</h2>
      <ul>
        @foreach ($disciplinas as $d)
          <li>
            <strong>
              <a target="_blank" rel="noopener" href="{{ $link($nivel, $d['codigo'], $d['turma']) }}">{{ $d['codigo'] }}</a>
              {{ $d['nome'] }}
            </strong>
            <span class="suave">
              {{ implode(' · ', array_filter([
                  $nivel === 'graduacao' ? 'Turma '.$d['turma'] : null,
                  implode(', ', $d['horarios']),
                  $d['inicio'] && $d['fim'] ? 'de '.$data($d['inicio']).' a '.$data($d['fim']) : null,
              ])) }}
            </span>
          </li>
        @endforeach
      </ul>
    </section>
  @endif
@endforeach

@if ($anteriores)
  <section>
    <h2>Em outros semestres</h2>
    <p class="suave">Graduação por semestre; pós-graduação pelo ano em que o oferecimento começou</p>
    <div class="historico">
      <table>
        <thead><tr><th scope="col">Disciplina</th><th scope="col">Nível</th><th scope="col">Vezes</th><th scope="col">Período</th></tr></thead>
        <tbody>
          @foreach ($anteriores as $d)
            @php
              $primeiro = reset($d['periodos']);
              $ultimo = end($d['periodos']);
            @endphp
            <tr>
              <td><a target="_blank" rel="noopener" href="{{ $link($d['nivel'], $d['codigo']) }}">{{ $d['codigo'] }}</a> {{ $d['nome'] }}</td>
              <td class="tipo">{{ $d['nivel'] === 'graduacao' ? 'Graduação' : 'Pós' }}</td>
              <td class="numero">{{ count($d['periodos']) }}</td>
              <td class="tipo" title="{{ implode(', ', $d['periodos']) }}">{{ $primeiro === $ultimo ? $primeiro : $primeiro.' a '.$ultimo }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </section>
@endif
@endsection
