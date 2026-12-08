<?php

namespace Modules\Suporte\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Shared\Exceptions\DomainException;
use Modules\Suporte\DTOs\FiltroTicketsData;
use Modules\Suporte\DTOs\NovoTicketData;
use Modules\Suporte\DTOs\TicketComAutores;
use Modules\Suporte\Enums\EstadoTicket;
use Modules\Suporte\Events\TicketRespondido;
use Modules\Suporte\Models\Ticket;
use Modules\Suporte\Repositories\Contracts\TicketRepositoryInterface;

/** Tickets de suporte: abertos por utentes e equipas das instituições, respondidos pela equipa SobaCare. */
class SuporteService
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly UserDirectory $users,
    ) {}

    // ---------- Quem pede ajuda ----------

    /** @return LengthAwarePaginator<int, Ticket> */
    public function meus(string $userId, ?int $perPage): LengthAwarePaginator
    {
        return $this->tickets->paginate(new FiltroTicketsData(autorId: $userId, perPage: $perPage));
    }

    public function abrir(string $userId, string $papel, NovoTicketData $dados): TicketComAutores
    {
        $ticket = DB::transaction(function () use ($userId, $papel, $dados) {
            /** @var Ticket $ticket */
            $ticket = $this->tickets->create([
                'codigo' => $this->novoCodigo(),
                'autor_id' => $userId,
                'origem' => $papel === 'utente' ? 'utente' : 'instituicao',
                'assunto' => $dados->assunto,
                'categoria' => $dados->categoria,
                'estado' => EstadoTicket::Aberto,
                'ultima_mensagem_em' => now(),
            ]);
            $this->tickets->adicionarMensagem($ticket, $userId, false, $dados->mensagem);

            return $ticket;
        });

        return $this->detalhe($ticket->id);
    }

    public function meu(string $userId, string $id): TicketComAutores
    {
        $detalhe = $this->detalhe($id);
        if ($detalhe->ticket->autor_id !== $userId) {
            throw new DomainException('Ticket não encontrado.', 404);
        }

        return $detalhe;
    }

    /** Responder reabre um ticket resolvido; um ticket fechado não aceita mensagens. */
    public function responderComoAutor(string $userId, string $id, string $corpo): TicketComAutores
    {
        $ticket = $this->meu($userId, $id)->ticket;
        if ($ticket->estado === EstadoTicket::Fechado) {
            throw new DomainException('Este ticket está fechado. Abra um novo pedido de suporte.', 409);
        }

        $this->tickets->adicionarMensagem($ticket, $userId, false, $corpo);
        $this->tickets->update($ticket, ['estado' => EstadoTicket::Aberto, 'ultima_mensagem_em' => now()]);

        return $this->detalhe($id);
    }

    // ---------- Equipa SobaCare ----------

    /** @return LengthAwarePaginator<int, Ticket> */
    public function todos(FiltroTicketsData $filtro): LengthAwarePaginator
    {
        return $this->tickets->paginate($filtro);
    }

    /** @return array<string, int> */
    public function contagens(): array
    {
        $porEstado = $this->tickets->contagemPorEstado();
        $contagens = ['todos' => array_sum($porEstado)];
        foreach (EstadoTicket::cases() as $estado) {
            $contagens[$estado->value] = $porEstado[$estado->value] ?? 0;
        }

        return $contagens;
    }

    public function responderComoSuporte(string $adminId, string $id, string $corpo, ?EstadoTicket $novoEstado): TicketComAutores
    {
        $ticket = $this->detalhe($id)->ticket;

        $this->tickets->adicionarMensagem($ticket, $adminId, true, $corpo);
        $this->tickets->update($ticket, ['estado' => $novoEstado ?? EstadoTicket::EmAnalise, 'ultima_mensagem_em' => now()]);
        TicketRespondido::dispatch($ticket->id, $ticket->codigo, $ticket->assunto, $ticket->autor_id, $corpo);

        return $this->detalhe($id);
    }

    public function alterarEstado(string $id, EstadoTicket $estado): TicketComAutores
    {
        $this->tickets->update($this->detalhe($id)->ticket, ['estado' => $estado]);

        return $this->detalhe($id);
    }

    public function detalhe(string $id): TicketComAutores
    {
        $ticket = $this->tickets->comMensagens($id) ?? throw new DomainException('Ticket não encontrado.', 404);
        $ids = [$ticket->autor_id, ...$ticket->mensagens->pluck('autor_id')->all()];

        return new TicketComAutores($ticket, $this->users->findMany(array_values(array_unique($ids))));
    }

    private function novoCodigo(): string
    {
        do {
            $codigo = 'TKT-'.random_int(1000, 99999);
        } while ($this->tickets->codigoExiste($codigo));

        return $codigo;
    }
}
