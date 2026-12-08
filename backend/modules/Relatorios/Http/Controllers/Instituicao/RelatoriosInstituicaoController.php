<?php

namespace Modules\Relatorios\Http\Controllers\Instituicao;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Relatorios\Http\Requests\Instituicao\RelatorioInstituicaoRequest;
use Modules\Relatorios\Services\ExportacaoService;
use Modules\Relatorios\Services\RelatorioInstituicaoService;
use Modules\Shared\Http\Controllers\Controller;

class RelatoriosInstituicaoController extends Controller
{
    public function __construct(
        private readonly RelatorioInstituicaoService $relatorio,
        private readonly ExportacaoService $exportacao,
    ) {}

    public function resumo(RelatorioInstituicaoRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->relatorio->resumo($request->periodo())]);
    }

    public function consultas(RelatorioInstituicaoRequest $request): Response
    {
        return response($this->exportacao->consultasDaInstituicao($request->periodo()), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="consultas-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
