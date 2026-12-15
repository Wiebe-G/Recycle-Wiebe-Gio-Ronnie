<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Weigert invoer waar een gewone browser nooit mee komt, maar die pagina's wel kapot kan maken.
 */
class RejectBrokenInput
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // Een lijst in plaats van tekst laat het inloggen crashen.
        foreach (['email', 'password', 'code', 'recovery_code'] as $field) {
            abort_if(is_array($request->input($field)), 400);
        }

        // Kapotte tekens in de database zorgen dat een pagina leeg blijft.
        $input = $request->input();
        array_walk_recursive($input, function (mixed $value) {
            abort_if(is_string($value) && ! mb_check_encoding($value, 'UTF-8'), 400);
        });

        return $next($request);
    }
}
