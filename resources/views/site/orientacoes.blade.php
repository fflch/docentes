@extends('site.pronta', ['titulo' => 'Orientações em andamento', 'vazia' => ! $atividades->orientacoes, 'mensagem' => 'Nenhuma orientação em andamento no momento.'])

@section('lista')
@foreach (collect($atividades->orientacoes)->groupBy('tipo') as $tipo => $orientacoes)
  <section>
    <h2>{{ $tipo }}</h2>
    <ul>
      @foreach ($orientacoes as $o)
        <li>
          <strong>{{ $o['nome'] }}@if ($o['coorientacao']) (coorientação)@endif</strong>
          @if ($o['detalhe']) <span class="suave">{{ $o['detalhe'] }}</span> @endif
        </li>
      @endforeach
    </ul>
  </section>
@endforeach
@endsection
