<?php

declare(strict_types=1);

namespace VirtualSMS\Transport;

class Response
{
    public int $statusCode;
    public string $body;
    public array $headers;

    public function __construct(int $statusCode, string $body, array $headers = [])
    {
        $this->statusCode = $statusCode;
        $this->body = $body;
        $this->headers = $headers;
    }
}
