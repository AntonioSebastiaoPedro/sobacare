<?php

namespace Modules\Instituicoes\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Modules\Instituicoes\Http\Requests\Instituicao\GuardarDepartamentoRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\ListarDepartamentosRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\RemoverDepartamentoRequest;
use Modules\Instituicoes\Http\Resources\DepartamentoResource;
use Modules\Instituicoes\Services\DepartamentoService;
use Modules\Shared\Http\Controllers\Controller;

class DepartamentoController extends Controller
{
    public function __construct(private readonly DepartamentoService $departamentos) {}

    public function index(ListarDepartamentosRequest $request): AnonymousResourceCollection
    {
        return DepartamentoResource::collection($this->departamentos->listar($request->unidadeId()));
    }

    public function store(GuardarDepartamentoRequest $request): JsonResponse
    {
        return (new DepartamentoResource($this->departamentos->criar($request->toDto())))->response()->setStatusCode(201);
    }

    public function update(GuardarDepartamentoRequest $request, string $departamento): DepartamentoResource
    {
        return new DepartamentoResource($this->departamentos->actualizar($departamento, $request->toDto()));
    }

    public function destroy(RemoverDepartamentoRequest $request, string $departamento): Response
    {
        $this->departamentos->remover($departamento);

        return response()->noContent();
    }
}
