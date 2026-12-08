<?php

namespace Modules\Pacientes\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Pacientes\Http\Requests\Instituicao\ListarPacientesRequest;
use Modules\Pacientes\Http\Requests\Instituicao\RegistarPacienteRequest;
use Modules\Pacientes\Http\Resources\PacienteResource;
use Modules\Pacientes\Services\PacienteService;
use Modules\Shared\Http\Controllers\Controller;

class PacienteController extends Controller
{
    public function __construct(private readonly PacienteService $pacientes) {}

    public function index(ListarPacientesRequest $request): AnonymousResourceCollection
    {
        return PacienteResource::collection($this->pacientes->daInstituicao($request->pesquisa(), $request->perPage()));
    }

    public function store(RegistarPacienteRequest $request): JsonResponse
    {
        return (new PacienteResource($this->pacientes->registarNaRecepcao($request->toDto())))->response()->setStatusCode(201);
    }
}
