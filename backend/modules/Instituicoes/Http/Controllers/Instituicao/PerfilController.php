<?php

namespace Modules\Instituicoes\Http\Controllers\Instituicao;

use Modules\Instituicoes\Http\Requests\Instituicao\ActualizarPerfilRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\ActualizarRegrasMarcacaoRequest;
use Modules\Instituicoes\Http\Requests\Instituicao\VerPerfilRequest;
use Modules\Instituicoes\Http\Resources\InstituicaoResource;
use Modules\Instituicoes\Services\PerfilInstituicaoService;
use Modules\Shared\Http\Controllers\Controller;

class PerfilController extends Controller
{
    public function __construct(private readonly PerfilInstituicaoService $perfil) {}

    public function show(VerPerfilRequest $request): InstituicaoResource
    {
        return new InstituicaoResource($this->perfil->obter());
    }

    public function update(ActualizarPerfilRequest $request): InstituicaoResource
    {
        return new InstituicaoResource($this->perfil->actualizar($request->toDto()));
    }

    public function regrasMarcacao(ActualizarRegrasMarcacaoRequest $request): InstituicaoResource
    {
        return new InstituicaoResource($this->perfil->actualizarRegrasMarcacao($request->toDto()));
    }
}
