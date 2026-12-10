<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bloque l'accès si l'utilisateur n'a pas l'un des rôles demandés.
 * Utilisation dans les routes : ->middleware('role:admin') ou 'role:admin,resp_pedagogique'
 */
class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! $user || ! $user->hasRole(...$roles)) {
            abort(403, 'Accès réservé.');
        }

        return $next($request);
    }
}
