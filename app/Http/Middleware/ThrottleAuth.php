<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

/**
 * Extra limiet per IP-adres op gevoelige auth-acties waar je een wachtwoord raadt of
 * een mail laat versturen. Zo kan iemand dat niet eindeloos doen.
 *
 * Deze acties horen bij Laravel Fortify, dus we kunnen er geen throttle per route op zetten.
 * Daarom checkt deze middleware zelf of het pad erbij hoort.
 */
class ThrottleAuth
{
    /**
     * Pad (zonder beginslash) => maximaal aantal per minuut per IP.
     */
    private const LIMITS = [
        'forgot-password' => 5,
        'user/confirm-password' => 10,
        'settings/profile' => 10,
    ];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $max = $request->isMethod('GET') ? null : (self::LIMITS[$request->path()] ?? null);

        if ($max !== null) {
            $key = 'auth-sensitive:'.$request->path().':'.$request->ip();

            if (RateLimiter::tooManyAttempts($key, $max)) {
                abort(429, 'Te veel pogingen. Wacht een minuut en probeer het opnieuw.');
            }

            RateLimiter::hit($key);
        }

        return $next($request);
    }
}
