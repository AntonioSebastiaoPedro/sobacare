<?php

namespace Modules\Instituicoes\Http\Controllers\Publico;

use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Modules\Instituicoes\Http\Requests\Publico\MinhasInstituicoesRequest;
use Modules\Instituicoes\Http\Requests\Publico\PesquisarInstituicoesRequest;
use Modules\Instituicoes\Http\Requests\Publico\VerInstituicaoRequest;
use Modules\Instituicoes\Http\Resources\InstituicaoPublicaResource;
use Modules\Instituicoes\Http\Resources\PertencaResource;
use Modules\Instituicoes\Services\InstituicaoPublicaService;
use Modules\Instituicoes\Services\MinhasInstituicoesService;
use Modules\Shared\Http\Controllers\Controller;

class InstituicaoPublicaController extends Controller
{
    public function __construct(
        private readonly InstituicaoPublicaService $publicas,
        private readonly MinhasInstituicoesService $minhas,
    ) {}

    public function index(PesquisarInstituicoesRequest $request): AnonymousResourceCollection
    {
        return InstituicaoPublicaResource::collection($this->publicas->pesquisar($request->toDto()));
    }

    public function show(VerInstituicaoRequest $request, string $slug): InstituicaoPublicaResource
    {
        return new InstituicaoPublicaResource($this->publicas->mostrar($slug));
    }

    public function minhas(MinhasInstituicoesRequest $request): AnonymousResourceCollection
    {
        return PertencaResource::collection($this->minhas->listar((string) $request->user()?->getAuthIdentifier()));
    }
}
