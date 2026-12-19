@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES); os fechados vêm só com o título
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('extensao', null);
  $fechadas ??= [];
  $concluidos = in_array('concluidos', $secoes, true) ? $atividades->extensao_concluida ?? [] : [];
  $andamento = in_array('andamento', $secoes, true) ? $atividades->extensao ?? [] : [];
@endphp
@extends('site.pronta', ['titulo' => 'Cursos de extensão', 'vazia' => ! $andamento && ! $concluidos, 'mensagem' => 'Nenhum curso de extensão em andamento no momento.'])

@section('lista')
@php
  $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y');
  // nome do curso com link para a página da atividade no Apolo, quando o código já foi copiado
  $nome = fn ($c) => ($url = App\Models\Atividades::linkApolo($c))
      ? new Illuminate\Support\HtmlString('<a href="'.e($url).'" target="_blank" rel="noopener">'.e($c['nome']).'</a>')
      : $c['nome'];
@endphp
@foreach ($secoes as $secao)
  @if ($secao === 'andamento')
    @php $fechado = in_array('andamento', $fechadas, true); @endphp
    {{-- sozinho e aberto, dispensa o título; com os concluídos, ou fechado, fica sob "Em andamento" --}}
    @if ($concluidos || ($fechado && $andamento))
      <x-bloco titulo="Em andamento" :fechado="$fechado" :total="$andamento ? count($andamento) : null">
        @unless ($andamento)
          <p>Nenhum curso de extensão em andamento no momento.</p>
        @endunless
        @include('site.extensao-andamento')
      </x-bloco>
    @else
      @include('site.extensao-andamento')
    @endif
  @elseif ($secao === 'concluidos' && $concluidos)
    <x-bloco titulo="Concluídos" :fechado="in_array('concluidos', $fechadas, true)" :total="count($concluidos)">
      <div class="historico">
        <table>
          <thead><tr><th scope="col">Ano</th><th scope="col">Curso</th><th scope="col">Modalidade</th><th scope="col">Participação</th></tr></thead>
          <tbody>
            @foreach ($concluidos as $c)
              <tr>
                <td class="numero" title="de {{ $data($c['inicio']) }} a {{ $data($c['fim']) }}">{{ substr($c['fim'], 0, 4) }}</td>
                <td>{{ $nome($c) }}</td>
                <td class="tipo">{{ implode(', ', array_filter([$c['modalidade'], $c['a_distancia'] ? 'a distância' : 'presencial'])) }}</td>
                <td class="tipo">{{ implode(' e ', $c['papeis']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </x-bloco>
  @endif
@endforeach
@endsection
