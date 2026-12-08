<?php

namespace Modules\Identidade\Services;

use Illuminate\Contracts\Auth\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Identidade\DTOs\RedefinirSenhaData;
use Modules\Identidade\Models\User;

class PasswordService
{
    /** Responde sempre igual, exista ou não a conta (não revela que e-mails estão registados). */
    public function enviarLinkRecuperacao(string $email): void
    {
        $this->broker()->sendResetLink(['email' => mb_strtolower($email)]);
    }

    public function redefinir(RedefinirSenhaData $data): void
    {
        $status = $this->broker()->reset(
            ['email' => mb_strtolower($data->email), 'token' => $data->token, 'password' => $data->password],
            function (User $user, string $password) {
                $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => 'O link de recuperação é inválido ou expirou. Peça um novo.']);
        }
    }

    private function broker(): PasswordBroker
    {
        return Password::broker();
    }
}
