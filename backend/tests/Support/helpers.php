<?php

use Modules\Identidade\Models\User;
use Modules\Instituicoes\Enums\PapelMembro;
use Modules\Instituicoes\Models\Instituicao;
use Modules\Instituicoes\Models\Membro;

/*
| Ajudas partilhadas pelos testes dos módulos (montam cenários com dados de vários módulos;
| o código de produção continua a falar entre módulos só por contratos).
*/

/** Cria um membro da equipa (staff) de uma instituição. */
function staff(Instituicao $instituicao, PapelMembro $papel = PapelMembro::Admin): User
{
    $user = User::factory()->staff()->create();
    Membro::query()->create(['instituicao_id' => $instituicao->id, 'user_id' => $user->id, 'papel' => $papel]);

    return $user;
}
