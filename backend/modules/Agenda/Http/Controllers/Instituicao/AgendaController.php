<?php

namespace Modules\Agenda\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Modules\Agenda\Http\Requests\Instituicao\CriarBloqueioRequest;
use Modules\Agenda\Http\Requests\Instituicao\GuardarHorarioRequest;
use Modules\Agenda\Http\Requests\Instituicao\ListarHorariosRequest;
use Modules\Agenda\Http\Requests\Instituicao\RemoverAgendaRequest;
use Modules\Agenda\Http\Requests\Instituicao\VagasInstituicaoRequest;
use Modules\Agenda\Http\Resources\BloqueioResource;
use Modules\Agenda\Http\Resources\HorarioResource;
use Modules\Agenda\Http\Resources\VagaResource;
use Modules\Agenda\Services\BloqueioService;
use Modules\Agenda\Services\HorarioService;
use Modules\Agenda\Services\VagasService;
use Modules\Shared\Http\Controllers\Controller;

class AgendaController extends Controller
{
    public function __construct(
        private readonly HorarioService $horarios,
        private readonly BloqueioService $bloqueios,
        private readonly VagasService $vagas,
    ) {}

    public function horarios(ListarHorariosRequest $request): AnonymousResourceCollection
    {
        return HorarioResource::collection($this->horarios->listar($request->medicoId()));
    }

    public function criarHorario(GuardarHorarioRequest $request): JsonResponse
    {
        return (new HorarioResource($this->horarios->criar($request->toDto())))->response()->setStatusCode(201);
    }

    public function actualizarHorario(GuardarHorarioRequest $request, string $horario): HorarioResource
    {
        return new HorarioResource($this->horarios->actualizar($horario, $request->toDto()));
    }

    public function removerHorario(RemoverAgendaRequest $request, string $horario): Response
    {
        $this->horarios->remover($horario);

        return response()->noContent();
    }

    public function bloqueios(ListarHorariosRequest $request): AnonymousResourceCollection
    {
        return BloqueioResource::collection($this->bloqueios->listar($request->medicoId()));
    }

    public function criarBloqueio(CriarBloqueioRequest $request): JsonResponse
    {
        return (new BloqueioResource($this->bloqueios->criar($request->toDto())))->response()->setStatusCode(201);
    }

    public function removerBloqueio(RemoverAgendaRequest $request, string $bloqueio): Response
    {
        $this->bloqueios->remover($bloqueio);

        return response()->noContent();
    }

    public function vagas(VagasInstituicaoRequest $request): AnonymousResourceCollection
    {
        return VagaResource::collection($this->vagas->daInstituicao($request->medicoId(), $request->periodo()));
    }
}
