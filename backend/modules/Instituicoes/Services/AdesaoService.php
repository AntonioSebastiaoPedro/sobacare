<?php

namespace Modules\Instituicoes\Services;

use Illuminate\Support\Facades\DB;
use Modules\Instituicoes\DTOs\InstituicaoData;
use Modules\Instituicoes\DTOs\ResponsavelData;
use Modules\Instituicoes\Enums\EstadoInstituicao;
use Modules\Instituicoes\Events\AdesaoSolicitada;
use Modules\Instituicoes\Models\Instituicao;

/** Pedido de adesão feito pela própria instituição (programa de parceiros pioneiros). */
class AdesaoService
{
    public function __construct(private readonly InstituicaoFactoryService $factory) {}

    public function solicitar(InstituicaoData $dados, ResponsavelData $responsavel): Instituicao
    {
        return DB::transaction(function () use ($dados, $responsavel) {
            [$instituicao, $responsavelId] = $this->factory->criar($dados, $responsavel, EstadoInstituicao::Pendente);
            AdesaoSolicitada::dispatch($instituicao->id, $responsavelId);

            return $instituicao;
        });
    }
}
