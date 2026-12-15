<?php

namespace App\Http\Controllers;

use App\Models\Imagem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Imagens enviadas pelo editor. Ficam no disco padrão (FILESYSTEM_DISK: local ou s3)
 * e são servidas por aqui, sem depender de storage:link.
 */
class ImagemController extends Controller
{
    public function store(Request $request)
    {
        // svg fica de fora: pode carregar scripts
        $request->validate(
            ['imagem' => 'required|file|mimes:jpg,jpeg,png,gif,webp|max:10240'],
            ['imagem.*' => 'Envie uma imagem jpg, png, gif ou webp de até 10 MB.'],
        );

        $site = $request->user()->site();
        $caminho = $request->file('imagem')->store("imagens/{$site->id}");
        abort_if($caminho === false, 500, 'Não foi possível guardar a imagem.');
        $imagem = $site->imagens()->create(['caminho' => $caminho]);

        return response()->json(['url' => route('imagens.show', $imagem, false)]);
    }

    public function show(Imagem $imagem)
    {
        abort_unless(Storage::exists($imagem->caminho), 404);

        return Storage::response($imagem->caminho, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
