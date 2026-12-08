<?php

namespace Modules\Marcacoes\Services;

use Carbon\CarbonImmutable;
use Modules\Marcacoes\Models\Marcacao;

/**
 * Até quando a instituição pode confirmar uma marcação pendente: o que vier primeiro entre as horas que ela
 * definiu desde o pedido e o limite de alterações antes da consulta (MARCACOES_PRAZO_ALTERACAO_HORAS).
 */
class PrazoConfirmacao
{
    public static function limite(Marcacao $marcacao, int $prazoHoras): CarbonImmutable
    {
        $peloPedido = CarbonImmutable::parse($marcacao->created_at ?? now())->addHours($prazoHoras);
        $antesDaConsulta = CarbonImmutable::parse($marcacao->inicio)->subHours((int) config('sobacare.marcacoes.prazo_alteracao_horas', 2));

        return $peloPedido->min($antesDaConsulta);
    }
}
