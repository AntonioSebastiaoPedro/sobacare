<?php

namespace Modules\Instituicoes\Http\Requests\Admin;

use Modules\Instituicoes\Http\Requests\Concerns\DadosInstituicao;
use Modules\Shared\Http\Requests\ApiRequest;

/** "Registar Nova Instituição" no portal admin: fica logo activa. */
class RegistarInstituicaoRequest extends ApiRequest
{
    use DadosInstituicao;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return $this->regrasInstituicao();
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarTelefones();
    }

    public function adminId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
