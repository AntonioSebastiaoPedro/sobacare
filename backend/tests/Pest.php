<?php

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

require_once __DIR__.'/Support/helpers.php';

/*
| Os testes de cada módulo vivem em modules/<Modulo>/Tests e usam a BD sobacare_test (Postgres).
| Os testes de arquitectura (tests/Arch) arrancam a aplicação para lerem as rotas.
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('../modules/*/Tests');

pest()->extend(TestCase::class)->in('Arch');

/** Cabeçalhos de um pedido vindo do Next (domínio stateful do Sanctum: sessão por cookie). */
function spa(): array
{
    return ['Referer' => 'http://localhost:31300', 'Accept' => 'application/json'];
}
