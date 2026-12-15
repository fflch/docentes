<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;
use Uspdev\SenhaunicaSocialite\Traits\HasSenhaunica;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    use HasRoles;
    use HasSenhaunica;

    /** Quem pode usar o sistema: docentes não desativados (ativos e aposentados) e admins. */
    public static function autorizado(int|string|null $codpes): bool
    {
        return $codpes && (Docente::visiveis()->where('codpes', $codpes)->exists() || self::ehAdmin($codpes));
    }

    /** Admin do .env (SENHAUNICA_ADMINS) ou promovido na tela de usuários. */
    private static function ehAdmin(int|string $codpes): bool
    {
        return in_array((string) $codpes, config('senhaunica.admins'), true)
            || self::where('codpes', $codpes)->whereHas('permissions', fn ($q) => $q
                ->where('name', 'admin')->where('guard_name', self::$hierarquiaNs))->exists();
    }

    /**
     * Substitui a checagem da trait HasSenhaunica, usada no login quando onlyLocalUsers = true:
     * quem não é docente nem admin não consegue entrar, mesmo que já tenha entrado antes.
     */
    public static function verificaUsuarioLocal($codpes)
    {
        return self::autorizado($codpes);
    }

    /** Site da pessoa logada; o do admin que não é docente é criado no primeiro acesso. */
    public function site(): Site
    {
        $site = Site::firstOrCreate(['codpes' => $this->codpes], ['nome' => $this->name]);
        if ($site->wasRecentlyCreated) {
            $site->definirEnderecoPadrao($this->email);
        }

        return $site;
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
