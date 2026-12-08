<?php

namespace Modules\Identidade\Http\Controllers\Admin;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Identidade\Http\Requests\Admin\AlterarEstadoUtilizadorRequest;
use Modules\Identidade\Http\Requests\Admin\ListarUtilizadoresRequest;
use Modules\Identidade\Http\Resources\UserResource;
use Modules\Identidade\Services\UtilizadorAdminService;
use Modules\Shared\Http\Controllers\Controller;

class UtilizadorController extends Controller
{
    public function __construct(private readonly UtilizadorAdminService $utilizadores) {}

    public function index(ListarUtilizadoresRequest $request): AnonymousResourceCollection
    {
        return UserResource::collection($this->utilizadores->listar($request->toDto()));
    }

    public function estado(AlterarEstadoUtilizadorRequest $request): UserResource
    {
        return new UserResource($this->utilizadores->alterarEstado($request->alvo(), $request->boolean('activo'), $request->admin()));
    }
}
