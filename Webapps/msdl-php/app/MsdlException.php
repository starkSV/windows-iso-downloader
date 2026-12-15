<?php
declare(strict_types=1);

final class MsdlException extends RuntimeException
{
    public const GENERIC = 'error';
    public const RATE_LIMIT = 'ratelimit';
    public const SENTINEL = 'sentinel';
    public const NOT_FOUND = 'notfound';

    public function __construct(string $message, public int $httpCode = 502, public string $kind = self::GENERIC)
    {
        parent::__construct($message);
    }
}
