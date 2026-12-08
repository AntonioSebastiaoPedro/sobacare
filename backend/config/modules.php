<?php

/*
|--------------------------------------------------------------------------
| Módulos da SobaCare (monólito modular)
|--------------------------------------------------------------------------
|
| Cada módulo vive em modules/<Nome> e é registado pelo seu ServiceProvider
| (Modules\<Nome>\Providers\<Nome>ServiceProvider). A ordem importa: o Shared
| é o núcleo e vem primeiro. Ver docs/modulos.md.
|
*/

return [
    'enabled' => [
        'Shared',
        'Identidade',
        'Instituicoes',
        'CorpoClinico',
        'Agenda',
        'Pacientes',
        'Marcacoes',
        'Notificacoes',
        'Suporte',
        'Relatorios',
        'Auditoria',
    ],

    /*
    | Portais da API: cada módulo pode ter um ficheiro Routes/<portal>.php.
    | O prefixo e os middlewares são aplicados aqui, de forma igual para todos os módulos.
    */
    'portals' => [
        'public' => ['prefix' => 'api/v1', 'middleware' => ['api']],
        'utente' => ['prefix' => 'api/v1/utente', 'middleware' => ['api', 'auth:sanctum', 'account.active', 'role:utente']],
        'instituicao' => ['prefix' => 'api/v1/instituicao', 'middleware' => ['api', 'auth:sanctum', 'account.active', 'role:staff', 'tenant']],
        'admin' => ['prefix' => 'api/v1/admin', 'middleware' => ['api', 'auth:sanctum', 'account.active', 'role:super_admin']],
    ],
];
