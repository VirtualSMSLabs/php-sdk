<?php

declare(strict_types=1);

namespace VirtualSMS\Transport;

interface TransportInterface
{
    public function send(string $url, array $headers = []): Response;
}
