<?php

declare(strict_types=1);

namespace VirtualSMS\Exceptions;

class RateLimitException extends VirtualSMSException
{
    public int $retryAfter;
    public ?int $rateLimitLimit;
    public ?int $rateLimitRemaining;

    public function __construct(
        string $message,
        string $errorCode,
        int $httpStatus,
        int $retryAfter = 0,
        ?int $rateLimitLimit = null,
        ?int $rateLimitRemaining = null
    ) {
        parent::__construct($message, $errorCode, $httpStatus);
        $this->retryAfter = $retryAfter;
        $this->rateLimitLimit = $rateLimitLimit;
        $this->rateLimitRemaining = $rateLimitRemaining;
    }
}
