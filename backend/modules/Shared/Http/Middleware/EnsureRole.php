<?php

namespace Modules\Shared\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * role:utente | role:staff | role:super_admin (vários separados por vírgula).
 * O papel global do utilizador vem do módulo Identidade (users.papel).
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $papel = $request->user()?->papel;
        $papel = is_object($papel) ? $papel->value : $papel;

        abort_unless(in_array($papel, $roles, true), 403);

        return $next($request);
    }
}
