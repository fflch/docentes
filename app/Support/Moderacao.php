<?php

namespace App\Support;

use App\Mail\AvisoModeracao;
use App\Models\Site;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Desativar e reativar um site, por descumprimento das regras do portal. Vale para todos os idiomas e nada é apagado.
 * Cada ação avisa o docente por e-mail; devolve false se o e-mail não pôde ser enviado (a ação vale mesmo assim).
 */
class Moderacao
{
    public static function desativarSite(Site $site, string $motivo, int $admin): bool
    {
        $site->update(['desativado_em' => now(), 'desativado_motivo' => $motivo, 'desativado_por' => $admin]);

        return self::avisar($site, 'desativacao', $motivo);
    }

    public static function reativarSite(Site $site): bool
    {
        $site->update(['desativado_em' => null, 'desativado_motivo' => null, 'desativado_por' => null]);

        return self::avisar($site, 'reativacao');
    }

    /** E-mail do docente (replicado) ou, para um admin sem cadastro de docente, o do login */
    public static function email(Site $site): ?string
    {
        return $site->docente?->email ?: User::where('codpes', $site->codpes)->value('email');
    }

    private static function avisar(Site $site, string $tipo, ?string $motivo = null): bool
    {
        $email = self::email($site);
        if (! $email) {
            return false;
        }
        try {
            Mail::to($email)->send(new AvisoModeracao($tipo, $site->nome, $motivo));

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
