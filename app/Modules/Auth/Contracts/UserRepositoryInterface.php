<?php

namespace App\Modules\Auth\Contracts;

interface UserRepositoryInterface
{
    /**
     * Create a new user record.
     * Returns a user-like object; concrete type is User module's concern.
     */
    public function create(array $data): object;

    public function findByEmail(string $email): ?object;

    public function findById(int $id): ?object;
}
