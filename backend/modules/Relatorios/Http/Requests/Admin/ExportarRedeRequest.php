<?php

namespace Modules\Relatorios\Http\Requests\Admin;

use Modules\Relatorios\Http\Requests\Concerns\PedePeriodo;
use Modules\Shared\Http\Requests\ApiRequest;

class ExportarRedeRequest extends ApiRequest
{
    use PedePeriodo;

    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return $this->regrasPeriodo();
    }
}
