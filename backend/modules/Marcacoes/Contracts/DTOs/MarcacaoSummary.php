<?php

namespace Modules\Marcacoes\Contracts\DTOs;

use Modules\Shared\DTOs\Dto;

/**
 * Marcação com tudo o que é preciso para a mostrar ou notificar (nomes vindos dos outros módulos).
 * Viaja nos eventos de domínio e na fila: só tipos simples (datas em ISO-8601, hora de Luanda).
 */
readonly class MarcacaoSummary extends Dto
{
    public function __construct(
        public string $id,
        public string $codigo,
        public string $estado,
        public string $canal,
        public string $modalidade,
        public string $inicio,
        public string $fim,
        public string $instituicaoId,
        public string $instituicaoNome,
        public ?string $unidadeId,
        public ?string $unidadeNome,
        public ?string $unidadeEndereco,
        public string $medicoId,
        public string $medicoNome,
        public string $especialidadeId,
        public string $especialidadeNome,
        public ?string $gabinete,
        public string $pacienteId,
        public string $pacienteNome,
        public ?string $pacienteProcesso,
        public ?string $pacienteTelefone,
        public ?string $pacienteEmail,
        /** Conta que recebe as notificações e o tempo real (o utente ou o titular do dependente). */
        public ?string $contaUserId,
        public ?string $observacoes,
        public ?string $motivoCancelamento,
        public ?string $canceladaPor,
        public ?string $reagendadaDeId,
        public string $criadaEm,
        /** Pendente: até quando a instituição pode confirmar (depois fica confirmada sozinha). */
        public ?string $confirmarAte = null,
    ) {}
}
