<?php

namespace App\Services\Marketing;

use RuntimeException;

/** A Google/Meta call failed. getMessage() is written to be shown to the admin as-is. */
class MarketingApiException extends RuntimeException
{
    public function __construct(string $message, public readonly ?array $payload = null)
    {
        parent::__construct($message);
    }
}
