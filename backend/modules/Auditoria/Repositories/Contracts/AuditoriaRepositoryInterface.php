<?php

namespace Modules\Auditoria\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Modules\Auditoria\DTOs\FiltroAuditoriaData;
use Modules\Auditoria\Models\RegistoAuditoria;
use Modules\Shared\Repositories\Contracts\RepositoryInterface;

/**
 * @extends RepositoryInterface<RegistoAuditoria>
 */
interface AuditoriaRepositoryInterface extends RepositoryInterface
{
    /** @return LengthAwarePaginator<int, RegistoAuditoria> */
    public function paginate(FiltroAuditoriaData $filtro): LengthAwarePaginator;
}
