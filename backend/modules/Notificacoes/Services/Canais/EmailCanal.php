<?php

namespace Modules\Notificacoes\Services\Canais;

use Illuminate\Contracts\Mail\Mailer;
use Modules\Notificacoes\DTOs\Mensagem;
use Modules\Notificacoes\Mail\NotificacaoMail;

class EmailCanal implements Canal
{
    public function __construct(private readonly Mailer $mailer) {}

    public function nome(): string
    {
        return 'email';
    }

    public function enviar(string $destino, Mensagem $mensagem): void
    {
        $this->mailer->to($destino)->send(new NotificacaoMail($mensagem));
    }
}
