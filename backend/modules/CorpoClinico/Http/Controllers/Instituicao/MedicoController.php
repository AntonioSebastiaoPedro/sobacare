<?php

namespace Modules\CorpoClinico\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CorpoClinico\Http\Requests\Instituicao\DarAcessoMedicoRequest;
use Modules\CorpoClinico\Http\Requests\Instituicao\GuardarMedicoRequest;
use Modules\CorpoClinico\Http\Requests\Instituicao\ListarMedicosRequest;
use Modules\CorpoClinico\Http\Requests\Instituicao\VerMedicoInstituicaoRequest;
use Modules\CorpoClinico\Http\Resources\MedicoResource;
use Modules\CorpoClinico\Services\MedicoService;
use Modules\Shared\Http\Controllers\Controller;

class MedicoController extends Controller
{
    public function __construct(private readonly MedicoService $medicos) {}

    public function index(ListarMedicosRequest $request): AnonymousResourceCollection
    {
        return MedicoResource::collection($this->medicos->listar($request->toDto()));
    }

    public function show(VerMedicoInstituicaoRequest $request, string $medico): MedicoResource
    {
        return new MedicoResource($this->medicos->mostrar($medico));
    }

    public function store(GuardarMedicoRequest $request): JsonResponse
    {
        return (new MedicoResource($this->medicos->criar($request->toDto())))->response()->setStatusCode(201);
    }

    public function update(GuardarMedicoRequest $request, string $medico): MedicoResource
    {
        return new MedicoResource($this->medicos->actualizar($medico, $request->toDto()));
    }

    public function acesso(DarAcessoMedicoRequest $request, string $medico): MedicoResource
    {
        return new MedicoResource($this->medicos->darAcesso($medico, $request->email()));
    }
}
