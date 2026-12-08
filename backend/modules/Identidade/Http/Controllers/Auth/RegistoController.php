<?php

namespace Modules\Identidade\Http\Controllers\Auth;

use Illuminate\Http\JsonResponse;
use Modules\Identidade\Http\Requests\Auth\RegistoRequest;
use Modules\Identidade\Http\Resources\UserResource;
use Modules\Identidade\Services\AuthService;
use Modules\Shared\Http\Controllers\Controller;

class RegistoController extends Controller
{
    public function __construct(private readonly AuthService $auth) {}

    public function store(RegistoRequest $request): JsonResponse
    {
        $user = $this->auth->registarUtente($request->toDto());
        $request->session()->regenerate();

        return (new UserResource($user))->response()->setStatusCode(201);
    }
}
