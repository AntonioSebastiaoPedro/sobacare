<?php

namespace Modules\Shared\Http\Controllers;

/**
 * Base dos controllers dos módulos. Os controllers são finos: recebem uma FormRequest (obrigatória),
 * passam o DTO ao Service e devolvem um Resource. Sem consultas nem validação aqui
 * (verificado pelos testes em tests/Arch).
 */
abstract class Controller {}
