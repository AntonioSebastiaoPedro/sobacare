<?php

namespace Modules\Auditoria\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Auditoria\DTOs\EntradaAuditoria;
use Modules\Auditoria\DTOs\FiltroAuditoriaData;
use Modules\Auditoria\Models\RegistoAuditoria;
use Modules\Auditoria\Repositories\Contracts\AuditoriaRepositoryInterface;
use Modules\Identidade\Contracts\UserDirectory;

class AuditoriaService
{
    public function __construct(
        private readonly AuditoriaRepositoryInterface $registos,
        private readonly UserDirectory $users,
    ) {}

    public function registar(EntradaAuditoria $entrada, ?string $ip): void
    {
        $this->registos->create([
            'accao' => $entrada->accao,
            'modulo' => $entrada->modulo,
            'actor_id' => $entrada->actorId,
            // O nome fica guardado: a trilha continua legível mesmo que a conta mude ou desapareça.
            'actor_nome' => $entrada->actorId ? $this->users->find($entrada->actorId)?->nome : null,
            'instituicao_id' => $entrada->instituicaoId,
            'alvo_tipo' => $entrada->alvoTipo,
            'alvo_id' => $entrada->alvoId,
            'descricao' => mb_substr($entrada->descricao, 0, 250),
            'dados' => $entrada->dados ?: null,
            'ip' => $ip,
        ]);
    }

    /** @return LengthAwarePaginator<int, RegistoAuditoria> */
    public function listar(FiltroAuditoriaData $filtro): LengthAwarePaginator
    {
        return $this->registos->paginate($filtro);
    }
}
