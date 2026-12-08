<?php

namespace Modules\Agenda\Http\Controllers\Publico;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Agenda\Http\Requests\Publico\VagasMedicoRequest;
use Modules\Agenda\Http\Resources\VagaResource;
use Modules\Agenda\Services\VagasService;
use Modules\Shared\Http\Controllers\Controller;

class VagasController extends Controller
{
    public function __construct(private readonly VagasService $vagas) {}

    public function index(VagasMedicoRequest $request, string $medico): AnonymousResourceCollection
    {
        return VagaResource::collection($this->vagas->publicas($medico, $request->periodo()));
    }
}
