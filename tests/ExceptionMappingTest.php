<?php

declare(strict_types=1);

namespace VirtualSMS\Tests\Exceptions;

use PHPUnit\Framework\TestCase;
use VirtualSMS\Exceptions\AuthenticationException;
use VirtualSMS\Exceptions\InsufficientBalanceException;
use VirtualSMS\Exceptions\NoNumbersException;
use VirtualSMS\Exceptions\ValidationException;
use VirtualSMS\Exceptions\ActivationException;
use VirtualSMS\Exceptions\RateLimitException;
use VirtualSMS\Exceptions\ServerException;
use VirtualSMS\Exceptions\VirtualSMSException;

class ExceptionMappingTest extends TestCase
{
    public function test_bad_key_throws_authentication_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('BAD_KEY', 401);

        $this->assertInstanceOf(AuthenticationException::class, $exception);
        $this->assertSame('BAD_KEY', $exception->errorCode);
        $this->assertSame(401, $exception->httpStatus);
    }

    public function test_banned_throws_authentication_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('BANNED', 403);

        $this->assertInstanceOf(AuthenticationException::class, $exception);
    }

    public function test_no_balance_throws_insufficient_balance_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('NO_BALANCE', 402);

        $this->assertInstanceOf(InsufficientBalanceException::class, $exception);
        $this->assertSame('NO_BALANCE', $exception->errorCode);
    }

    public function test_no_numbers_throws_no_numbers_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('NO_NUMBERS', 404);

        $this->assertInstanceOf(NoNumbersException::class, $exception);
    }

    public function test_wrong_service_throws_validation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('WRONG_SERVICE', 400);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function test_wrong_country_throws_validation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('WRONG_COUNTRY', 400);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function test_bad_action_throws_validation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('BAD_ACTION', 400);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function test_bad_status_throws_validation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('BAD_STATUS', 400);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function test_no_activation_throws_activation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('NO_ACTIVATION', 404);

        $this->assertInstanceOf(ActivationException::class, $exception);
    }

    public function test_wrong_activation_id_throws_activation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('WRONG_ACTIVATION_ID', 404);

        $this->assertInstanceOf(ActivationException::class, $exception);
    }

    public function test_early_cancel_denied_throws_activation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('EARLY_CANCEL_DENIED', 400);

        $this->assertInstanceOf(ActivationException::class, $exception);
    }

    public function test_renew_activation_not_available_throws_activation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('RENEW_ACTIVATION_NOT_AVAILABLE', 400);

        $this->assertInstanceOf(ActivationException::class, $exception);
    }

    public function test_concurrent_limit_throws_rate_limit_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('CONCURRENT_LIMIT', 429);

        $this->assertInstanceOf(RateLimitException::class, $exception);
    }

    public function test_purchase_restricted_throws_authentication_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('PURCHASE_RESTRICTED', 403);

        $this->assertInstanceOf(AuthenticationException::class, $exception);
    }

    public function test_service_restricted_throws_authentication_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('SERVICE_RESTRICTED', 403);

        $this->assertInstanceOf(AuthenticationException::class, $exception);
    }

    public function test_error_sql_throws_server_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('ERROR_SQL', 500);

        $this->assertInstanceOf(ServerException::class, $exception);
    }

    public function test_no_prices_throws_validation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('NO_PRICES', 400);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function test_invalid_provider_throws_validation_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('INVALID_PROVIDER', 400);

        $this->assertInstanceOf(ValidationException::class, $exception);
    }

    public function test_unknown_error_throws_server_exception(): void
    {
        $exception = VirtualSMSException::fromErrorCode('SOME_UNKNOWN_CODE', 500);

        $this->assertInstanceOf(ServerException::class, $exception);
        $this->assertSame('SOME_UNKNOWN_CODE', $exception->errorCode);
    }

    public function test_concurrent_limit_exception_stores_retry_after(): void
    {
        $exception = VirtualSMSException::fromErrorCode('CONCURRENT_LIMIT', 429, 30);

        $this->assertInstanceOf(RateLimitException::class, $exception);
        $this->assertSame(30, $exception->retryAfter);
    }

    public function test_all_exceptions_extend_base(): void
    {
        $exceptions = [
            AuthenticationException::class,
            InsufficientBalanceException::class,
            NoNumbersException::class,
            ValidationException::class,
            ActivationException::class,
            RateLimitException::class,
            ServerException::class,
        ];

        foreach ($exceptions as $class) {
            $this->assertInstanceOf(VirtualSMSException::class, new $class('test', 'TEST', 400));
        }
    }
}
