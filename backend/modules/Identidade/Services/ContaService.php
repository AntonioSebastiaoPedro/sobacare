<?php

namespace Modules\Identidade\Services;

use Illuminate\Contracts\Container\Container;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Modules\Identidade\DTOs\PerfilData;
use Modules\Identidade\Events\PerfilActualizado;
use Modules\Identidade\Models\User;
use Modules\Identidade\Repositories\Contracts\UserRepositoryInterface;
use Modules\Shared\Contracts\PersonalDataExporter;

class ContaService
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly Container $container,
    ) {}

    public function actualizarPerfil(User $user, PerfilData $data): User
    {
        /** @var User $user */
        $user = $this->users->update($user, [
            'nome' => $data->nome,
            'email' => mb_strtolower($data->email),
            'telefone' => $data->telefone,
            'idioma' => $data->idioma ?? $user->idioma,
        ]);
        PerfilActualizado::dispatch($user->id, $user->nome, $user->email, $user->telefone);

        return $user;
    }

    public function alterarSenha(User $user, string $senhaActual, string $novaSenha): void
    {
        if (! Hash::check($senhaActual, $user->password)) {
            throw ValidationException::withMessages(['senha_actual' => 'A palavra-passe actual não está correcta.']);
        }

        $this->users->update($user, ['password' => $novaSenha]);
    }

    /** @param array<string, bool> $preferencias */
    public function actualizarPreferencias(User $user, array $preferencias): User
    {
        /** @var User */
        return $this->users->update($user, [
            'preferencias_notificacao' => array_merge($user->preferencias_notificacao ?? [], $preferencias),
        ]);
    }

    /**
     * Exportação dos dados pessoais (Lei n.º 22/11): a conta e as secções de cada módulo.
     *
     * @return array<string, mixed>
     */
    public function exportarDados(User $user): array
    {
        $dados = [
            'gerado_em' => now()->toIso8601String(),
            'conta' => $user->only(['id', 'nome', 'email', 'telefone', 'idioma', 'consentimento_em', 'versao_termos', 'preferencias_notificacao', 'created_at']),
        ];

        /** @var iterable<PersonalDataExporter> $exporters */
        $exporters = $this->container->tagged(PersonalDataExporter::TAG);
        foreach ($exporters as $exporter) {
            $dados[$exporter->section()] = $exporter->export($user->id);
        }

        return $dados;
    }
}
