<?php

namespace Modules\Marcacoes\Http\Requests\Instituicao;

use Carbon\CarbonImmutable;
use Illuminate\Validation\Rule;
use Modules\Marcacoes\Enums\EstadoMarcacao;
use Modules\Shared\Http\Requests\ApiRequest;

/**
 * Acções da recepção sobre uma marcação: confirmar, cancelar (motivo obrigatório), reagendar (inicio)
 * e fechar (resultado concluida/faltou). A acção vem do nome da rota.
 */
class GerirMarcacaoRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->papelNaInstituicao('admin_instituicao', 'recepcionista', 'medico');
    }

    public function rules(): array
    {
        return match ($this->accao()) {
            'cancelar' => ['motivo' => ['required', 'string', 'max:255']],
            'reagendar' => ['inicio' => ['required', 'date', 'after:now']],
            'fechar' => ['resultado' => ['required', Rule::in([EstadoMarcacao::Concluida->value, EstadoMarcacao::Faltou->value])]],
            default => [],
        };
    }

    public function messages(): array
    {
        return ['motivo.required' => 'Indique o motivo do cancelamento (é comunicado ao paciente).'];
    }

    public function accao(): string
    {
        return (string) str($this->route()?->getName() ?? '')->afterLast('.');
    }

    public function motivo(): string
    {
        return $this->string('motivo')->toString();
    }

    public function inicio(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('inicio')->toString())->setTimezone(config('app.timezone'));
    }

    public function resultado(): EstadoMarcacao
    {
        return EstadoMarcacao::from($this->string('resultado')->toString());
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
