<?php

namespace Modules\Auditoria\Http\Requests\Admin;

use Modules\Auditoria\DTOs\FiltroAuditoriaData;
use Modules\Shared\Http\Requests\ApiRequest;

class ListarAuditoriaRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'modulo' => ['nullable', 'in:identidade,instituicoes,marcacoes'],
            'accao' => ['nullable', 'string', 'max:60'],
            'pesquisa' => ['nullable', 'string', 'max:100'],
            'de' => ['nullable', 'date_format:Y-m-d'],
            'ate' => ['nullable', 'date_format:Y-m-d'],
            'instituicao_id' => ['nullable', 'uuid'],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroAuditoriaData
    {
        return new FiltroAuditoriaData(
            modulo: $this->nullableString('modulo'),
            accao: $this->nullableString('accao'),
            pesquisa: $this->nullableString('pesquisa'),
            de: $this->nullableString('de'),
            ate: $this->nullableString('ate'),
            instituicaoId: $this->nullableString('instituicao_id'),
            perPage: $this->perPage(),
        );
    }
}
