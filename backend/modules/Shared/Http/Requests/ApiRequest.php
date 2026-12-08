<?php

namespace Modules\Shared\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Shared\Tenancy\TenantContext;

/**
 * Base das FormRequests dos módulos. Cada endpoint tem a sua (mesmo os GET com filtros):
 * authorize() decide o acesso (normalmente via Policy) e rules() valida.
 * Quando há dados para o Service, a request expõe toDto().
 */
abstract class ApiRequest extends FormRequest
{
    abstract public function authorize(): bool;

    /** @return array<string, mixed> */
    abstract public function rules(): array;

    /** Página e tamanho da página (listagens). */
    protected function paginationRules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }

    /** Instituição/unidade/papel do pedido (portal da instituição). */
    public function tenant(): TenantContext
    {
        return app(TenantContext::class);
    }

    /** O utilizador tem um destes papéis na instituição do contexto (admin_instituicao, recepcionista, medico). */
    protected function papelNaInstituicao(string ...$papeis): bool
    {
        return $this->tenant()->papelIn(...$papeis);
    }

    /** Converte "" em null (campos opcionais vindos de formulários). */
    protected function nullableString(string $key): ?string
    {
        $value = trim((string) $this->input($key));

        return $value === '' ? null : $value;
    }

    public function perPage(): ?int
    {
        return $this->filled('per_page') ? $this->integer('per_page') : null;
    }
}
