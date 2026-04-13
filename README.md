# Laravel Modular Monolith

A Laravel 11 implementation of the **Modular Monolith** architecture pattern, demonstrating strict module boundaries enforced through interface contracts and dependency injection.

## Architecture Overview

```
┌─────────────────────────────────────────────────────────────────┐
│                        HTTP Request                             │
└───────────────────────────┬─────────────────────────────────────┘
                            │
                            ▼
┌─────────────────────────────────────────────────────────────────┐
│                     Auth Module                                 │
│                                                                 │
│  AuthController ──► AuthService ──► UserRepositoryInterface     │
│                                            │ (contract, owned   │
│                                            │  by Auth module)   │
└────────────────────────────────────────────┼────────────────────┘
                                             │ implements
┌────────────────────────────────────────────┼────────────────────┐
│                     User Module            │                    │
│                                            ▼                    │
│  UserServiceProvider ──► UserRepository ──► User (Model)        │
│  (binds interface)                                              │
└─────────────────────────────────────────────────────────────────┘
```

### Data Flow

```
Request
  └─► AuthController
        └─► AuthService
              └─► UserRepositoryInterface   ← Auth module owns this contract
                    └─► UserRepository      ← User module implements it
                          └─► User Model
```

## Module Boundary Rules

1. **No direct cross-module class imports.** Modules communicate only through interfaces.
2. **Interface ownership:** The *consuming* module owns the interface (`Auth` defines `UserRepositoryInterface`).
3. **Implementation binding:** The *providing* module (`User`) binds the concrete class to the interface via its `ServiceProvider`.
4. **Display layer exception:** `AuthController` imports `UserResource` from the User module — this is an accepted exception for the presentation layer only. Business logic (`AuthService`) remains free of User module imports.

## Module Loading Order

```php
// bootstrap/modules.php
return [
    App\Modules\User\UserServiceProvider::class,  // 1. User binds the interface
    App\Modules\Auth\AuthServiceProvider::class,  // 2. Auth consumes the binding
];
```

**Why order matters:** `UserServiceProvider::register()` must run before `AuthService` is resolved from the container. If Auth loads first, the `UserRepositoryInterface` binding won't exist when `AuthService` is instantiated.

`app/Enums/` and `app/Http/Responses/` live outside modules — they are application-level shared utilities available to all modules without creating a dedicated Shared module.

## How Interface Bridging Works

```
Auth module defines:
  Contracts/UserRepositoryInterface.php
    → create(array $data): object
    → findByEmail(string $email): ?object
    → findById(int $id): ?object

User module provides:
  Repositories/UserRepository.php implements UserRepositoryInterface
  UserServiceProvider::register() binds interface → UserRepository

Laravel container resolves:
  AuthService(__construct UserRepositoryInterface $repo)
    → injects UserRepository automatically
```

## Directory Structure

```
app/
├── Enums/
│   └── UserRole.php                      ← backed string enum (admin|user)
├── Http/
│   └── Responses/
│       └── ApiResponse.php               ← application-level response helper
└── Modules/
    ├── Auth/
    │   ├── Contracts/
    │   │   └── UserRepositoryInterface.php   ← contract owned by Auth
    │   ├── Exceptions/
    │   │   ├── InvalidCredentialsException.php
    │   │   └── TokenRefreshException.php
    │   ├── Http/
    │   │   ├── Controllers/
    │   │   │   └── AuthController.php
    │   │   └── Requests/
    │   │       ├── LoginRequest.php
    │   │       └── RegisterRequest.php
    │   ├── Routes/
    │   │   └── api.php
    │   ├── Services/
    │   │   └── AuthService.php               ← no User\* imports
    │   └── AuthServiceProvider.php
    └── User/
        ├── Http/
        │   └── Resources/
        │       └── UserResource.php
        ├── Models/
        │   └── User.php
        ├── Repositories/
        │   └── UserRepository.php            ← implements Auth's interface
        ├── Routes/
        │   └── api.php
        └── UserServiceProvider.php           ← binds interface
```

## How to Add a New Module

1. Create directory: `app/Modules/YourModule/`
2. Add `YourModuleServiceProvider.php` extending `ServiceProvider`
3. Register routes in `YourModule/Routes/api.php` and load via `loadRoutesFrom()` in `boot()`
4. If your module depends on another module's data, define an interface in **your** module's `Contracts/` directory
5. Have the providing module implement and bind that interface
6. Add your provider to `bootstrap/modules.php` **before** any module that depends on it

## Quick Start with Docker

```bash
# Start services
docker-compose up -d

# Install dependencies
docker-compose exec app composer install

# Generate app key
docker-compose exec app php artisan key:generate

# Generate JWT secret
docker-compose exec app php artisan jwt:secret

# Run migrations and seeders
docker-compose exec app php artisan migrate --seed
```

## API Endpoints

| Method | Endpoint           | Auth Required | Description         |
|--------|--------------------|---------------|---------------------|
| POST   | /v1/auth/register  | No            | Register new user   |
| POST   | /v1/auth/login     | No            | Login, get JWT      |
| POST   | /v1/auth/logout    | Bearer token  | Invalidate token    |
| POST   | /v1/auth/refresh   | Bearer token  | Refresh JWT         |
| GET    | /v1/auth/me        | Bearer token  | Get current user    |

> Login is rate-limited to 5 requests/minute per IP.

## Curl Examples

### Register

```bash
curl -X POST http://localhost:8000/v1/auth/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "John Doe",
    "email": "john@example.com",
    "password": "secret123",
    "password_confirmation": "secret123"
  }'
```

Response:
```json
{
  "success": true,
  "access_token": "eyJ0eXAiOiJKV1QiLCJhbGci...",
  "token_type": "bearer",
  "expires_in": 3600
}
```

### Login

```bash
curl -X POST http://localhost:8000/v1/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email": "john@example.com", "password": "secret123"}'
```

### Get Current User

```bash
curl http://localhost:8000/v1/auth/me \
  -H "Authorization: Bearer <your_token>"
```

Response:
```json
{
  "success": true,
  "data": {
    "id": 1,
    "name": "John Doe",
    "email": "john@example.com",
    "role": "user",
    "is_admin": false,
    "created_at": "2026-01-01T00:00:00.000000Z"
  }
}
```

### Logout

```bash
curl -X POST http://localhost:8000/v1/auth/logout \
  -H "Authorization: Bearer <your_token>"
```

### Refresh Token

```bash
curl -X POST http://localhost:8000/v1/auth/refresh \
  -H "Authorization: Bearer <your_token>"
```

## When to Use This Pattern

**Good fit when:**
- Team size: 3–10 developers who benefit from clear ownership boundaries
- Codebase is growing but not yet large enough to justify microservices
- You want independent deployability in the future (modules can become services)
- Business domains are well-understood and stable

**Not ideal when:**
- Small projects (2–3 devs) — standard MVC is simpler
- You need true independent scaling of components → use microservices
- Teams are already distributed with separate CI/CD pipelines per domain

## Tech Stack

- Laravel 11
- PHP 8.2+
- tymon/jwt-auth for stateless authentication
- PostgreSQL (via Docker)
- Redis (session/cache, via Docker)
