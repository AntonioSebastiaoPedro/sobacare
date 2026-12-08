<?php

namespace Modules\Notificacoes\Services\Canais;

use Illuminate\Support\Facades\Log;
use Modules\Notificacoes\DTOs\Mensagem;
use RuntimeException;

/**
 * WhatsApp Business e SMS. No MVP o driver é "log" (a mensagem fica no log da aplicação); o fornecedor real
 * (ex.: WhatsApp Cloud API, gateway Unitel/Africell) entra como novo driver sem mexer em quem envia.
 */
class MensagemCurtaCanal implements Canal
{
    public function __construct(
        private readonly string $canal,
        private readonly string $driver,
    ) {}

    public function nome(): string
    {
        return $this->canal;
    }

    public function enviar(string $destino, Mensagem $mensagem): void
    {
        match ($this->driver) {
            'log' => Log::info("[{$this->canal}] para {$destino}: {$mensagem->textoCurto}"),
            default => throw new RuntimeException("Driver de {$this->canal} desconhecido: {$this->driver}"),
        };
    }
}
