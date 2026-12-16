@extends('site.pronta', ['titulo' => 'Cursos de extensão', 'vazia' => ! $atividades->extensao, 'mensagem' => 'Nenhum curso de extensão em andamento no momento.'])

@section('lista')
@php $data = fn ($d) => Illuminate\Support\Carbon::parse($d)->format('d/m/Y'); @endphp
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
@endsection
