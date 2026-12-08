<?php

namespace Modules\Identidade\Http\Controllers\Conta;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Identidade\Http\Requests\Conta\ActualizarPerfilRequest;
use Modules\Identidade\Http\Requests\Conta\AlterarSenhaRequest;
use Modules\Identidade\Http\Requests\Conta\ExportarDadosRequest;
use Modules\Identidade\Http\Requests\Conta\PreferenciasNotificacaoRequest;
use Modules\Identidade\Http\Resources\UserResource;
use Modules\Identidade\Services\ContaService;
use Modules\Shared\Http\Controllers\Controller;

class ContaController extends Controller
{
    public function __construct(private readonly ContaService $contas) {}

    public function perfil(ActualizarPerfilRequest $request): UserResource
    {
        return new UserResource($this->contas->actualizarPerfil($request->conta(), $request->toDto()));
    }

    public function senha(AlterarSenhaRequest $request): Response
    {
        $this->contas->alterarSenha($request->conta(), $request->string('senha_actual')->toString(), $request->string('password')->toString());

        return response()->noContent();
    }

    public function notificacoes(PreferenciasNotificacaoRequest $request): UserResource
    {
        return new UserResource($this->contas->actualizarPreferencias($request->conta(), $request->preferencias()));
    }

    public function exportar(ExportarDadosRequest $request): JsonResponse
    {
        return response()->json($this->contas->exportarDados($request->conta()))
            ->header('Content-Disposition', 'attachment; filename="sobacare-dados-pessoais.json"');
    }
}
