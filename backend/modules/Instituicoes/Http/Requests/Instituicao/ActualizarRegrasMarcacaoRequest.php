<?php

namespace Modules\Instituicoes\Http\Requests\Instituicao;

use Modules\Instituicoes\DTOs\RegrasMarcacaoData;
use Modules\Shared\Http\Requests\ApiRequest;

class ActualizarRegrasMarcacaoRequest extends ApiRequest
{
    /** Prazos permitidos (horas) para a instituição confirmar antes de a consulta ficar confirmada sozinha. */
    public const PRAZOS = [2, 4, 8, 12, 24, 48];

    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao');
    }

    public function rules(): array
    {
        return [
            'confirmacao_automatica' => ['required', 'boolean'],
            'prazo_confirmacao_horas' => ['required', 'integer', 'in:'.implode(',', self::PRAZOS)],
        ];
    }

    public function toDto(): RegrasMarcacaoData
    {
        return new RegrasMarcacaoData(
            confirmacaoAutomatica: $this->boolean('confirmacao_automatica'),
            prazoConfirmacaoHoras: $this->integer('prazo_confirmacao_horas'),
        );
    }
}
