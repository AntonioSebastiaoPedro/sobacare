<?php

namespace Modules\Agenda\Contracts;

use Carbon\CarbonImmutable;
use Modules\Agenda\Contracts\DTOs\Vaga;

/**
 * Fonte das vagas de um médico. No Modo Standalone é a agenda nativa da SobaCare (NativeAgendaProvider);
 * no modo de integração (secção 8 do modelo de negócio) será uma implementação que consulta o sistema
 * interno da instituição pela API, sem mudar quem usa este contrato.
 */
interface AgendaProvider
{
    /** @return list<Vaga> vagas livres entre $de e $ate (inclusive), por ordem cronológica */
    public function vagas(string $medicoId, CarbonImmutable $de, CarbonImmutable $ate, ?string $modalidade = null): array;

    /** A vaga que começa exactamente em $inicio, se estiver livre para a modalidade pedida. */
    public function vagaEm(string $medicoId, CarbonImmutable $inicio, string $modalidade): ?Vaga;
}
