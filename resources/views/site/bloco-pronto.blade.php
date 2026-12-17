{{-- Resumo de uma página automática num bloco lateral, com link para a página inteira. Recebe $bloco (tipo, titulo, url) e $docente. --}}
@php
  $atividades = $docente?->atividades;
  $lattes = $docente?->lattes;
  $itens = match ($bloco['tipo']) {
      // quantos em andamento de cada tipo
      'orientacoes' => collect(App\Support\OrientacoesLattes::todas($atividades, $lattes))->map(fn ($l, $tipo) => ['numero' => count($l), 'texto' => $tipo])->values()->all(),
      'disciplinas' => collect($atividades?->disciplinas ?? [])->map(fn ($d) => ['texto' => $d['codigo'].' '.$d['nome']])->all(),
      'extensao' => collect($atividades?->extensao ?? [])->map(fn ($c) => ['texto' => $c['nome']])->all(),
      'posgraduacao' => collect($atividades?->programas['credenciamentos'] ?? [])->map(fn ($p) => ['texto' => $p['programa']])->all(),
      'lattes' => array_values(array_filter([
          $lattes?->atualizado_em ? ['texto' => 'Atualizado em '.$lattes->atualizado_em->format('d/m/Y')] : null,
          $lattes?->orcid ? ['texto' => 'ORCID '.$lattes->orcid] : null,
      ])),
      default => [],
  };
  $vazio = match ($bloco['tipo']) {
      'orientacoes' => 'Nenhuma orientação em andamento.',
      'disciplinas' => 'Nenhuma disciplina no momento.',
      'extensao' => 'Nenhum curso em andamento.',
      'posgraduacao' => 'Nenhum programa no momento.',
      default => null,
  };
@endphp
<section class="bloco bloco-pronto">
  <h2>{{ $bloco['titulo'] }}</h2>
  @if ($itens)
    <ul>
      @foreach (array_slice($itens, 0, 6) as $i)
        <li>@isset($i['numero'])<span class="numero">{{ $i['numero'] }}</span> @endisset{{ $i['texto'] }}</li>
      @endforeach
    </ul>
  @elseif ($vazio)
    <p class="mb-2">{{ $vazio }}</p>
  @endif
  @if ($bloco['url'])
    <a class="ver-tudo" href="{{ $bloco['url'] }}">{{ $bloco['tipo'] === 'lattes' ? 'Ver o currículo' : 'Ver tudo' }}</a>
  @endif
</section>
