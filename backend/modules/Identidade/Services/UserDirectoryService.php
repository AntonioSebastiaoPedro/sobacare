<?php

namespace Modules\Identidade\Services;

use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Modules\Identidade\Contracts\DTOs\NovoUtilizadorData;
use Modules\Identidade\Contracts\DTOs\UserSummary;
use Modules\Identidade\Contracts\UserDirectory;
use Modules\Identidade\Enums\CanalNotificacao;
use Modules\Identidade\Enums\Papel;
use Modules\Identidade\Models\User;
use Modules\Identidade\Repositories\Contracts\UserRepositoryInterface;
use Modules\Shared\Exceptions\DomainException;

/** Implementação local (no mesmo processo) do contrato público UserDirectory. */
class UserDirectoryService implements UserDirectory
{
    public function __construct(private readonly UserRepositoryInterface $users) {}

    public function find(string $id): ?UserSummary
    {
        $user = $this->users->find($id);

        return $user ? $this->summary($user) : null;
    }

    public function findMany(array $ids): array
    {
        return $this->users->findMany(array_values(array_unique($ids)))
            ->mapWithKeys(fn (User $user) => [$user->id => $this->summary($user)])
            ->all();
    }

    public function findByEmail(string $email): ?UserSummary
    {
        $user = $this->users->findByEmail($email);

        return $user ? $this->summary($user) : null;
    }

    public function create(NovoUtilizadorData $data): UserSummary
    {
        if ($this->users->findByEmail($data->email)) {
            throw new DomainException('Já existe uma conta com este e-mail.', 409, 'EMAIL_EM_USO');
        }

        /** @var User $user */
        $user = $this->users->create([
            'nome' => $data->nome,
            'email' => mb_strtolower($data->email),
            'telefone' => $data->telefone,
            'password' => $data->password ?? Str::password(32),
            'papel' => Papel::from($data->papel),
            'preferencias_notificacao' => CanalNotificacao::defaults(),
        ]);

        return $this->summary($user);
    }

    public function superAdmins(): array
    {
        return $this->users->activosComPapel(Papel::SuperAdmin)
            ->map(fn (User $user) => $this->summary($user))
            ->values()
            ->all();
    }

    public function estatisticasGlobais(): array
    {
        return $this->users->estatisticas();
    }

    public function sendPasswordSetupLink(string $userId): void
    {
        $user = $this->users->findOrFail($userId);
        Password::broker()->sendResetLink(['email' => $user->email]);
    }

    private function summary(User $user): UserSummary
    {
        return new UserSummary(
            id: $user->id,
            nome: $user->nome,
            email: $user->email,
            telefone: $user->telefone,
            papel: $user->papel->value,
            activo: $user->activo,
            preferenciasNotificacao: $user->preferencias_notificacao ?? [],
        );
    }
}
