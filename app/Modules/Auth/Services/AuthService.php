<?php

namespace App\Modules\Auth\Services;

use App\Enums\UserRole;
use App\Modules\Auth\Contracts\UserRepositoryInterface;
use App\Modules\Auth\Exceptions\InvalidCredentialsException;
use App\Modules\Auth\Exceptions\TokenRefreshException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Tymon\JWTAuth\Facades\JWTAuth;

class AuthService
{
    public function __construct(
        protected UserRepositoryInterface $userRepository
    ) {}

    public function register(array $data): string
    {
        $user = $this->userRepository->create([
            'name'     => $data['name'],
            'email'    => $data['email'],
            'password' => Hash::make($data['password']),
            'role'     => UserRole::User->value,
        ]);

        Log::info('User registered', ['user_id' => $user->id, 'email' => $user->email]);

        return JWTAuth::fromUser($user);
    }

    public function login(array $credentials): string
    {
        if (!$token = auth('api')->attempt($credentials)) {
            Log::warning('Failed login attempt', ['email' => $credentials['email'] ?? '']);
            throw new InvalidCredentialsException();
        }

        Log::info('User logged in', ['user_id' => auth('api')->id()]);

        return $token;
    }

    public function logout(): void
    {
        Log::info('User logged out', ['user_id' => auth('api')->id()]);
        auth('api')->logout();
    }

    public function refresh(): string
    {
        try {
            return auth('api')->refresh();
        } catch (\Exception) {
            throw new TokenRefreshException();
        }
    }

    public function me(): object
    {
        return auth('api')->user();
    }
}
