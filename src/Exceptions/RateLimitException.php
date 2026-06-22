<?php

declare(strict_types=1);

namespace VirtualSMS\Exceptions;

class RateLimitException extends VirtualSMSException
{
    public int $retryAfter;

    public function __construct(string $message, string $errorCode, int $httpStatus, int $retryAfter = 0)
    {
        parent::__construct($message, $errorCode, $httpStatus);
        $this->retryAfter = $retryAfter;
    }
}
