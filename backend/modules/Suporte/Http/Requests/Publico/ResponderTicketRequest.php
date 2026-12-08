<?php

namespace Modules\Suporte\Http\Requests\Publico;

use Modules\Shared\Http\Requests\ApiRequest;

class ResponderTicketRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['mensagem' => ['required', 'string', 'min:2', 'max:5000']];
    }

    public function mensagem(): string
    {
        return $this->string('mensagem')->trim()->toString();
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
