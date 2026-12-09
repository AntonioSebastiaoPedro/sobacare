<?php

namespace Modules\Pacientes\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Pacientes\Http\Requests\Instituicao\CorrigirPacienteRequest;
use Modules\Pacientes\Http\Requests\Instituicao\FundirPacientesRequest;
use Modules\Pacientes\Http\Requests\Instituicao\ImportarPacientesRequest;
use Modules\Pacientes\Http\Requests\Instituicao\ListarPacientesRequest;
use Modules\Pacientes\Http\Requests\Instituicao\RegistarPacienteRequest;
use Modules\Pacientes\Http\Requests\Instituicao\SugestoesDuplicadosRequest;
use Modules\Pacientes\Http\Requests\Instituicao\VerPacienteRequest;
use Modules\Pacientes\Http\Resources\PacienteResource;
use Modules\Pacientes\Http\Resources\ParDuplicadoResource;
use Modules\Pacientes\Services\FusaoService;
use Modules\Pacientes\Services\ImportacaoService;
use Modules\Pacientes\Services\PacienteService;
use Modules\Shared\Http\Controllers\Controller;

class PacienteController extends Controller
{
    public function __construct(
        private readonly PacienteService $pacientes,
        private readonly FusaoService $fusao,
        private readonly ImportacaoService $importacao,
    ) {}

    public function importar(ImportarPacientesRequest $request): JsonResponse
    {
        $r = $this->importacao->importar($request->conteudo(), $request->confirmar());

        return response()->json(['data' => [
            'simulacao' => $r->simulacao, 'total' => $r->total, 'novas' => $r->novas, 'ligadas' => $r->ligadas,
            'existentes' => $r->existentes, 'erros' => $r->erros, 'linhas' => $r->linhas,
        ]]);
    }

    public function duplicados(SugestoesDuplicadosRequest $request): AnonymousResourceCollection
    {
        return ParDuplicadoResource::collection($this->fusao->sugestoes());
    }

    public function fundir(FundirPacientesRequest $request): PacienteResource
    {
        return new PacienteResource($this->fusao->fundir($request->toDto()));
    }

    public function index(ListarPacientesRequest $request): AnonymousResourceCollection
    {
        return PacienteResource::collection($this->pacientes->daInstituicao($request->pesquisa(), $request->perPage()));
    }

    public function estatisticas(VerPacienteRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->pacientes->estatisticas()]);
    }

    public function show(VerPacienteRequest $request, string $paciente): PacienteResource
    {
        return new PacienteResource($this->pacientes->fichaNaInstituicao($paciente));
    }

    public function update(CorrigirPacienteRequest $request, string $paciente): PacienteResource
    {
        return new PacienteResource($this->pacientes->corrigirNaRecepcao($paciente, $request->toDto()));
    }

    public function store(RegistarPacienteRequest $request): JsonResponse
    {
        return (new PacienteResource($this->pacientes->registarNaRecepcao($request->toDto())))->response()->setStatusCode(201);
    }
}
