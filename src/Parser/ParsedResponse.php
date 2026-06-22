<?php

declare(strict_types=1);

namespace VirtualSMS\Parser;

class ParsedResponse
{
    public bool $isSuccess;
    public string $type;
    public array $data;
    public ?string $errorCode;
    public ?string $errorMessage;

    public function __construct(
        bool $isSuccess,
        string $type = '',
        array $data = [],
        ?string $errorCode = null,
        ?string $errorMessage = null
    ) {
        $this->isSuccess = $isSuccess;
        $this->type = $type;
        $this->data = $data;
        $this->errorCode = $errorCode;
        $this->errorMessage = $errorMessage;
    }
}
