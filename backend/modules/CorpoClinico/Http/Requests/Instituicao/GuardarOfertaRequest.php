<?php

namespace Modules\CorpoClinico\Http\Requests\Instituicao;

use Modules\CorpoClinico\DTOs\OfertaData;
use Modules\Shared\Http\Requests\ApiRequest;

/** Activar (POST, com especialidade_id) ou ajustar (PUT) uma especialidade na instituição. */
class GuardarOfertaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'especialidade_id' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'uuid', 'exists:especialidades,id'],
            'gabinete' => ['nullable', 'string', 'max:80'],
            'duracao_consulta_min' => ['required', 'integer', 'in:10,15,20,30,40,45,60,90'],
            'preco' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'activa' => ['sometimes', 'boolean'],
        ];
    }

    public function toDto(): OfertaData
    {
        return new OfertaData(
            especialidadeId: (string) $this->input('especialidade_id', ''),
            gabinete: $this->nullableString('gabinete'),
            duracaoConsultaMin: $this->integer('duracao_consulta_min'),
            preco: $this->filled('preco') ? (string) $this->input('preco') : null,
            activa: $this->has('activa') ? $this->boolean('activa') : true,
        );
    }
}
