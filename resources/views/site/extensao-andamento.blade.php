{{-- Cursos de extensão em andamento. Recebe $andamento e $data. --}}
@if ($andamento)
  <ul>
    @foreach ($andamento as $c)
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
