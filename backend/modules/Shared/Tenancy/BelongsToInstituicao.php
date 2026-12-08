<?php

namespace Modules\Shared\Tenancy;

use Illuminate\Database\Eloquent\Builder;

/**
 * Modelos de uma instituição (tenant). Com o TenantContext definido (portal da instituição),
 * as consultas ficam limitadas a essa instituição e os novos registos recebem o instituicao_id.
 * Nos portais do utente e do admin não há contexto e os repositórios filtram explicitamente.
 */
trait BelongsToInstituicao
{
    public static function bootBelongsToInstituicao(): void
    {
        static::addGlobalScope('instituicao', function (Builder $builder) {
            $tenant = app(TenantContext::class);
            if ($tenant->has()) {
                $builder->where($builder->qualifyColumn('instituicao_id'), $tenant->instituicaoId());
            }
        });

        static::creating(function ($model) {
            $tenant = app(TenantContext::class);
            if (empty($model->instituicao_id) && $tenant->has()) {
                $model->instituicao_id = $tenant->instituicaoId();
            }
        });
    }
}
