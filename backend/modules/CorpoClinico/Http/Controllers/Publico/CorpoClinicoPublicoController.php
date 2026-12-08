<?php

namespace Modules\CorpoClinico\Http\Controllers\Publico;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\CorpoClinico\Http\Requests\Publico\ListarEspecialidadesRequest;
use Modules\CorpoClinico\Http\Requests\Publico\PesquisarMedicosRequest;
use Modules\CorpoClinico\Http\Requests\Publico\VerMedicoRequest;
use Modules\CorpoClinico\Http\Resources\EspecialidadeResource;
use Modules\CorpoClinico\Http\Resources\MedicoPublicoResource;
use Modules\CorpoClinico\Services\CatalogoEspecialidadesService;
use Modules\CorpoClinico\Services\MedicoPublicoService;
use Modules\Shared\Http\Controllers\Controller;

class CorpoClinicoPublicoController extends Controller
{
    public function __construct(
        private readonly CatalogoEspecialidadesService $catalogo,
        private readonly MedicoPublicoService $medicos,
    ) {}

    public function especialidades(ListarEspecialidadesRequest $request): AnonymousResourceCollection
    {
        return EspecialidadeResource::collection($this->catalogo->listar($request->pesquisa()));
    }

    public function medicos(PesquisarMedicosRequest $request): AnonymousResourceCollection
    {
        return MedicoPublicoResource::collection($this->medicos->pesquisar($request->toDto(), $request->provincia()));
    }

    public function medico(VerMedicoRequest $request, string $medico): MedicoPublicoResource
    {
        return new MedicoPublicoResource($this->medicos->mostrar($medico));
    }
}
