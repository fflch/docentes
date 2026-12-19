{{-- Orientações em andamento, por tipo. Recebe $andamento e $nivel (h2 ou h3, o título de cada tipo). --}}
@foreach ($andamento as $tipo => $orientacoes)
  <section>
    <{{ $nivel }}>{{ $tipo }}</{{ $nivel }}>
    <ul>
      @foreach ($orientacoes as $o)
        <li>
          <strong>{{ $o['nome'] }}@if ($o['coorientacao']) (coorientação)@endif</strong>@if ($o['lattes'] ?? false)<span class="fonte" title="Informação do Currículo Lattes">Lattes</span>@endif
          @if ($o['detalhe']) <span class="suave">{{ $o['detalhe'] }}</span> @endif
        </li>
      @endforeach
    </ul>
  </section>
@endforeach
