<?php

namespace Modules\Identidade\Http\Controllers\Auth;

use Illuminate\Http\Response;
use Modules\Identidade\Http\Requests\Auth\EntrarRequest;
use Modules\Identidade\Http\Requests\Auth\EuRequest;
use Modules\Identidade\Http\Requests\Auth\SairRequest;
use Modules\Identidade\Http\Resources\UserResource;
use Modules\Identidade\Services\AuthService;
use Modules\Shared\Http\Controllers\Controller;

class SessaoController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function store(EntrarRequest $request): UserResource
    {
        $user = $this->auth->autenticar($request->toDto());
        $request->session()->regenerate();

        return new UserResource($user);
    }

    public function show(EuRequest $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function destroy(SairRequest $request): Response
    {
        $this->auth->terminarSessao();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }
}
