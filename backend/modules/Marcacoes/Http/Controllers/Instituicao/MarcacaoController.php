<?php

namespace Modules\Marcacoes\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Marcacoes\Http\Requests\Instituicao\GerirMarcacaoRequest;
use Modules\Marcacoes\Http\Requests\Instituicao\ListarMarcacoesRequest;
use Modules\Marcacoes\Http\Requests\Instituicao\MarcarNaRecepcaoRequest;
use Modules\Marcacoes\Http\Requests\Instituicao\ResumoDiaRequest;
use Modules\Marcacoes\Http\Requests\Instituicao\UltimasConsultasRequest;
use Modules\Marcacoes\Http\Requests\Instituicao\VerMarcacaoRequest;
use Modules\Marcacoes\Http\Resources\MarcacaoResource;
use Modules\Marcacoes\Services\MarcacaoInstituicaoService;
use Modules\Shared\Http\Controllers\Controller;

class MarcacaoController extends Controller
{
    public function __construct(private readonly MarcacaoInstituicaoService $marcacoes) {}

    public function index(ListarMarcacoesRequest $request): AnonymousResourceCollection
    {
        return MarcacaoResource::collection($this->marcacoes->listar($request->toDto()));
    }

    public function resumo(ResumoDiaRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->marcacoes->resumoDoDia($request->dia())]);
    }

    public function ultimas(UltimasConsultasRequest $request): JsonResponse
    {
        return response()->json(['data' => array_map(
            fn ($m) => (new MarcacaoResource($m))->resolve($request),
            $this->marcacoes->ultimasPorPaciente($request->pacienteIds()),
        )]);
    }

    public function show(VerMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->mostrar($marcacao));
    }

    public function store(MarcarNaRecepcaoRequest $request): JsonResponse
    {
        return (new MarcacaoResource($this->marcacoes->marcar($request->toDto(), $request->userId())))->response()->setStatusCode(201);
    }

    public function confirmar(GerirMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->confirmar($marcacao));
    }

    public function cancelar(GerirMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->cancelar($marcacao, $request->motivo()));
    }

    public function reagendar(GerirMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->reagendar($marcacao, $request->inicio(), $request->userId()));
    }

    public function fechar(GerirMarcacaoRequest $request, string $marcacao): MarcacaoResource
    {
        return new MarcacaoResource($this->marcacoes->fechar($marcacao, $request->resultado()));
    }
}
