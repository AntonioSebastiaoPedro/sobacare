<?php

use Modules\Agenda\Services\FeriadosNacionais;

it('calcula os feriados nacionais de 2026 com as pontes da Lei n.º 11/18', function () {
    $feriados = (new FeriadosNacionais)->doAno(2026);

    expect($feriados)->toHaveCount(15)
        ->and($feriados['2026-01-01'])->toBe('Dia do Ano Novo')
        ->and($feriados['2026-01-02'])->toBe('Dia do Ano Novo (ponte)')       // quinta → sexta
        ->and($feriados['2026-02-17'])->toBe('Dia do Carnaval')              // Páscoa a 5/4
        ->and($feriados['2026-02-16'])->toBe('Dia do Carnaval (ponte)')      // terça → segunda
        ->and($feriados['2026-04-03'])->toBe('Sexta-Feira Santa')
        ->and($feriados['2026-09-18'])->toBe('Dia do Fundador da Nação e do Herói Nacional (ponte)')
        ->and($feriados['2026-11-11'])->toBe('Dia da Independência Nacional')
        ->and($feriados)->not->toHaveKey('2026-03-09'); // 8/3 é domingo: sem ponte
});

it('acerta a Páscoa noutros anos', function () {
    $feriados = (new FeriadosNacionais)->doAno(2027);

    // Páscoa a 28/3/2027: Sexta-Feira Santa a 26/3 e Carnaval a 9/2.
    expect($feriados['2027-03-26'])->toBe('Sexta-Feira Santa')
        ->and($feriados['2027-02-09'])->toBe('Dia do Carnaval');
});
