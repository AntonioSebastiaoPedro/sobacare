<?php

namespace Modules\Notificacoes\Services\Canais;

use Modules\Notificacoes\DTOs\Mensagem;

/** Um canal de envio (secção 7.4: WhatsApp primário, SMS de reserva, e-mail complementar). */
interface Canal
{
    public function nome(): string;

    public function enviar(string $destino, Mensagem $mensagem): void;
}
