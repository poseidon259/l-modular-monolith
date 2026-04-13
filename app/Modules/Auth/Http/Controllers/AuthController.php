<?php

namespace App\Modules\Auth\Http\Controllers;

use App\Http\Responses\ApiResponse;
use App\Modules\Auth\Http\Requests\LoginRequest;
use App\Modules\Auth\Http\Requests\RegisterRequest;
use App\Modules\Auth\Services\AuthService;
use App\Modules\User\Http\Resources\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;

class AuthController extends Controller
{
    public function __construct(
        protected AuthService $authService
    ) {}

    public function register(RegisterRequest $request): JsonResponse
    {
        return ApiResponse::token(
            $this->authService->register($request->validated()), 201
        );
    }

    public function login(LoginRequest $request): JsonResponse
    {
        return ApiResponse::token(
            $this->authService->login($request->validated())
        );
    }

    public function logout(): JsonResponse
    {
        $this->authService->logout();

        return ApiResponse::success(message: 'Successfully logged out.');
    }

    public function refresh(): JsonResponse
    {
        return ApiResponse::token($this->authService->refresh());
    }

    public function me(): JsonResponse
    {
        return ApiResponse::success(new UserResource($this->authService->me()));
    }
}
