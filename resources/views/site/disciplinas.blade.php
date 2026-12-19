@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES); os fechados vêm só com o título
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('disciplinas', null);
  $fechadas ??= [];
  $anteriores = in_array('anteriores', $secoes, true) ? $atividades->disciplinas_anteriores ?? [] : [];
  $atuais = array_filter($atividades->disciplinas ?? [], fn ($d) => in_array($d['nivel'], $secoes, true));
  $avisou = false;
@endphp
@extends('site.pronta', ['titulo' => 'Disciplinas', 'vazia' => ! $atuais && ! $anteriores, 'mensagem' => 'Nenhuma disciplina no momento.'])

@section('lista')
@php
  $semestre = substr($atividades->semestre, 4).'º semestre de '.substr($atividades->semestre, 0, 4);
  $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
  $link = fn ($nivel, $codigo, $turma = null) => $nivel === 'graduacao'
      ? 'https://uspdigital.usp.br/jupiterweb/obterDisciplina?sgldis='.urlencode($codigo)
      : 'https://uspdigital.usp.br/janus/componente/disciplinasOferecidasInicial.jsf?action=4&sgldis='.urlencode($codigo).($turma ? '&ofe='.urlencode($turma) : '');
  $niveis = ['graduacao' => 'Graduação, '.$semestre, 'pos' => 'Pós-graduação'];
@endphp
@foreach ($secoes as $secao)
  @if (isset($niveis[$secao]))
    {{-- só o histórico: avisa uma vez, no lugar das do semestre --}}
    @if ($anteriores && ! $atuais && ! $avisou)
      <p>Nenhuma disciplina no momento.</p>
      @php $avisou = true; @endphp
    @endif
    @if ($disciplinas = array_filter($atuais, fn ($d) => $d['nivel'] === $secao))
      <x-bloco :titulo="$niveis[$secao]" :fechado="in_array($secao, $fechadas, true)" :total="count($disciplinas)">
        <ul>
          @foreach ($disciplinas as $d)
            <li>
              <strong>
                <a target="_blank" rel="noopener" href="{{ $link($secao, $d['codigo'], $d['turma']) }}">{{ $d['codigo'] }}</a>
                {{ $d['nome'] }}
              </strong>
              <span class="suave">
                {{ implode(' · ', array_filter([
                    $secao === 'graduacao' ? 'Turma '.$d['turma'] : null,
                    implode(', ', $d['horarios']),
                    $d['inicio'] && $d['fim'] ? 'de '.$data($d['inicio']).' a '.$data($d['fim']) : null,
                ])) }}
              </span>
            </li>
          @endforeach
        </ul>
      </x-bloco>
    @endif
  @elseif ($secao === 'anteriores' && $anteriores)
    <x-bloco titulo="Em outros semestres" :fechado="in_array('anteriores', $fechadas, true)" :total="count($anteriores)">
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
                <td class="numero" data-rotulo="{{ count($d['periodos']) === 1 ? 'vez' : 'vezes' }}">{{ count($d['periodos']) }}</td>
                <td class="tipo" title="{{ implode(', ', $d['periodos']) }}">{{ $primeiro === $ultimo ? $primeiro : $primeiro.' a '.$ultimo }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </x-bloco>
  @endif
@endforeach
@endsection
