<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Modules\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin->value,
        ]);

        User::factory(5)->create([
            'password' => Hash::make('password'),
            'role' => UserRole::User->value,
        ]);
    }
}
