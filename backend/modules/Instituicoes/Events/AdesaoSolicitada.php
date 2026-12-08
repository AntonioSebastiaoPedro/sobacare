<?php

namespace Modules\Instituicoes\Events;

use Illuminate\Foundation\Events\Dispatchable;

/** Uma instituição pediu adesão à plataforma (aguarda aprovação do super-admin). */
class AdesaoSolicitada
{
    use Dispatchable;

    public function __construct(public readonly string $instituicaoId, public readonly string $responsavelId) {}
}
