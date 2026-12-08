<?php

namespace Modules\Instituicoes\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Um utilizador passou a fazer parte da equipa de uma instituição. */
class MembroAdicionado
{
    use Dispatchable;

    public function __construct(public readonly string $instituicaoId, public readonly string $userId, public readonly string $papel, public readonly bool $contaNova) {}
}
