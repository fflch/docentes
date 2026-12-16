@extends('site.pronta', ['titulo' => 'Disciplinas', 'vazia' => ! $atividades->disciplinas, 'mensagem' => 'Nenhuma disciplina no momento.'])

@section('lista')
@php
  $semestre = substr($atividades->semestre, 4).'º semestre de '.substr($atividades->semestre, 0, 4);
  $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
@endphp
@foreach (['graduacao' => 'Graduação, '.$semestre, 'pos' => 'Pós-graduação'] as $nivel => $nome)
  @if ($disciplinas = array_filter($atividades->disciplinas, fn ($d) => $d['nivel'] === $nivel))
    <section>
      <h2>{{ $nome }}</h2>
      <ul>
        @foreach ($disciplinas as $d)
          <li>
            <strong>
              <a target="_blank" rel="noopener" href="{{ $nivel === 'graduacao'
                ? 'https://uspdigital.usp.br/jupiterweb/obterDisciplina?sgldis='.urlencode($d['codigo'])
                : 'https://uspdigital.usp.br/janus/componente/disciplinasOferecidasInicial.jsf?action=4&sgldis='.urlencode($d['codigo']).'&ofe='.urlencode($d['turma']) }}">{{ $d['codigo'] }}</a>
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
@endsection
