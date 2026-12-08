<?php

namespace Modules\Identidade\Providers;

use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Identidade\Http\Middleware\EnsureAccountActive;
use Modules\Identidade\Models\User;
use Modules\Identidade\Repositories\Contracts\UserRepositoryInterface;
use Modules\Identidade\Repositories\Eloquent\UserRepository;
use Modules\Identidade\Services\UserDirectoryService;
use Modules\Shared\Providers\ModuleServiceProvider;

class IdentidadeServiceProvider extends ModuleServiceProvider
{
    protected string $module = 'Identidade';

    public array $bindings = [
        UserRepositoryInterface::class => UserRepository::class,
        UserDirectory::class => UserDirectoryService::class,
    ];

    protected function bootModule(): void
    {
        $this->app->make(Router::class)->aliasMiddleware('account.active', EnsureAccountActive::class);

        Route::model('utilizador', User::class);

        // Canal privado de cada conta (avisos ao utente: marcação confirmada, cancelada…).
        Broadcast::channel('utilizador.{userId}', fn (User $user, string $userId) => $user->id === $userId && $user->activo);

        // Por e-mail + IP: trava ataques a uma conta sem bloquear uma rede inteira (ex.: NAT de operadora).
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by(mb_strtolower((string) $request->input('email')).'|'.$request->ip()),
            Limit::perMinute(30)->by($request->ip()),
        ]);
        RateLimiter::for('registo', fn (Request $request) => Limit::perHour(10)->by($request->ip()));
        RateLimiter::for('senha', fn (Request $request) => Limit::perMinute(3)->by($request->ip()));

        // O link de redefinição abre a página do Next, não uma rota do Laravel.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => rtrim(config('sobacare.frontend_url'), '/')
            .'/redefinir-senha?token='.$token.'&email='.urlencode($user->email));
    }
}
