<?php

namespace Modules\Marcacoes\Http\Controllers\Utente;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Modules\Marcacoes\Http\Requests\Utente\InscreverListaEsperaRequest;
use Modules\Marcacoes\Http\Requests\Utente\MinhaListaEsperaRequest;
use Modules\Marcacoes\Http\Resources\EntradaEsperaResource;
use Modules\Marcacoes\Services\ListaEsperaService;
use Modules\Shared\Http\Controllers\Controller;

class ListaEsperaController extends Controller
{
    public function __construct(private readonly ListaEsperaService $lista) {}

    public function index(MinhaListaEsperaRequest $request): AnonymousResourceCollection
    {
        return EntradaEsperaResource::collection($this->lista->listar($request->userId()));
    }

    public function store(InscreverListaEsperaRequest $request): JsonResponse
    {
        return (new EntradaEsperaResource($this->lista->inscrever($request->userId(), $request->toDto())))->response()->setStatusCode(201);
    }

    public function destroy(MinhaListaEsperaRequest $request, string $entrada): Response
    {
        $this->lista->sair($request->userId(), $entrada);

        return response()->noContent();
    }
}
