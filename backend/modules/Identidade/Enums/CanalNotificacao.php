<?php

namespace Modules\Identidade\Enums;

/** Canais de notificação (secção 7.4 do modelo de negócio), por ordem de prioridade. */
enum CanalNotificacao: string
{
    case WhatsApp = 'whatsapp';
    case Sms = 'sms';
    case Email = 'email';

    /** @return array<string, bool> */
    public static function defaults(): array
    {
        return ['whatsapp' => true, 'sms' => true, 'email' => true];
    }
}
