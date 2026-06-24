<?php

declare(strict_types=1);

namespace VirtualSMS\Response;

class RateLimitInfo
{
    public int $limit;
    public int $remaining;

    public function __construct(int $limit, int $remaining)
    {
        $this->limit = $limit;
        $this->remaining = $remaining;
    }
}
