<?php

declare(strict_types=1);

namespace VirtualSMS\Exceptions;

use Exception;

class VirtualSMSException extends Exception
{
    public string $errorCode;
    public int $httpStatus;

    public function __construct(string $message, string $errorCode, int $httpStatus)
    {
        parent::__construct($message);
        $this->errorCode = $errorCode;
        $this->httpStatus = $httpStatus;
    }

    public static function fromErrorCode(string $errorCode, int $httpStatus, ?int $retryAfter = null): self
    {
        $message = self::messageForCode($errorCode);

        return match ($errorCode) {
            'BAD_KEY', 'BANNED', 'PURCHASE_RESTRICTED', 'SERVICE_RESTRICTED' =>
                new AuthenticationException($message, $errorCode, $httpStatus),
            'NO_BALANCE' =>
                new InsufficientBalanceException($message, $errorCode, $httpStatus),
            'NO_NUMBERS' =>
                new NoNumbersException($message, $errorCode, $httpStatus),
            'WRONG_SERVICE', 'WRONG_COUNTRY', 'BAD_ACTION', 'BAD_STATUS', 'NO_PRICES', 'INVALID_PROVIDER', 'WRONG_EXCEPTION_PHONE', 'WRONG_SECURITY' =>
                new ValidationException($message, $errorCode, $httpStatus),
            'NO_ACTIVATION', 'WRONG_ACTIVATION_ID', 'EARLY_CANCEL_DENIED', 'RENEW_ACTIVATION_NOT_AVAILABLE', 'NEW_ACTIVATION_IMPOSSIBLE', 'SIM_OFFLINE' =>
                new ActivationException($message, $errorCode, $httpStatus),
            'CONCURRENT_LIMIT' =>
                new RateLimitException($message, $errorCode, $httpStatus, $retryAfter ?? 0),
            'ERROR_SQL' =>
                new ServerException($message, $errorCode, $httpStatus),
            default =>
                new ServerException($message, $errorCode, $httpStatus),
        };
    }

    private static function messageForCode(string $errorCode): string
    {
        return match ($errorCode) {
            'BAD_KEY' => 'Invalid or missing API key.',
            'BANNED' => 'Account is banned or IP is blocked.',
            'PURCHASE_RESTRICTED' => 'User is restricted from purchasing numbers.',
            'SERVICE_RESTRICTED' => 'This service is restricted for your account.',
            'NO_BALANCE' => 'Insufficient balance to complete the operation.',
            'NO_NUMBERS' => 'No phone numbers available for the requested service and country.',
            'WRONG_SERVICE' => 'Invalid or missing service code.',
            'WRONG_COUNTRY' => 'Invalid or missing country ID.',
            'BAD_ACTION' => 'Invalid or unknown action.',
            'BAD_STATUS' => 'Invalid status code provided to setStatus.',
            'NO_PRICES' => 'No pricing data available for the requested parameters.',
            'INVALID_PROVIDER' => 'The specified pool provider was not found or is disabled.',
            'WRONG_EXCEPTION_PHONE' => 'Invalid phone exception parameter.',
            'WRONG_SECURITY' => 'Security validation failed.',
            'NO_ACTIVATION' => 'Activation not found or does not belong to this account.',
            'WRONG_ACTIVATION_ID' => 'Invalid activation ID.',
            'EARLY_CANCEL_DENIED' => 'Cannot cancel within the first 5 minutes of activation.',
            'RENEW_ACTIVATION_NOT_AVAILABLE' => 'This number is not available for reactivation.',
            'NEW_ACTIVATION_IMPOSSIBLE' => 'Cannot create an additional activation on this number.',
            'SIM_OFFLINE' => 'The SIM card is currently offline.',
            'CONCURRENT_LIMIT' => 'Too many concurrent activations.',
            'ERROR_SQL' => 'An internal server error occurred.',
            'NO_METRICS' => 'Not enough data available for this service.',
            'NO_ACTIVATIONS' => 'No active activations found.',
            default => 'An unexpected error occurred.',
        };
    }
}
