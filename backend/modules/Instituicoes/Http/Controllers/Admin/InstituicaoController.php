<?php

namespace Modules\Instituicoes\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Instituicoes\Http\Requests\Admin\AlterarEstadoInstituicaoRequest;
use Modules\Instituicoes\Http\Requests\Admin\AlterarPlanoRequest;
use Modules\Instituicoes\Http\Requests\Admin\ContagensInstituicoesRequest;
use Modules\Instituicoes\Http\Requests\Admin\ListarInstituicoesRequest;
use Modules\Instituicoes\Http\Requests\Admin\RegistarInstituicaoRequest;
use Modules\Instituicoes\Http\Requests\Admin\VerInstituicaoAdminRequest;
use Modules\Instituicoes\Http\Resources\InstituicaoResource;
use Modules\Instituicoes\Services\InstituicaoAdminService;
use Modules\Shared\Http\Controllers\Controller;

class InstituicaoController extends Controller
{
    public function __construct(private readonly InstituicaoAdminService $instituicoes) {}

    public function index(ListarInstituicoesRequest $request): AnonymousResourceCollection
    {
        return InstituicaoResource::collection($this->instituicoes->listar($request->toDto()));
    }

    public function contagens(ContagensInstituicoesRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->instituicoes->contagens()]);
    }

    public function show(VerInstituicaoAdminRequest $request, string $instituicao): InstituicaoResource
    {
        return new InstituicaoResource($this->instituicoes->mostrar($instituicao));
    }

    public function store(RegistarInstituicaoRequest $request): JsonResponse
    {
        $instituicao = $this->instituicoes->registar($request->instituicaoData(), $request->responsavelData(), $request->adminId());

        return (new InstituicaoResource($instituicao))->response()->setStatusCode(201);
    }

    public function estado(AlterarEstadoInstituicaoRequest $request, string $instituicao): InstituicaoResource
    {
        return new InstituicaoResource($this->instituicoes->alterarEstado($instituicao, $request->toDto(), $request->adminId()));
    }

    public function plano(AlterarPlanoRequest $request, string $instituicao): InstituicaoResource
    {
        return new InstituicaoResource($this->instituicoes->alterarPlano($instituicao, $request->plano(), $request->modo()));
    }
}
