<?php

namespace Modules\Auditoria\Http\Controllers\Admin;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Auditoria\Http\Requests\Admin\ListarAuditoriaRequest;
use Modules\Auditoria\Http\Resources\RegistoAuditoriaResource;
use Modules\Auditoria\Services\AuditoriaService;
use Modules\Shared\Http\Controllers\Controller;

class AuditoriaController extends Controller
{
    public function __construct(private readonly AuditoriaService $auditoria) {}

    public function index(ListarAuditoriaRequest $request): AnonymousResourceCollection
    {
        return RegistoAuditoriaResource::collection($this->auditoria->listar($request->toDto()));
    }
}
