<?php

namespace Modules\Identidade\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Um utente criou conta. O módulo Pacientes cria a ficha (processo SOBA-xxxx) com estes dados.
 */
class UtenteRegistado
{
    use Dispatchable;

    public function __construct(
        public readonly string $userId,
        public readonly string $nome,
        public readonly string $email,
        public readonly ?string $telefone,
        public readonly ?string $bi,
        public readonly ?string $dataNascimento,
        public readonly ?string $sexo,
    ) {}
}
