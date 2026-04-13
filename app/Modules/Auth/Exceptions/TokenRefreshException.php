<?php

namespace App\Modules\Auth\Exceptions;

use RuntimeException;

class TokenRefreshException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Could not refresh token.', 401);
    }
}
