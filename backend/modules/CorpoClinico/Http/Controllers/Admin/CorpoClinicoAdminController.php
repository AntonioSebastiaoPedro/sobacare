<?php

namespace Modules\CorpoClinico\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CorpoClinico\Http\Requests\Admin\GuardarEspecialidadeRequest;
use Modules\CorpoClinico\Http\Requests\Admin\ListarEspecialidadesAdminRequest;
use Modules\CorpoClinico\Http\Requests\Admin\ListarMedicosAdminRequest;
use Modules\CorpoClinico\Http\Resources\EspecialidadeResource;
use Modules\CorpoClinico\Http\Resources\MedicoPublicoResource;
use Modules\CorpoClinico\Services\CatalogoEspecialidadesService;
use Modules\CorpoClinico\Services\MedicoPublicoService;
use Modules\Shared\Http\Controllers\Controller;

class CorpoClinicoAdminController extends Controller
{
    public function __construct(
        private readonly CatalogoEspecialidadesService $catalogo,
        private readonly MedicoPublicoService $medicos,
    ) {}

    public function especialidades(ListarEspecialidadesAdminRequest $request): AnonymousResourceCollection
    {
        return EspecialidadeResource::collection($this->catalogo->listar($request->pesquisa(), soActivas: false));
    }

    public function criarEspecialidade(GuardarEspecialidadeRequest $request): JsonResponse
    {
        return (new EspecialidadeResource($this->catalogo->criar($request->toDto())))->response()->setStatusCode(201);
    }

    public function actualizarEspecialidade(GuardarEspecialidadeRequest $request, string $especialidade): EspecialidadeResource
    {
        return new EspecialidadeResource($this->catalogo->actualizar($especialidade, $request->toDto()));
    }

    public function medicos(ListarMedicosAdminRequest $request): AnonymousResourceCollection
    {
        return MedicoPublicoResource::collection($this->medicos->listarGlobal($request->toDto()));
    }
}
