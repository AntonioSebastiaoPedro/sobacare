<?php

namespace Modules\Pacientes\Http\Controllers\Utente;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Pacientes\Http\Requests\Utente\MeusPacientesRequest;
use Modules\Pacientes\Http\Resources\PacienteResource;
use Modules\Pacientes\Services\PacienteService;
use Modules\Shared\Http\Controllers\Controller;

class MeusPacientesController extends Controller
{
    public function __construct(private readonly PacienteService $pacientes) {}

    public function index(MeusPacientesRequest $request): AnonymousResourceCollection
    {
        return PacienteResource::collection($this->pacientes->daConta($request->userId()));
    }
}
