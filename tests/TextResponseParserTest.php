<?php

declare(strict_types=1);

namespace VirtualSMS\Tests\Parser;

use PHPUnit\Framework\TestCase;
use VirtualSMS\Parser\TextResponseParser;
use VirtualSMS\Parser\ParsedResponse;

class TextResponseParserTest extends TestCase
{
    private TextResponseParser $parser;

    protected function setUp(): void
    {
        $this->parser = new TextResponseParser();
    }

    public function test_parses_access_balance_response(): void
    {
        $result = $this->parser->parse('ACCESS_BALANCE:10.50');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('balance', $result->type);
        $this->assertEquals(10.50, $result->data['balance']);
    }

    public function test_parses_access_balance_with_zero(): void
    {
        $result = $this->parser->parse('ACCESS_BALANCE:0.00');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('balance', $result->type);
        $this->assertEquals(0.00, $result->data['balance']);
    }

    public function test_parses_access_number_response(): void
    {
        $result = $this->parser->parse('ACCESS_NUMBER:123:447777777777');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('number', $result->type);
        $this->assertSame(123, $result->data['activationId']);
        $this->assertSame('447777777777', $result->data['phoneNumber']);
    }

    public function test_parses_status_wait_code(): void
    {
        $result = $this->parser->parse('STATUS_WAIT_CODE');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('status', $result->type);
        $this->assertSame('STATUS_WAIT_CODE', $result->data['status']);
        $this->assertNull($result->data['code']);
    }

    public function test_parses_status_wait_retry(): void
    {
        $result = $this->parser->parse('STATUS_WAIT_RETRY');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('status', $result->type);
        $this->assertSame('STATUS_WAIT_RETRY', $result->data['status']);
    }

    public function test_parses_status_ok_with_code(): void
    {
        $result = $this->parser->parse('STATUS_OK:123456');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('status', $result->type);
        $this->assertSame('STATUS_OK', $result->data['status']);
        $this->assertSame('123456', $result->data['code']);
    }

    public function test_parses_status_ok_without_code(): void
    {
        $result = $this->parser->parse('STATUS_OK');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('status', $result->type);
        $this->assertSame('STATUS_OK', $result->data['status']);
        $this->assertNull($result->data['code']);
    }

    public function test_parses_status_cancel(): void
    {
        $result = $this->parser->parse('STATUS_CANCEL');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('status', $result->type);
        $this->assertSame('STATUS_CANCEL', $result->data['status']);
    }

    public function test_parses_full_sms_response(): void
    {
        $result = $this->parser->parse('FULL_SMS:Your verification code is 123456');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('status', $result->type);
        $this->assertSame('FULL_SMS', $result->data['status']);
        $this->assertSame('Your verification code is 123456', $result->data['smsText']);
    }

    public function test_parses_access_ready(): void
    {
        $result = $this->parser->parse('ACCESS_READY');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('set_status', $result->type);
        $this->assertSame('ACCESS_READY', $result->data['status']);
    }

    public function test_parses_access_retry_get(): void
    {
        $result = $this->parser->parse('ACCESS_RETRY_GET');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('set_status', $result->type);
        $this->assertSame('ACCESS_RETRY_GET', $result->data['status']);
    }

    public function test_parses_access_activation(): void
    {
        $result = $this->parser->parse('ACCESS_ACTIVATION');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('set_status', $result->type);
        $this->assertSame('ACCESS_ACTIVATION', $result->data['status']);
    }

    public function test_parses_access_cancel(): void
    {
        $result = $this->parser->parse('ACCESS_CANCEL');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('set_status', $result->type);
        $this->assertSame('ACCESS_CANCEL', $result->data['status']);
    }

    public function test_detects_error_bad_key(): void
    {
        $result = $this->parser->parse('BAD_KEY');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('BAD_KEY', $result->errorCode);
    }

    public function test_detects_error_no_balance(): void
    {
        $result = $this->parser->parse('NO_BALANCE');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('NO_BALANCE', $result->errorCode);
    }

    public function test_detects_error_no_numbers(): void
    {
        $result = $this->parser->parse('NO_NUMBERS');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('NO_NUMBERS', $result->errorCode);
    }

    public function test_detects_error_wrong_service(): void
    {
        $result = $this->parser->parse('WRONG_SERVICE');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('WRONG_SERVICE', $result->errorCode);
    }

    public function test_detects_error_wrong_country(): void
    {
        $result = $this->parser->parse('WRONG_COUNTRY');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('WRONG_COUNTRY', $result->errorCode);
    }

    public function test_detects_error_no_activation(): void
    {
        $result = $this->parser->parse('NO_ACTIVATION');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('NO_ACTIVATION', $result->errorCode);
    }

    public function test_detects_error_banned(): void
    {
        $result = $this->parser->parse('BANNED');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('BANNED', $result->errorCode);
    }

    public function test_detects_error_bad_action(): void
    {
        $result = $this->parser->parse('BAD_ACTION');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('BAD_ACTION', $result->errorCode);
    }

    public function test_detects_error_bad_status(): void
    {
        $result = $this->parser->parse('BAD_STATUS');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('BAD_STATUS', $result->errorCode);
    }

    public function test_detects_error_early_cancel_denied(): void
    {
        $result = $this->parser->parse('EARLY_CANCEL_DENIED');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('EARLY_CANCEL_DENIED', $result->errorCode);
    }

    public function test_detects_error_wrong_activation_id(): void
    {
        $result = $this->parser->parse('WRONG_ACTIVATION_ID');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('WRONG_ACTIVATION_ID', $result->errorCode);
    }

    public function test_detects_error_renew_activation_not_available(): void
    {
        $result = $this->parser->parse('RENEW_ACTIVATION_NOT_AVAILABLE');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('RENEW_ACTIVATION_NOT_AVAILABLE', $result->errorCode);
    }

    public function test_detects_error_purchase_restricted(): void
    {
        $result = $this->parser->parse('PURCHASE_RESTRICTED');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('PURCHASE_RESTRICTED', $result->errorCode);
    }

    public function test_detects_error_concurrent_limit(): void
    {
        $result = $this->parser->parse('CONCURRENT_LIMIT');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('CONCURRENT_LIMIT', $result->errorCode);
    }

    public function test_detects_error_no_prices(): void
    {
        $result = $this->parser->parse('NO_PRICES');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('NO_PRICES', $result->errorCode);
    }

    public function test_detects_error_invalid_provider(): void
    {
        $result = $this->parser->parse('INVALID_PROVIDER');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('INVALID_PROVIDER', $result->errorCode);
    }

    public function test_detects_error_sql(): void
    {
        $result = $this->parser->parse('ERROR_SQL');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('ERROR_SQL', $result->errorCode);
    }

    public function test_detects_unknown_error_as_server_error(): void
    {
        $result = $this->parser->parse('SOME_UNKNOWN_ERROR');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('UNKNOWN', $result->errorCode);
    }

    public function test_detects_json_response(): void
    {
        $result = $this->parser->parse('{"status":"success","services":[]}');

        $this->assertTrue($result->isSuccess);
        $this->assertSame('json', $result->type);
        $this->assertSame('{"status":"success","services":[]}', $result->data['raw']);
        $this->assertSame(['status' => 'success', 'services' => []], $result->data['decoded']);
    }

    public function test_detects_json_error_response(): void
    {
        $result = $this->parser->parse('{"status":"error","error":"Something failed"}');

        $this->assertFalse($result->isSuccess);
        $this->assertSame('UNKNOWN', $result->errorCode);
        $this->assertSame('Something failed', $result->errorMessage);
    }
}
