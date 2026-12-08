<?php

namespace Modules\Pacientes\Services\Exportacao;

use Modules\Pacientes\Models\Paciente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Shared\Contracts\PersonalDataExporter;

/** Fichas do utente e dos dependentes na exportação de dados pessoais. */
class FichasExporter implements PersonalDataExporter
{
    public function __construct(private readonly PacienteRepositoryInterface $pacientes) {}

    public function section(): string
    {
        return 'fichas_de_paciente';
    }

    public function export(string $userId): array
    {
        return $this->pacientes->todasDaConta($userId)->map(fn (Paciente $p) => [
            'processo' => $p->processo,
            'nome' => $p->nome,
            'titular' => $p->titular_id === null,
            'parentesco' => $p->parentesco,
            'bi' => $p->bi,
            'data_nascimento' => $p->data_nascimento?->toDateString(),
            'sexo' => $p->sexo,
            'telefone' => $p->telefone,
            'email' => $p->email,
            'convenio' => $p->convenio,
            'arquivada' => $p->trashed(),
        ])->values()->all();
    }
}
