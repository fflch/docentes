@php
  // só os blocos que a pessoa quer mostrar, na ordem dela (PaginasProntas::SECOES)
  $secoes = $secoes ?? App\Support\PaginasProntas::secoes('posgraduacao', null);
  $credenciamentos = in_array('programas', $secoes, true) ? $atividades->programas['credenciamentos'] ?? [] : [];
  // linhas de pesquisa: o replicado só tem as dos programas, não as de cada docente; as da pessoa estão no Lattes
  $linhas = in_array('linhas', $secoes, true) ? $lattes?->perfil['linhas'] ?? [] : [];
@endphp
@extends('site.pronta', ['titulo' => 'Pós-graduação', 'vazia' => ! $credenciamentos && ! $linhas, 'mensagem' => 'Nenhum programa de pós-graduação no momento.'])

@section('lista')
@foreach ($secoes as $secao)
  @if ($secao === 'programas' && $credenciamentos)
    <section>
      <h2>Programas em que orienta</h2>
      <ul>
        @foreach ($credenciamentos as $p)
          <li>
            <strong>{{ $p['programa'] }}</strong>
            <span class="suave">
              {{ implode(' · ', array_filter([
                  $p['area'] !== $p['programa'] && ! str_contains($p['programa'], $p['area']) ? 'Área: '.$p['area'] : null,
                  $p['nivel'],
                  $p['desde'] ? 'orienta no programa desde '.$p['desde'] : null,
              ])) }}
            </span>
          </li>
        @endforeach
      </ul>
    </section>
  @elseif ($secao === 'linhas' && $linhas)
    <section>
      <h2>Linhas de pesquisa</h2>
      <ul>
        @foreach ($linhas as $l)
          <li>
            <strong>{{ Str::ucfirst($l['titulo']) }}</strong>
            @if ($l['descricao'] ?? null) <span class="suave">{{ $l['descricao'] }}</span> @endif
          </li>
        @endforeach
      </ul>
      <p class="suave mt-2">Do Currículo Lattes{{ $lattes->atualizado_em ? ', atualizado em '.$lattes->atualizado_em->format('d/m/Y') : '' }}.</p>
    </section>
  @endif
@endforeach
@endsection
