<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * O Filament só permite exigir MFA para o painel inteiro.
 * Aqui a exigência vale só para o Suporte; para o Dono o MFA é opcional (ativado pelo perfil).
 */
class EnsureSupportHasMultiFactorAuthentication extends EnsureMultiFactorAuthenticationIsEnabled
{
    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->isSupport()) {
            return $next($request);
        }

        return parent::handle($request, $next);
    }
}
