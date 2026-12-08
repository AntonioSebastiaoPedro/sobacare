<?php

namespace Modules\CorpoClinico\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CorpoClinico\Http\Requests\Instituicao\GuardarOfertaRequest;
use Modules\CorpoClinico\Http\Requests\Instituicao\ListarOfertasRequest;
use Modules\CorpoClinico\Http\Resources\OfertaResource;
use Modules\CorpoClinico\Services\OfertaEspecialidadesService;
use Modules\Shared\Http\Controllers\Controller;

class EspecialidadeController extends Controller
{
    public function __construct(private readonly OfertaEspecialidadesService $ofertas) {}

    public function index(ListarOfertasRequest $request): AnonymousResourceCollection
    {
        return OfertaResource::collection($this->ofertas->listar());
    }

    public function store(GuardarOfertaRequest $request): JsonResponse
    {
        return (new OfertaResource($this->ofertas->activar($request->toDto())))->response()->setStatusCode(201);
    }

    public function update(GuardarOfertaRequest $request, string $especialidade): OfertaResource
    {
        return new OfertaResource($this->ofertas->actualizar($especialidade, $request->toDto()));
    }
}
