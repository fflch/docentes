<?php

namespace App\Http\Controllers;

use App\Models\Arquivo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Arquivos anexados às páginas pelo editor. Guardados e servidos como as imagens (ImagemController). */
class ArquivoController extends Controller
{
    const EXTENSOES = [
        'pdf', 'doc', 'docx', 'odt', 'rtf', 'xls', 'xlsx', 'ods', 'csv', 'ppt', 'pptx', 'odp', 'txt', 'epub', 'zip',
    ];

    public function store(Request $request)
    {
        $request->validate(
            ['arquivo' => 'required|file|max:51200|extensions:'.implode(',', self::EXTENSOES)],
            ['arquivo.*' => 'Envie um arquivo de até 50 MB, em um destes formatos: '.implode(', ', self::EXTENSOES).'.'],
        );

        $site = $request->user()->site();
        $enviado = $request->file('arquivo');
        $caminho = $enviado->store("arquivos/{$site->id}");
        abort_if($caminho === false, 500, 'Não foi possível guardar o arquivo.');
        $arquivo = $site->arquivos()->create([
            'caminho' => $caminho,
            'nome' => Str::limit(pathinfo($enviado->getClientOriginalName(), PATHINFO_FILENAME), 200, '')
                .'.'.Str::lower($enviado->getClientOriginalExtension()),
        ]);

        return response()->json(['url' => route('arquivos.show', $arquivo, false), 'nome' => $arquivo->nome]);
    }

    /** O pdf abre no navegador; os outros são sempre baixados, para nada ser executado neste domínio */
    public function show(Arquivo $arquivo)
    {
        abort_unless(Storage::exists($arquivo->caminho), 404);
        $pdf = Str::endsWith($arquivo->nome, '.pdf');

        return Storage::response($arquivo->caminho, $arquivo->nome, [
            'Content-Type' => $pdf ? 'application/pdf' : 'application/octet-stream',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ], $pdf ? 'inline' : 'attachment');
    }
}
