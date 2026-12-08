<?php

namespace Modules\Instituicoes\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Modules\Instituicoes\Http\Requests\Instituicao\GuardarUnidadeRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\ListarUnidadesRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\RemoverUnidadeRequest;
use Modules\Instituicoes\Http\Resources\UnidadeResource;
use Modules\Instituicoes\Services\UnidadeService;
use Modules\Shared\Http\Controllers\Controller;

class UnidadeController extends Controller
{
    public function __construct(private readonly UnidadeService $unidades) {}

    public function index(ListarUnidadesRequest $request): AnonymousResourceCollection
    {
        return UnidadeResource::collection($this->unidades->listar());
    }

    public function store(GuardarUnidadeRequest $request): JsonResponse
    {
        return (new UnidadeResource($this->unidades->criar($request->toDto())))->response()->setStatusCode(201);
    }

    public function update(GuardarUnidadeRequest $request, string $unidade): UnidadeResource
    {
        return new UnidadeResource($this->unidades->actualizar($unidade, $request->toDto()));
    }

    public function destroy(RemoverUnidadeRequest $request, string $unidade): Response
    {
        $this->unidades->remover($unidade);

        return response()->noContent();
    }
}
