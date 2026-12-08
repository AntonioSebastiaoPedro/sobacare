<?php

namespace Modules\Marcacoes\Http\Requests\Utente;

use Modules\Shared\Http\Requests\ApiRequest;

class ListarMinhasMarcacoesRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return ['tipo' => ['nullable', 'in:proximas,passadas,canceladas'], ...$this->paginationRules()];
    }

    /** @return 'proximas'|'passadas'|'canceladas' */
    public function tipo(): string
    {
        /** @var 'proximas'|'passadas'|'canceladas' */
        return $this->input('tipo', 'proximas');
    }

    public function userId(): string
    {
        return (string) $this->user()?->getAuthIdentifier();
    }
}
