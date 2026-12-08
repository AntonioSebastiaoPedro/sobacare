<?php

namespace Modules\Notificacoes\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Modules\Notificacoes\DTOs\Mensagem;

class NotificacaoMail extends Mailable
{
    public function __construct(public readonly Mensagem $mensagem) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->mensagem->assunto);
    }

    public function content(): Content
    {
        return new Content(markdown: 'notificacoes::mail.notificacao', with: ['mensagem' => $this->mensagem]);
    }
}
