<?php

namespace Modules\Identidade\Contracts;

use Modules\Identidade\Contracts\DTOs\NovoUtilizadorData;
use Modules\Identidade\Contracts\DTOs\UserSummary;

/**
 * API pública do módulo Identidade para os outros módulos. Num futuro microserviço,
 * esta interface passa a ter uma implementação HTTP sem mudar quem a usa.
 */
interface UserDirectory
{
    public function find(string $id): ?UserSummary;

    /**
     * @param  list<string>  $ids
     * @return array<string, UserSummary> indexado pelo id
     */
    public function findMany(array $ids): array;

    public function findByEmail(string $email): ?UserSummary;

    public function create(NovoUtilizadorData $data): UserSummary;

    /**
     * Contas activas da equipa SobaCare (super-admins), para avisos internos.
     *
     * @return list<UserSummary>
     */
    public function superAdmins(): array;

    /** @return array{utentes: int, utentes_novos_30d: int, equipa: int} */
    public function estatisticasGlobais(): array;

    /** Envia o link para o utilizador definir a senha (contas criadas por terceiros). */
    public function sendPasswordSetupLink(string $userId): void;
}
