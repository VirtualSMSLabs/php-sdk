<?php

declare(strict_types=1);

namespace VirtualSMS\Response;

class BalanceResponse
{
    public float $balance;

    public function __construct(float $balance)
    {
        $this->balance = $balance;
    }
}
