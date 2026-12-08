<?php

namespace Modules\Marcacoes\Http\Controllers\Utente;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Marcacoes\Http\Requests\Utente\CancelarMinhaMarcacaoRequest;
use Modules\Marcacoes\Http\Requests\Utente\ListarMinhasMarcacoesRequest;
use Modules\Marcacoes\Http\Requests\Utente\MarcarRequest;
use Modules\Marcacoes\Http\Requests\Utente\ReagendarMinhaMarcacaoRequest;
use Modules\Marcacoes\Http\Requests\Utente\VerMinhaMarcacaoRequest;
use Modules\Marcacoes\Http\Resources\MarcacaoResource;
use Modules\Marcacoes\Services\MarcacaoUtenteService;
use Modules\Shared\Http\Controllers\Controller;

class MinhasMarcacoesController extends Controller
{
    public function __construct(private readonly MarcacaoUtenteService $marcacoes) {}

    public function index(ListarMinhasMarcacoesRequest $request): AnonymousResourceCollection
    {
        return MarcacaoResource::collection($this->marcacoes->listar($request->userId(), $request->tipo(), $request->perPage()));
    }

    public function resumo(VerMinhaMarcacaoRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->marcacoes->resumo($request->userId())]);
    }

    public function show(VerMinhaMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->mostrar($request->userId(), $marcacao));
    }

    public function store(MarcarRequest $request): JsonResponse
    {
        return (new MarcacaoResource($this->marcacoes->marcar($request->userId(), $request->toDto())))->response()->setStatusCode(201);
    }

    public function cancelar(CancelarMinhaMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->cancelar($request->userId(), $marcacao, $request->motivo()));
    }

    public function reagendar(ReagendarMinhaMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->reagendar($request->userId(), $marcacao, $request->inicio()));
    }
}
