<?php

namespace Modules\Instituicoes\Http\Controllers\Publico;

use Illuminate\Http\JsonResponse;
use Modules\Instituicoes\Http\Requests\Publico\AdesaoRequest;
use Modules\Instituicoes\Http\Resources\InstituicaoResource;
use Modules\Instituicoes\Services\AdesaoService;
use Modules\Shared\Http\Controllers\Controller;

class AdesaoController extends Controller
{
    public function __construct(private readonly AdesaoService $adesao) {}

    public function store(AdesaoRequest $request): JsonResponse
    {
        $instituicao = $this->adesao->solicitar($request->instituicaoData(), $request->responsavelData());

        return (new InstituicaoResource($instituicao))
            ->additional(['message' => 'Pedido de adesão recebido. A equipa SobaCare vai analisá-lo e contactar o responsável.'])
            ->response()
            ->setStatusCode(201);
    }
}
