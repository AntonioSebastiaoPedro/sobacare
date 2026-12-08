<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Http\ApiErrorMessages;
use Modules\Shared\Http\Middleware\EnsureRole;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    // As rotas da API vivem nos módulos (modules/<Modulo>/Routes/<portal>.php), ver ModuleServiceProvider.
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        // A API não tem página de entrada: um pedido sem sessão recebe 401 (JSON), não um redireccionamento.
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : '/entrar');
        // O PHP só recebe pedidos do nginx do Compose (rede privada), que os recebe do Caddy do anfitrião.
        $middleware->trustProxies(
            at: ['127.0.0.1', '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16'],
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
        );
        // "tenant" e "account.active" são registados pelos módulos Instituicoes e Identidade.
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Regras de negócio violadas são respostas normais (409/422), não erros a registar.
        $exceptions->dontReport(DomainException::class);
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Erros do framework em português (ver ApiErrorMessages).
        $exceptions->respond(fn (Response $response) => ApiErrorMessages::translate($response));
    })->create();
