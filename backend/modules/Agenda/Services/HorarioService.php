<?php

namespace Modules\Agenda\Services;

use Illuminate\Support\Collection;
use Modules\Agenda\DTOs\HorarioData;
use Modules\Agenda\Enums\ModalidadeHorario;
use Modules\Agenda\Models\Horario;
use Modules\Agenda\Repositories\Contracts\HorarioRepositoryInterface;
use Modules\Instituicoes\Contracts\InstituicaoDirectory;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/** Horários semanais (escalas) dos médicos da instituição do contexto. */
class HorarioService
{
    public function __construct(
        private readonly HorarioRepositoryInterface $horarios,
        private readonly MedicoDaInstituicao $medicos,
        private readonly InstituicaoDirectory $instituicoes,
        private readonly TenantContext $tenant,
    ) {}

    /** @return Collection<int, Horario> */
    public function listar(?string $medicoId): Collection
    {
        return $this->horarios->listar($medicoId);
    }

    public function criar(HorarioData $dados): Horario
    {
        /** @var Horario */
        return $this->horarios->create($this->validar($dados, null));
    }

    public function actualizar(string $id, HorarioData $dados): Horario
    {
        $horario = $this->horarios->findOrFail($id);

        /** @var Horario */
        return $this->horarios->update($horario, $this->validar($dados, $horario->id));
    }

    public function remover(string $id): void
    {
        $this->horarios->delete($this->horarios->findOrFail($id));
    }

    /** @return array<string, mixed> atributos prontos a gravar */
    private function validar(HorarioData $dados, ?string $horarioId): array
    {
        $medico = $this->medicos->obter($dados->medicoId);

        if ($dados->modalidade !== ModalidadeHorario::Presencial && ! $medico->aceitaTeleconsulta) {
            throw new DomainException('Este médico não faz teleconsultas. Active a teleconsulta na ficha do médico.');
        }

        $unidadeId = $dados->unidadeId ?? $medico->unidadeId;
        if ($dados->modalidade !== ModalidadeHorario::Teleconsulta && $unidadeId === null) {
            throw new DomainException('Indique a unidade onde o médico atende presencialmente.');
        }
        if ($unidadeId !== null && ! $this->instituicoes->unidadePertence($this->tenant->requireInstituicaoId(), $unidadeId)) {
            throw new DomainException('A unidade escolhida não pertence à instituição.');
        }

        if ($dados->activo && $this->horarios->sobrepoe($medico->id, $dados->diaSemana, $dados->horaInicio, $dados->horaFim, $horarioId)) {
            throw new DomainException('Este horário sobrepõe-se a outro turno do mesmo médico nesse dia.', 409);
        }

        return [
            'medico_id' => $medico->id,
            'unidade_id' => $unidadeId,
            'dia_semana' => $dados->diaSemana,
            'hora_inicio' => $dados->horaInicio,
            'hora_fim' => $dados->horaFim,
            'duracao_slot_min' => $dados->duracaoSlotMin,
            'modalidade' => $dados->modalidade,
            'valido_de' => $dados->validoDe,
            'valido_ate' => $dados->validoAte,
            'activo' => $dados->activo,
        ];
    }
}
