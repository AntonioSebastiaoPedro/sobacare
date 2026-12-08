<?php

namespace Modules\Suporte\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\Requests\ApiRequest;
use Modules\Suporte\Enums\EstadoTicket;

/** Resposta da equipa (POST com mensagem) ou só mudança de estado (PATCH). */
class ResponderComoSuporteRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'mensagem' => [$this->isMethod('POST') ? 'required' : 'prohibited', 'string', 'min:2', 'max:5000'],
            'estado' => [$this->isMethod('POST') ? 'nullable' : 'required', Rule::enum(EstadoTicket::class)],
        ];
    }

    public function mensagem(): string
    {
        return $this->string('mensagem')->trim()->toString();
    }

    public function estado(): ?EstadoTicket
    {
        return $this->filled('estado') ? EstadoTicket::from($this->string('estado')->toString()) : null;
    }

    /** No PATCH o estado é obrigatório (garantido por rules()). */
    public function novoEstado(): EstadoTicket
    {
        return EstadoTicket::from($this->string('estado')->toString());
    }

    public function adminId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
