<?php

namespace Modules\Identidade\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Uma conta desactivada pelo admin perde a sessão no pedido seguinte. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && ! $user->activo) {
            Auth::guard('web')->logout();
            if ($request->hasSession()) {
                $request->session()->invalidate();
            }
            abort(403, 'Esta conta está desactivada. Contacte o suporte.');
        }

        return $next($request);
    }
}
