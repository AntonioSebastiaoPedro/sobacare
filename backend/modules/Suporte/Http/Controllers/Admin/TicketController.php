<?php

namespace Modules\Suporte\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Shared\Http\Controllers\Controller;
use Modules\Suporte\Http\Requests\Admin\ListarTicketsRequest;
use Modules\Suporte\Http\Requests\Admin\ResponderComoSuporteRequest;
use Modules\Suporte\Http\Resources\TicketDetalheResource;
use Modules\Suporte\Http\Resources\TicketResource;
use Modules\Suporte\Services\SuporteService;

class TicketController extends Controller
{
    public function __construct(private readonly SuporteService $suporte) {}

    public function index(ListarTicketsRequest $request): AnonymousResourceCollection
    {
        return TicketResource::collection($this->suporte->todos($request->toDto()));
    }

    public function contagens(ListarTicketsRequest $request): JsonResponse
    {
        return response()->json(['data' => $this->suporte->contagens()]);
    }

    public function show(ListarTicketsRequest $request, string $ticket): TicketDetalheResource
    {
        return new TicketDetalheResource($this->suporte->detalhe($ticket));
    }

    public function responder(ResponderComoSuporteRequest $request, string $ticket): TicketDetalheResource
    {
        return new TicketDetalheResource($this->suporte->responderComoSuporte($request->adminId(), $ticket, $request->mensagem(), $request->estado()));
    }

    public function estado(ResponderComoSuporteRequest $request, string $ticket): TicketDetalheResource
    {
        return new TicketDetalheResource($this->suporte->alterarEstado($ticket, $request->novoEstado()));
    }
}
