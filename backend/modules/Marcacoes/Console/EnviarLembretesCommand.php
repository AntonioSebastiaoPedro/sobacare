<?php

namespace Modules\Marcacoes\Console;

use Illuminate\Console\Command;
use Modules\Marcacoes\Services\LembretesService;

class EnviarLembretesCommand extends Command
{
    protected $signature = 'marcacoes:lembretes';

    protected $description = 'Envia os lembretes das consultas que começam nas próximas horas (APPOINTMENT_REMINDER_HOURS)';

    public function handle(LembretesService $lembretes): int
    {
        $this->components->info($lembretes->enviarDevidos().' lembrete(s) disparado(s).');

        return self::SUCCESS;
    }
}
