{{-- Aba "Arquivos": imagens e documentos enviados, os das páginas e os avulsos, com o endereço para usar fora do site --}}
@php
  $conteudos = $paginas->map(fn ($p) => ['pagina' => $p, 'conteudo' => (string) $p->conteudo]);
  $itens = collect()
      ->concat($imagens->map(fn ($i) => ['tipo' => 'imagem', 'modelo' => $i, 'url' => route('imagens.show', $i, false), 'nome' => $i->nome, 'apagar' => route('imagens.destroy', $i)]))
      ->concat($arquivos->map(fn ($a) => ['tipo' => 'arquivo', 'modelo' => $a, 'url' => route('arquivos.show', $a, false), 'nome' => $a->nome, 'apagar' => route('arquivos.destroy', $a)]))
      ->sortByDesc(fn ($i) => $i['modelo']->created_at)
      ->map(fn ($i) => $i + ['paginas' => $conteudos->filter(fn ($c) => str_contains($c['conteudo'], $i['url']))->pluck('pagina')]);
@endphp
<style>
  .arquivos-lista .miniatura { width: 3rem; height: 3rem; border-radius: .35rem; object-fit: cover; background: #eee; }
  .arquivos-lista .icone { display: grid; place-items: center; width: 3rem; height: 3rem; border-radius: .35rem; background: var(--fflch-blue-50, #eef2fa); color: var(--fflch-blue); font-size: 1.25rem; }
  .arquivos-lista .nome { overflow-wrap: anywhere; }
</style>
@include('configuracoes.ajuda', ['texto' => 'Imagens e documentos que você enviou, pelo editor das páginas ou por aqui.', 'dicas' => [
    'Copie o endereço <i class="far fa-copy"></i> para usar o arquivo fora do site: num e-mail, no Moodle, em outra página.',
    'Para pôr um arquivo numa página, use o botão "Meus arquivos" no editor; não precisa enviar de novo.',
    '<strong>Usado em</strong> mostra as páginas que têm o arquivo. "Avulso" é o que não está em nenhuma página.',
    'Só dá para apagar o que não está em uso: tire o arquivo do texto da página antes. A sua foto se troca na aba "Geral".',
    'PDF abre no navegador; os outros formatos são baixados.',
]])
<div class="d-flex flex-wrap align-items-center mb-3" style="gap: .5rem">
  <form method="post" action="{{ route('imagens.store') }}" enctype="multipart/form-data">
    @csrf <input type="hidden" name="aba" value="arquivos">
    <label class="btn btn-primary mb-0"><i class="fas fa-image"></i> Enviar imagem
      <input type="file" name="imagem" accept="image/jpeg,image/png,image/gif,image/webp" hidden onchange="this.form.submit()"></label>
  </form>
  <form method="post" action="{{ route('arquivos.store') }}" enctype="multipart/form-data">
    @csrf <input type="hidden" name="aba" value="arquivos">
    <label class="btn btn-outline-primary mb-0"><i class="fas fa-paperclip"></i> Enviar arquivo
      <input type="file" name="arquivo" accept=".{{ implode(',.', App\Http\Controllers\ArquivoController::EXTENSOES) }}" hidden onchange="this.form.submit()"></label>
  </form>
  <small class="text-muted">Imagens jpg, png, gif ou webp até 10 MB; documentos (PDF, Word, planilhas, apresentações...) até 50 MB.</small>
</div>
@if ($itens->isEmpty())
  <p>Você ainda não enviou nenhuma imagem ou arquivo. Os que você puser nas páginas também aparecem aqui.</p>
@else
  <table class="table tabela-config arquivos-lista">
    <thead><tr><th scope="col"><span class="sr-only">Prévia</span></th><th scope="col">Nome</th><th scope="col">Endereço</th><th scope="col">Usado em</th><th scope="col">Enviado em</th><th scope="col"><span class="sr-only">Ações</span></th></tr></thead>
    <tbody>
      @foreach ($itens as $item)
        @php
          $endereco = url($item['url']);
          $foto = $item['tipo'] === 'imagem' && $item['modelo']->id === $site->foto_id;
          $emUso = $foto || $item['paginas']->isNotEmpty();
        @endphp
        <tr>
          <td>
            @if ($item['tipo'] === 'imagem')
              <img class="miniatura" src="{{ $item['url'] }}" alt="" loading="lazy">
            @else
              <span class="icone"><i class="fas {{ Str::endsWith($item['nome'], '.pdf') ? 'fa-file-pdf' : 'fa-file-alt' }}"></i></span>
            @endif
          </td>
          <td class="nome">{{ $item['nome'] ?: ($item['tipo'] === 'imagem' ? 'Imagem sem nome' : 'Arquivo') }}</td>
          <td data-rotulo="Endereço">
            <span class="endereco-copiavel">
              <a href="{{ $item['url'] }}" target="_blank" rel="noopener">{{ preg_replace('#^https?://#', '', $endereco) }}</a>
              <button type="button" data-copiar="{{ $endereco }}" title="Copiar endereço" aria-label="Copiar o endereço"><i class="far fa-copy"></i></button>
            </span>
          </td>
          <td data-rotulo="Usado em" class="lugares">
            @if ($foto) <span class="badge badge-lugar">Sua foto</span> @endif
            @foreach ($item['paginas'] as $p)
              <a class="badge badge-lugar" href="{{ route('paginas.edit', $p) }}">{{ $p->titulo }}</a>
            @endforeach
            @unless ($emUso) <span class="text-muted small">Avulso</span> @endunless
          </td>
          <td data-rotulo="Enviado em" class="text-nowrap">{{ $item['modelo']->created_at?->format('d/m/Y') }}</td>
          <td class="text-right">
            @if ($emUso)
              <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="{{ $foto ? 'É a sua foto' : 'Está em uma página: tire-o do texto antes' }}">Apagar</button>
            @else
              <form method="post" action="{{ $item['apagar'] }}" onsubmit="return confirm('Apagar? Links que você tenha posto fora do site deixam de funcionar.')">
                @csrf @method('delete') <input type="hidden" name="aba" value="arquivos">
                <button class="btn btn-sm btn-outline-danger">Apagar</button>
              </form>
            @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
@endif
