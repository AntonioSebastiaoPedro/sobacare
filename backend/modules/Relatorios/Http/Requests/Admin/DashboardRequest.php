<?php

namespace Modules\Relatorios\Http\Requests\Admin;

use Modules\Shared\Http\Requests\ApiRequest;

class DashboardRequest extends ApiRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSuperAdmin();
    }

    public function rules(): array
    {
        return [];
    }
}
