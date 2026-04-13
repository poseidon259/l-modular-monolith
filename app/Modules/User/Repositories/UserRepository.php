<?php

namespace App\Modules\User\Repositories;

use App\Modules\Auth\Contracts\UserRepositoryInterface;
use App\Modules\User\Models\User;

// NOTE: This is the ONLY place in User module that imports Auth module
// (to implement the interface). This is the correct direction: User implements Auth's contract.
class UserRepository implements UserRepositoryInterface
{
    public function create(array $data): User
    {
        return User::create($data);
    }

    public function findByEmail(string $email): ?User
    {
        return User::where('email', $email)->first();
    }

    public function findById(int $id): ?User
    {
        return User::find($id);
    }
}
