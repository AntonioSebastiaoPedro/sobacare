<?php

namespace Modules\Identidade\Services;

use Illuminate\Contracts\Auth\Factory as AuthFactory;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Identidade\DTOs\CredenciaisData;
use Modules\Identidade\DTOs\RegistoUtenteData;
use Modules\Identidade\Enums\CanalNotificacao;
use Modules\Identidade\Enums\Papel;
use Modules\Identidade\Events\SessaoIniciada;
use Modules\Identidade\Events\UtenteRegistado;
use Modules\Identidade\Models\User;
use Modules\Identidade\Repositories\Contracts\UserRepositoryInterface;

/**
 * Sessões por cookie (Sanctum SPA): o Next e a API partilham a mesma origem.
 */
class AuthService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly AuthFactory $auth,
    ) {}

    public function registarUtente(RegistoUtenteData $data): User
    {
        $user = DB::transaction(function () use ($data) {
            /** @var User $user */
            $user = $this->users->create([
                'nome' => $data->nome,
                'email' => mb_strtolower($data->email),
                'telefone' => $data->telefone,
                'password' => $data->password,
                'papel' => Papel::Utente,
                'consentimento_em' => now(),
                'versao_termos' => $data->versaoTermos,
                'preferencias_notificacao' => CanalNotificacao::defaults(),
            ]);

            UtenteRegistado::dispatch(
                $user->id, $user->nome, $user->email, $user->telefone,
                $data->bi, $data->dataNascimento, $data->sexo,
            );

            return $user;
        });

        $this->guard()->login($user);
        $this->users->registarAcesso($user);

        return $user;
    }

    public function autenticar(CredenciaisData $data): User
    {
        $credenciais = ['email' => mb_strtolower($data->email), 'password' => $data->password];

        if (! $this->guard()->attempt($credenciais, $data->lembrar)) {
            throw ValidationException::withMessages(['email' => 'E-mail ou palavra-passe incorrectos.']);
        }

        /** @var User $user */
        $user = $this->guard()->user();

        if (! $user->activo) {
            $this->guard()->logout();
            throw ValidationException::withMessages(['email' => 'Esta conta está desactivada. Contacte o suporte.']);
        }

        $this->users->registarAcesso($user);
        SessaoIniciada::dispatch($user->id, $user->papel->value);

        return $user;
    }

    public function terminarSessao(): void
    {
        $this->guard()->logout();
    }

    private function guard(): StatefulGuard
    {
        /** @var StatefulGuard */
        return $this->auth->guard('web');
    }
}
