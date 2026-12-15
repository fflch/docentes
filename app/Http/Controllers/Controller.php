<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

abstract class Controller
{
    /** Depois de salvar: volta ao passo a passo, se o formulário veio dele ("passo"), ou às configurações */
    protected function voltar(string $mensagem): RedirectResponse
    {
        $passo = request('passo');
        $destino = is_string($passo) && isset(AssistenteController::PASSOS[$passo])
            ? route('assistente', $passo)
            : route('configuracoes');

        return redirect($destino)->with('alert-success', $mensagem);
    }
}
