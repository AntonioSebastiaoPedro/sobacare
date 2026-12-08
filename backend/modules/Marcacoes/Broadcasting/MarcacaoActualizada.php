<?php

namespace Modules\Marcacoes\Broadcasting;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Modules\Marcacoes\Contracts\DTOs\MarcacaoSummary;

/**
 * Aviso em tempo real (Reverb): a recepção da instituição e o utente vêem a marcação mudar sem recarregar.
 * Canais autorizados pelos módulos donos: instituicao.{id} (Instituicoes) e utilizador.{id} (Identidade).
 */
class MarcacaoActualizada implements ShouldBroadcast
{
    public function __construct(
        public readonly MarcacaoSummary $marcacao,
        public readonly string $accao,
    ) {}

    /** @return list<PrivateChannel> */
    public function broadcastOn(): array
    {
        $canais = [new PrivateChannel('instituicao.'.$this->marcacao->instituicaoId)];
        if ($this->marcacao->contaUserId !== null) {
            $canais[] = new PrivateChannel('utilizador.'.$this->marcacao->contaUserId);
        }

        return $canais;
    }

    public function broadcastAs(): string
    {
        return 'marcacao.actualizada';
    }

    /** @return array<string, mixed> só o necessário para o aviso; o detalhe vem da API */
    public function broadcastWith(): array
    {
        return [
            'accao' => $this->accao,
            'id' => $this->marcacao->id,
            'codigo' => $this->marcacao->codigo,
            'estado' => $this->marcacao->estado,
            'inicio' => $this->marcacao->inicio,
            'medico' => $this->marcacao->medicoNome,
            'paciente' => $this->marcacao->pacienteNome,
            'unidade_id' => $this->marcacao->unidadeId,
        ];
    }
}
