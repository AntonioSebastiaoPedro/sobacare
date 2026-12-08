<?php

namespace Modules\Relatorios\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Modules\Relatorios\Http\Requests\Admin\DashboardRequest;
use Modules\Relatorios\Http\Requests\Admin\ExportarRedeRequest;
use Modules\Relatorios\Services\DashboardGlobalService;
use Modules\Relatorios\Services\ExportacaoService;
use Modules\Shared\Http\Controllers\Controller;

class RelatoriosAdminController extends Controller
{
    public function __construct(
        private readonly DashboardGlobalService $dashboard,
        private readonly ExportacaoService $exportacao,
    ) {}

    public function dashboard(DashboardRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->dashboard->resumo()]);
    }

    public function consultas(ExportarRedeRequest $request): Response
    {
        return $this->ficheiro($this->exportacao->consultasDaRede($request->periodo()), 'consultas-rede');
    }

    public function instituicoes(ExportarRedeRequest $request): Response
    {
        return $this->ficheiro($this->exportacao->instituicoes($request->periodo()), 'instituicoes');
    }

    private function ficheiro(string $csv, string $nome): Response
    {
        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="sobacare-'.$nome.'-'.now()->format('Y-m-d').'.csv"',
        ]);
    }
}
