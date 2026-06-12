<?php

namespace App\Exceptions;

use App\Support\ErrorCatalog;
use RuntimeException;

class ApiException extends RuntimeException
{
    public function __construct(
        public readonly int $errorCode,
        ?string $message = null,
        public readonly ?int $httpStatus = null,
        public readonly ?int $languageId = null,
    ) {
        $catalog = app(ErrorCatalog::class);
        parent::__construct($message ?? $catalog->message($errorCode, null, $languageId));
    }
}
