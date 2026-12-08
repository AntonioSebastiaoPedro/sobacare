<?php

namespace Modules\Notificacoes\Enums;

enum TipoNotificacao: string
{
    case PedidoRecebido = 'pedido_recebido';
    case ConsultaMarcada = 'consulta_marcada';
    case ConsultaConfirmada = 'consulta_confirmada';
    case ConsultaCancelada = 'consulta_cancelada';
    case ConsultaReagendada = 'consulta_reagendada';
    case Lembrete = 'lembrete';
    case MedicoAusente = 'medico_ausente';
    case InstituicaoEncerrada = 'instituicao_encerrada';
    case VagaLibertada = 'vaga_libertada';
}
