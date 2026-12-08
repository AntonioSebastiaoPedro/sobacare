<?php

namespace Modules\Identidade\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** O utilizador mudou o nome ou os contactos (a ficha de paciente acompanha). */
class PerfilActualizado
{
    use Dispatchable;

    public function __construct(
        public readonly string $userId,
        public readonly string $nome,
        public readonly string $email,
        public readonly ?string $telefone,
    ) {}
}
