<?php

namespace Modules\Instituicoes\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Instituicoes\Http\Requests\Instituicao\ActualizarMembroRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\AdicionarMembroRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\ListarEquipaRequest;
use Modules\Instituicoes\Http\Resources\MembroResource;
use Modules\Instituicoes\Services\EquipaService;
use Modules\Shared\Http\Controllers\Controller;

class EquipaController extends Controller
{
    public function __construct(private readonly EquipaService $equipa) {}

    public function index(ListarEquipaRequest $request): AnonymousResourceCollection
    {
        return MembroResource::collection($this->equipa->listar());
    }

    public function store(AdicionarMembroRequest $request): JsonResponse
    {
        return (new MembroResource($this->equipa->adicionar($request->toDto())))->response()->setStatusCode(201);
    }

    public function update(ActualizarMembroRequest $request, string $membro): MembroResource
    {
        return new MembroResource($this->equipa->actualizar($membro, $request->toDto(), $request->actorId()));
    }
}
