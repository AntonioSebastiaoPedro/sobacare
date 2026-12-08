<?php

namespace Modules\Instituicoes\Http\Requests\Publico;

use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Modules\Instituicoes\Enums\Plano;
use Modules\Instituicoes\Http\Requests\Concerns\DadosInstituicao;
use Modules\Shared\Http\Requests\ApiRequest;

/** Pedido de adesão de uma instituição (fica pendente até aprovação do super-admin). */
class AdesaoRequest extends ApiRequest
{
    use DadosInstituicao;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    public function rules(): array
    {
        return [
            ...$this->regrasInstituicao(),
            // No lançamento só START e ESSENTIAL são comercializados directamente (secção 10).
            'plano' => ['required', Rule::in([Plano::Start->value, Plano::Essential->value])],
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
            'aceita_termos' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'telefone.regex' => 'Indique um número angolano (ex.: +244 222 000 000).',
            'responsavel_telefone.regex' => 'Indique um número angolano (ex.: +244 923 000 000).',
            'aceita_termos.accepted' => 'Tem de aceitar os termos de parceria e a política de privacidade.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->normalizarTelefones();
    }
}
