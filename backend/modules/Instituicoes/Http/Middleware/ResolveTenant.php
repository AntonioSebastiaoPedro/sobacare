<?php

namespace Modules\Instituicoes\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Modules\Instituicoes\Services\TenantResolver;
use Symfony\Component\HttpFoundation\Response;

/**
 * "tenant": define a instituição (e unidade) do pedido no portal da instituição.
 * Cabeçalhos opcionais: X-Instituicao (quando o utilizador pertence a várias) e X-Unidade.
 */
class ResolveTenant
{
    public function __construct(private readonly TenantResolver $resolver) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->resolver->resolver(
            (string) $request->user()?->getAuthIdentifier(),
            $request->header('X-Instituicao') ?: null,
            $request->header('X-Unidade') ?: null,
        );

        return $next($request);
    }
}
