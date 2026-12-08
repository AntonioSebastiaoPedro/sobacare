<?php

namespace Modules\Pacientes\Http\Controllers\Utente;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Pacientes\Http\Requests\Utente\ActualizarFichaRequest;
use Modules\Pacientes\Http\Requests\Utente\GuardarDependenteRequest;
use Modules\Pacientes\Http\Requests\Utente\VerFichaRequest;
use Modules\Pacientes\Http\Resources\PacienteResource;
use Modules\Pacientes\Services\FamiliaService;
use Modules\Shared\Http\Controllers\Controller;

class FamiliaController extends Controller
{
    public function __construct(private readonly FamiliaService $familia) {}

    public function ficha(VerFichaRequest $request): PacienteResource
    {
        return new PacienteResource($this->familia->ficha($request->userId()));
    }

    public function actualizarFicha(ActualizarFichaRequest $request): PacienteResource
    {
        return new PacienteResource($this->familia->actualizarFicha($request->userId(), $request->toDto()));
    }

    public function adicionar(GuardarDependenteRequest $request): JsonResponse
    {
        return (new PacienteResource($this->familia->adicionarDependente($request->userId(), $request->toDto())))->response()->setStatusCode(201);
    }

    public function actualizar(GuardarDependenteRequest $request, string $dependente): PacienteResource
    {
        return new PacienteResource($this->familia->actualizarDependente($request->userId(), $dependente, $request->toDto()));
    }

    public function remover(VerFichaRequest $request, string $dependente): Response
    {
        $this->familia->removerDependente($request->userId(), $dependente);

        return response()->noContent();
    }
}
