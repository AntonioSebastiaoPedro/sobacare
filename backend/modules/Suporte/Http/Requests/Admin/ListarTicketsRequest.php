<?php

namespace Modules\Suporte\Http\Requests\Admin;

use Illuminate\Validation\Rule;
use Modules\Shared\Http\Requests\ApiRequest;
use Modules\Suporte\DTOs\FiltroTicketsData;
use Modules\Suporte\Enums\EstadoTicket;

/** Lista, contagens ou detalhe de tickets (equipa SobaCare). */
class ListarTicketsRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [
            'estado' => ['nullable', Rule::enum(EstadoTicket::class)],
            'pesquisa' => ['nullable', 'string', 'max:100'],
            ...$this->paginationRules(),
        ];
    }

    public function toDto(): FiltroTicketsData
    {
        return new FiltroTicketsData(estado: $this->nullableString('estado'), pesquisa: $this->nullableString('pesquisa'), perPage: $this->perPage());
    }
}
