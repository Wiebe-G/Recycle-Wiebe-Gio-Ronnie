<?php

namespace App\Http\Responses;

use App\Models\Role;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\TwoFactorLoginResponse as TwoFactorLoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

/**
 * Stuurt de gebruiker na het inloggen naar de pagina van zijn rol.
 */
class LoginResponse implements LoginResponseContract, TwoFactorLoginResponseContract
{
    public function toResponse($request): Response
    {
        $route = match ($request->user()->mainRole()) {
            Role::ADMIN => 'admin.dashboard',
            Role::MEDEWERKER => 'medewerker.dashboard',
            default => 'dashboard',
        };

        return $request->wantsJson()
            ? response()->json(['two_factor' => false])
            : redirect()->intended(route($route, absolute: false));
    }
}
