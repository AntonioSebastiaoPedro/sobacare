<?php

namespace Modules\Identidade\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Modules\Identidade\Http\Requests\Auth\RecuperarSenhaRequest;
use Modules\Identidade\Http\Requests\Auth\RedefinirSenhaRequest;
use Modules\Identidade\Services\PasswordService;
use Modules\Shared\Http\Controllers\Controller;

class SenhaController extends Controller
{
    public function __construct(private readonly PasswordService $passwords) {}

    public function recuperar(RecuperarSenhaRequest $request): JsonResponse
    {
        $this->passwords->enviarLinkRecuperacao($request->email());

        return response()->json(['message' => 'Se existir uma conta com este e-mail, enviámos um link para redefinir a palavra-passe.']);
    }

    public function redefinir(RedefinirSenhaRequest $request): JsonResponse
    {
        $this->passwords->redefinir($request->toDto());

        return response()->json(['message' => 'Palavra-passe redefinida. Já pode entrar.']);
    }
}
