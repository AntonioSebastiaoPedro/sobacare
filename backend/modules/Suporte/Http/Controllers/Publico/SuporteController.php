<?php

namespace Modules\Suporte\Http\Controllers\Publico;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Shared\Http\Controllers\Controller;
use Modules\Suporte\Http\Requests\Publico\AbrirTicketRequest;
use Modules\Suporte\Http\Requests\Publico\FaqsRequest;
use Modules\Suporte\Http\Requests\Publico\MeusTicketsRequest;
use Modules\Suporte\Http\Requests\Publico\ResponderTicketRequest;
use Modules\Suporte\Http\Resources\TicketDetalheResource;
use Modules\Suporte\Http\Resources\TicketResource;
use Modules\Suporte\Services\FaqService;
use Modules\Suporte\Services\SuporteService;

class SuporteController extends Controller
{
    public function __construct(
        private readonly SuporteService $suporte,
        private readonly FaqService $faqs,
    ) {}

    public function faqs(FaqsRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->faqs->listar($request->publico())]);
    }

    public function index(MeusTicketsRequest $request): AnonymousResourceCollection
    {
        return TicketResource::collection($this->suporte->meus($request->userId(), $request->perPage()));
    }

    public function store(AbrirTicketRequest $request): JsonResponse
    {
        return (new TicketDetalheResource($this->suporte->abrir($request->userId(), $request->papel(), $request->toDto())))->response()->setStatusCode(201);
    }

    public function show(MeusTicketsRequest $request, string $ticket): TicketDetalheResource
    {
        return new TicketDetalheResource($this->suporte->meu($request->userId(), $ticket));
    }

    public function responder(ResponderTicketRequest $request, string $ticket): TicketDetalheResource
    {
        return new TicketDetalheResource($this->suporte->responderComoAutor($request->userId(), $ticket, $request->mensagem()));
    }
}
