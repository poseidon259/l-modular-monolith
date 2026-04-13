<?php

/**
 * Module Registry
 *
 * IMPORTANT: Order matters!
 * - User module must be registered BEFORE Auth module
 * - User module provides the UserRepositoryInterface binding
 * - Auth module consumes that binding
 */
return [
    App\Modules\User\UserServiceProvider::class,
    App\Modules\Auth\AuthServiceProvider::class,
];
