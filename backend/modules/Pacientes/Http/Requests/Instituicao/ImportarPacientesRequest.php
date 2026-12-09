<?php

namespace Modules\Pacientes\Http\Requests\Instituicao;

use Modules\Shared\Http\Requests\ApiRequest;

class ImportarPacientesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'ficheiro' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
            'confirmar' => ['nullable', 'boolean'],
        ];
    }

    public function conteudo(): string
    {
        return (string) file_get_contents($this->file('ficheiro')?->getRealPath() ?: '');
    }

    public function confirmar(): bool
    {
        return $this->boolean('confirmar');
    }
}
