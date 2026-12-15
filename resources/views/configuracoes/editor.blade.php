{{-- Campo de texto com editor (Summernote). Uso: @include('configuracoes.editor', ['conteudo' => ...]) --}}
<div class="form-group">
  <label for="conteudo">Texto</label>
  <textarea id="conteudo" name="conteudo" class="form-control" rows="15">{{ old('conteudo', $conteudo) }}</textarea>
  <input type="file" id="anexo" accept=".{{ implode(',.', App\Http\Controllers\ArquivoController::EXTENSOES) }}" aria-label="Escolher arquivo" hidden>
  <small class="text-muted">Para colocar PDF, Word, planilha ou outro documento, use o botão "Anexar arquivo" (até 50 MB). Para fotos, use o botão de imagem (até 10 MB). Também dá para arrastar os arquivos para o texto.</small>
</div>

@section('styles')
@parent
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs4.min.css">
@endsection

@section('javascripts_bottom')
@parent
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/summernote-bs4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/summernote@0.9.1/dist/lang/summernote-pt-BR.min.js"></script>
<script>
  const enviar = (url, campo, arquivo) => {
    const dados = new FormData();
    dados.append(campo, arquivo);
    return $.ajax({
      url, data: dados, method: 'POST', processData: false, contentType: false,
      headers: { 'X-CSRF-TOKEN': $('meta[name=csrf-token]').attr('content'), 'Accept': 'application/json' },
    }).fail(x => alert(x.status === 413 ? 'O arquivo é grande demais.' : x.responseJSON?.message || 'Não foi possível enviar o arquivo.'));
  };
  // Põe no texto, onde estava o cursor, um link com o nome do arquivo
  const anexar = arquivo => enviar(@json(route('arquivos.store', [], false)), 'arquivo', arquivo).done(r => {
    const link = document.createElement('a');
    link.href = r.url;
    link.textContent = r.nome;
    $('#conteudo').summernote('restoreRange');
    $('#conteudo').summernote('insertNode', link);
  });
  $('#anexo').on('change', function () { if (this.files[0]) anexar(this.files[0]); this.value = ''; });

  $('#conteudo').summernote({
    lang: 'pt-BR',
    height: 400,
    toolbar: [
      ['estilo', ['style']],
      ['fonte', ['bold', 'italic', 'underline', 'clear']],
      ['cor', ['color']],
      ['paragrafo', ['ul', 'ol', 'paragraph']],
      ['inserir', ['link', 'picture', 'anexo', 'table', 'hr']],
      ['ver', ['undo', 'redo', 'fullscreen', 'codeview']],
    ],
    buttons: {
      anexo: () => $.summernote.ui.button({
        contents: '<i class="fas fa-paperclip"></i> Anexar arquivo',
        click: () => { $('#conteudo').summernote('saveRange'); $('#anexo').click(); },
      }).render(),
    },
    callbacks: {
      onImageUpload: function (arquivos) {
        for (const arquivo of arquivos) {
          if (!arquivo.type.startsWith('image/')) { anexar(arquivo); continue; }
          enviar(@json(route('imagens.store', [], false)), 'imagem', arquivo)
            .done(r => $('#conteudo').summernote('insertImage', r.url, img => img.attr('alt', '')));
        }
      },
    },
  });
</script>
@endsection
