<?php

declare(strict_types=1);

namespace VirtualSMS\Response;

class StatusResponse
{
    public string $status;
    public ?string $code;
    public ?string $smsText;

    public function __construct(string $status, ?string $code = null, ?string $smsText = null)
    {
        $this->status = $status;
        $this->code = $code;
        $this->smsText = $smsText;
    }
}
