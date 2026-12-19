{{-- Cursos de extensão em andamento. Recebe $andamento, $data e $nome (o nome com o link para o Apolo). --}}
@if ($andamento)
  <ul>
    @foreach ($andamento as $c)
      <li>
        <strong>{{ $nome($c) }}</strong>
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
