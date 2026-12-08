<?php

namespace Modules\Identidade\Http\Requests\Conta;

use Illuminate\Validation\Rule;
use Modules\Identidade\DTOs\PerfilData;
use Modules\Identidade\Models\User;
use Modules\Shared\Http\Requests\ApiRequest;

class ActualizarPerfilRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $id = $this->conta()->id;

        return [
            'nome' => ['required', 'string', 'min:3', 'max:120'],
            'email' => ['required', 'email:rfc', 'max:160', Rule::unique('users', 'email')->ignore($id)],
            'telefone' => ['nullable', 'string', 'regex:/^\+?244\d{9}$/', Rule::unique('users', 'telefone')->ignore($id)],
            'idioma' => ['sometimes', 'in:pt'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'email' => mb_strtolower(trim((string) $this->input('email'))),
            'telefone' => $this->filled('telefone') ? preg_replace('/\s+/', '', (string) $this->input('telefone')) : null,
        ]);
    }

    public function conta(): User
    {
        /** @var User */
        return $this->user();
    }

    public function toDto(): PerfilData
    {
        return new PerfilData(
            nome: $this->string('nome')->trim()->toString(),
            email: $this->string('email')->toString(),
            telefone: $this->input('telefone'),
            idioma: $this->input('idioma'),
        );
    }
}
