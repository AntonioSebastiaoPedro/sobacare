<?php

namespace Modules\Instituicoes\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\Instituicoes\Enums\ModoConectividade;
use Modules\Instituicoes\Enums\Plano;
use Modules\Shared\Http\Requests\ApiRequest;

class AlterarPlanoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'plano' => ['required', Rule::enum(Plano::class)],
            'modo_conectividade' => ['required', Rule::enum(ModoConectividade::class)],
        ];
    }

    public function plano(): Plano
    {
        return Plano::from($this->string('plano')->toString());
    }

    public function modo(): ModoConectividade
    {
        return ModoConectividade::from($this->string('modo_conectividade')->toString());
    }
}
