<?php

namespace Modules\Suporte\Http\Requests\Publico;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\Requests\ApiRequest;
use Modules\Suporte\DTOs\NovoTicketData;
use Modules\Suporte\Enums\CategoriaTicket;

class AbrirTicketRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'assunto' => ['required', 'string', 'min:5', 'max:150'],
            'categoria' => ['required', Rule::enum(CategoriaTicket::class)],
            'mensagem' => ['required', 'string', 'min:10', 'max:5000'],
        ];
    }

    public function toDto(): NovoTicketData
    {
        return new NovoTicketData(
            assunto: $this->string('assunto')->trim()->toString(),
            categoria: CategoriaTicket::from($this->string('categoria')->toString()),
            mensagem: $this->string('mensagem')->trim()->toString(),
        );
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }

    public function papel(): string
    {
        $papel = $this->user()?->getAttribute('papel');

        return is_object($papel) ? $papel->value : (string) $papel;
    }
}
