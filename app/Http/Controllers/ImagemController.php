<?php

namespace App\Http\Controllers;

use App\Models\Imagem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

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
        $imagem = $site->imagens()->create(['caminho' => $caminho, 'tamanho' => $request->file('imagem')->getSize(), 'nome' => Str::limit($request->file('imagem')->getClientOriginalName(), 250, '')]);

        return $request->expectsJson()
            ? response()->json(['url' => route('imagens.show', $imagem, false), 'nome' => $imagem->nome])
            : $this->voltar('Imagem enviada.');
    }

    /** Só sai se não é a foto e nenhuma página a usa */
    public function destroy(Request $request, string $id)
    {
        $site = $request->user()->site();
        $imagem = $site->imagens()->findOrFail($id);
        $url = route('imagens.show', $imagem, false);
        if ($imagem->id === $site->foto_id || $site->todasAsPaginas()->where('conteudo', 'like', '%'.$url.'%')->exists()) {
            return $this->voltar($imagem->id === $site->foto_id ? 'Esta imagem é a sua foto.' : 'Esta imagem está em uma página. Tire-a do texto antes de apagar.', 'warning');
        }
        Storage::delete($imagem->caminho);
        $imagem->delete();

        return $this->voltar('Imagem apagada.');
    }

    public function show(Imagem $imagem)
    {
        abort_unless(Storage::exists($imagem->caminho) && $imagem->site->visivelPara(auth()->user()), 404);

        return Storage::response($imagem->caminho, null, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
