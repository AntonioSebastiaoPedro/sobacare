<?php

namespace Modules\Marcacoes\Console;

use Illuminate\Console\Command;
use Modules\Marcacoes\Services\ConfirmacaoAutomaticaService;

class ConfirmarExpiradasCommand extends Command
{
    protected $signature = 'marcacoes:confirmar-expiradas';

    protected $description = 'Confirma as marcações do portal que a instituição não confirmou dentro do prazo';

    public function handle(ConfirmacaoAutomaticaService $confirmacoes): int
    {
        $this->components->info($confirmacoes->confirmarExpiradas().' marcação(ões) confirmada(s) por fim de prazo.');

        return self::SUCCESS;
    }
}
