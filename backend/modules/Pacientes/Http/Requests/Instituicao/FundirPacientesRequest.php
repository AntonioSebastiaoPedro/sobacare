<?php

namespace Modules\Pacientes\Http\Requests\Instituicao;

use Modules\Pacientes\DTOs\FusaoData;
use Modules\Shared\Http\Requests\ApiRequest;

class FundirPacientesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'principal_id' => ['required', 'uuid'],
            'duplicado_id' => ['required', 'uuid', 'different:principal_id'],
            'manter' => ['nullable', 'array'],
            'manter.*' => ['in:principal,duplicado'],
        ];
    }

    public function toDto(): FusaoData
    {
        /** @var array<string, 'principal'|'duplicado'> $manter */
        $manter = array_intersect_key((array) $this->input('manter', []), array_flip(FusaoData::CAMPOS));

        return new FusaoData($this->string('principal_id')->toString(), $this->string('duplicado_id')->toString(), $manter);
    }
}
