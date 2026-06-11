<?php

namespace App\Services\Auth;

use RuntimeException;

class AuthException extends RuntimeException
{
    public function __construct(string $message, public readonly int $errorCode = 400)
    {
        parent::__construct($message);
    }
}
