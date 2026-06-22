<?php

declare(strict_types=1);

namespace VirtualSMS\Response;

class NumberResponse
{
    public int $activationId;
    public string $phoneNumber;

    public function __construct(int $activationId, string $phoneNumber)
    {
        $this->activationId = $activationId;
        $this->phoneNumber = $phoneNumber;
    }
}
