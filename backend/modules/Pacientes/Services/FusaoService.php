<?php

namespace Modules\Pacientes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Pacientes\DTOs\FusaoData;
use Modules\Pacientes\DTOs\ParDuplicado;
use Modules\Pacientes\Events\FichasFundidas;
use Modules\Pacientes\Models\Paciente;
use Modules\Pacientes\Repositories\Contracts\PacienteRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;
use Modules\Shared\Tenancy\TenantContext;

/**
 * Fusão de fichas duplicadas (a mesma pessoa registada duas vezes ao balcão).
 * Só fichas sem conta e conhecidas pela instituição: as fichas dos utentes são mantidas por eles.
 * A ficha principal fica (completada com o que só o duplicado tinha, ou com os campos escolhidos);
 * as consultas, a lista de espera e as ligações às instituições passam para ela; o duplicado fica arquivado.
 */
class FusaoService
{
    /** Pares sugeridos de cada vez. */
    public const MAX_SUGESTOES = 50;

    public function __construct(
        private readonly PacienteRepositoryInterface $pacientes,
        private readonly PacienteService $servico,
        private readonly TenantContext $tenant,
    ) {}

    /** @return list<ParDuplicado> */
    public function sugestoes(): array
    {
        $pares = $this->pacientes->possiveisDuplicados($this->tenant->requireInstituicaoId(), self::MAX_SUGESTOES);
        $fichas = $this->pacientes->findMany(array_values(array_unique([...array_column($pares, 'a'), ...array_column($pares, 'b')])))->keyBy('id');

        return array_values(array_filter(array_map(
            fn (array $p) => isset($fichas[$p['a']], $fichas[$p['b']]) ? new ParDuplicado($fichas[$p['a']], $fichas[$p['b']], $p['motivo']) : null,
            $pares,
        )));
    }

    public function fundir(FusaoData $dados): Paciente
    {
        $instituicaoId = $this->tenant->requireInstituicaoId();
        if ($dados->principalId === $dados->duplicadoId) {
            throw new DomainException('Escolha duas fichas diferentes.');
        }

        $principal = $this->ficha($dados->principalId);
        $duplicado = $this->ficha($dados->duplicadoId);
        if ($principal->bi && $duplicado->bi && $principal->bi !== $duplicado->bi) {
            throw new DomainException('As fichas têm B.I. diferentes: não são a mesma pessoa.', 422, 'BI_DIFERENTE');
        }

        $valores = [];
        foreach (FusaoData::CAMPOS as $campo) {
            $deDuplicado = ($dados->manter[$campo] ?? null) === 'duplicado';
            $escolhido = $deDuplicado ? $duplicado->{$campo} : $principal->{$campo};
            // Nunca se perde informação: o campo vazio é completado pela outra ficha.
            $valores[$campo] = $this->vazio($escolhido) ? ($deDuplicado ? $principal->{$campo} : $duplicado->{$campo}) : $escolhido;
        }

        return DB::transaction(function () use ($principal, $duplicado, $valores, $instituicaoId) {
            // O B.I. é único: sai do duplicado antes de ir para a principal.
            $this->pacientes->update($duplicado, ['bi' => null]);
            /** @var Paciente $principal */
            $principal = $this->pacientes->update($principal, $valores);

            foreach ($this->pacientes->instituicoesDe($duplicado->id) as $outra) {
                $this->pacientes->vincular($principal->id, $outra);
            }
            $this->pacientes->update($duplicado, ['fundido_em_id' => $principal->id]);

            FichasFundidas::dispatch($duplicado->id, $principal->id, $instituicaoId, (string) $this->tenant->userId(), $duplicado->processo, $principal->processo);
            $this->pacientes->delete($duplicado);

            return $principal;
        });
    }

    private function ficha(string $id): Paciente
    {
        $ficha = $this->servico->fichaNaInstituicao($id);
        if ($ficha->user_id !== null || $ficha->titular_id !== null) {
            throw new DomainException('Esta ficha é gerida pelo próprio utente no portal SobaCare: não pode ser fundida pela instituição.', 403, 'FICHA_DO_UTENTE');
        }
        if ($ficha->dependentes()->exists()) {
            throw new DomainException('Esta ficha tem dependentes.', 422);
        }

        return $ficha;
    }

    private function vazio(mixed $valor): bool
    {
        return $valor === null || $valor === '';
    }
}
