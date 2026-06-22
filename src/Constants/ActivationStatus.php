<?php

declare(strict_types=1);

namespace VirtualSMS\Constants;

class ActivationStatus
{
    public const READY = 1;
    public const RETRY = 3;
    public const COMPLETE = 6;
    public const CANCEL = 8;
}
