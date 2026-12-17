{{-- Aba "Páginas automáticas": as que o sistema monta com os dados da USP e do Lattes. Aqui só se vê onde estão e o endereço. --}}
@php
  $inicial = $site->inicial($prontas);
  $noMenu = $menuItens->pluck('tipo')->all();
  $slugSite = $site->endereco?->slug;
  $proprias = $paginas->pluck('slug')->all();
@endphp
@include('configuracoes.ajuda', ['texto' => 'Páginas que o sistema monta sozinho, com os seus dados. Você não precisa escrever nem atualizar nada.', 'dicas' => [
    'O <strong>Lattes</strong> vem do CNPq e muda quando você atualiza o seu currículo. <strong>Orientações</strong>, <strong>Disciplinas</strong>, <strong>Cursos de extensão</strong> e <strong>Pós-graduação</strong> vêm dos sistemas da USP (Janus, Júpiter, Apolo) e são atualizadas todas as madrugadas.',
    'Além do que está em andamento, Orientações, Disciplinas e Cursos de extensão mostram o histórico: o que já terminou, em tabela.',
    'Achou algo errado? A correção é na origem: no seu Lattes ou com a seção de pós-graduação, graduação ou cultura e extensão. No dia seguinte, a página acompanha.',
    'O endereço de cada uma funciona mesmo fora do menu, e pode ser divulgado. Para pô-las no menu, num bloco ou como página inicial, use as abas "Menu", "Blocos laterais" e "Geral".',
    '"Ainda sem dados" quer dizer que os sistemas não têm nada seu desse tipo; a página aparece sozinha quando houver.',
]])
<table class="table tabela-config">
  <thead><tr><th scope="col">Página</th><th scope="col">Endereço</th><th scope="col">Onde aparece</th></tr></thead>
  <tbody>
    @foreach (App\Support\PaginasProntas::TODAS as $tipo => $p)
      @php $endereco = $slugSite ? route('site', [$slugSite, $p['slug']]) : null; @endphp
      <tr>
        <td><strong>{{ $p['titulo'] }}</strong><small class="d-block text-muted">{{ $p['descricao'] }}</small></td>
        @if (isset($prontas[$tipo]))
          <td data-rotulo="Endereço">
            @if ($endereco)
              <span class="endereco-copiavel">
                <a href="{{ $endereco }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $endereco) }}</a>
                <button type="button" data-copiar="{{ $endereco }}" title="Copiar endereço" aria-label="Copiar o endereço de {{ $p['titulo'] }}"><i class="far fa-copy"></i></button>
              </span>
            @endif
          </td>
          <td data-rotulo="Onde aparece" class="lugares">
            @if ($inicial === $tipo) <span class="badge badge-lugar">Página inicial</span> @endif
            @if (in_array($tipo, $noMenu, true)) <span class="badge badge-lugar">Menu</span> @endif
            @unless ($inicial === $tipo || in_array($tipo, $noMenu, true))
              <span class="text-muted small">Fora do menu: abre só pelo endereço</span>
            @endunless
          </td>
        @else
          <td colspan="2" class="text-muted small">
            {{ in_array($p['slug'], $proprias, true) ? 'Você tem uma página própria neste endereço, e ela continua valendo.' : 'Ainda sem dados para você.' }}
          </td>
        @endif
      </tr>
    @endforeach
  </tbody>
</table>
