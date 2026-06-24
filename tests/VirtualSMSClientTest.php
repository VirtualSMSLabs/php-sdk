<?php

declare(strict_types=1);

namespace VirtualSMS\Tests;

use PHPUnit\Framework\TestCase;
use VirtualSMS\VirtualSMSClient;
use VirtualSMS\Transport\TransportInterface;
use VirtualSMS\Transport\Response;
use VirtualSMS\Constants\ActivationStatus;
use VirtualSMS\Exceptions\AuthenticationException;
use VirtualSMS\Exceptions\InsufficientBalanceException;
use VirtualSMS\Exceptions\NoNumbersException;
use VirtualSMS\Exceptions\RateLimitException;
use VirtualSMS\Response\BalanceResponse;
use VirtualSMS\Response\NumberResponse;
use VirtualSMS\Response\RateLimitInfo;

class VirtualSMSClientTest extends TestCase
{
    private MockTransport $transport;
    private VirtualSMSClient $client;

    protected function setUp(): void
    {
        $this->transport = new MockTransport();
        $this->client = new VirtualSMSClient(
            'test-api-key',
            'https://api.example.com',
            $this->transport
        );
    }

    public function test_get_balance_returns_balance_response(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50'));

        $result = $this->client->getBalance();

        $this->assertInstanceOf(BalanceResponse::class, $result);
        $this->assertEquals(10.50, $result->balance);
    }

    public function test_get_balance_sends_correct_url(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50'));

        $this->client->getBalance();

        $url = $this->transport->lastUrl;
        $this->assertStringContainsString('action=getBalance', $url);
        $this->assertStringContainsString('api_key=test-api-key', $url);
        $this->assertStringContainsString('/stubs/handler_api', $url);
    }

    public function test_get_balance_throws_auth_exception_on_bad_key(): void
    {
        $this->transport->setResponse(new Response(401, 'BAD_KEY'));

        $this->expectException(AuthenticationException::class);
        $this->client->getBalance();
    }

    public function test_get_number_returns_number_response(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_NUMBER:123:447777777777'));

        $result = $this->client->getNumber('wa', 73);

        $this->assertInstanceOf(NumberResponse::class, $result);
        $this->assertSame(123, $result->activationId);
        $this->assertSame('447777777777', $result->phoneNumber);
    }

    public function test_get_number_sends_required_params(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_NUMBER:123:447777777777'));

        $this->client->getNumber('wa', 73, maxPrice: 2.00);

        $url = $this->transport->lastUrl;
        $this->assertStringContainsString('action=getNumber', $url);
        $this->assertStringContainsString('service=wa', $url);
        $this->assertStringContainsString('country=73', $url);
        $this->assertStringContainsString('maxPrice=2', $url);
    }

    public function test_get_number_throws_no_balance_exception(): void
    {
        $this->transport->setResponse(new Response(402, 'NO_BALANCE'));

        $this->expectException(InsufficientBalanceException::class);
        $this->client->getNumber('wa', 73);
    }

    public function test_get_number_throws_no_numbers_exception(): void
    {
        $this->transport->setResponse(new Response(404, 'NO_NUMBERS'));

        $this->expectException(NoNumbersException::class);
        $this->client->getNumber('wa', 73);
    }

    public function test_get_number_v2_returns_array(): void
    {
        $json = '{"activationId":123,"phoneNumber":"447777777777","activationCost":1.50}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getNumberV2('wa', 73);

        $this->assertIsArray($result);
        $this->assertSame(123, $result['activationId']);
        $this->assertSame('447777777777', $result['phoneNumber']);
    }

    public function test_set_status_sends_id_and_status(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_READY'));

        $this->client->setStatus(123, ActivationStatus::READY);

        $url = $this->transport->lastUrl;
        $this->assertStringContainsString('action=setStatus', $url);
        $this->assertStringContainsString('id=123', $url);
        $this->assertStringContainsString('status=1', $url);
    }

    public function test_set_status_complete_returns_activation(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_ACTIVATION'));

        $result = $this->client->setStatus(123, ActivationStatus::COMPLETE);

        $this->assertSame('ACCESS_ACTIVATION', $result);
    }

    public function test_get_status_returns_status_response(): void
    {
        $this->transport->setResponse(new Response(200, 'STATUS_OK:123456'));

        $result = $this->client->getStatus(123);

        $this->assertSame('STATUS_OK', $result->status);
        $this->assertSame('123456', $result->code);
    }

    public function test_get_status_wait_code(): void
    {
        $this->transport->setResponse(new Response(200, 'STATUS_WAIT_CODE'));

        $result = $this->client->getStatus(123);

        $this->assertSame('STATUS_WAIT_CODE', $result->status);
        $this->assertNull($result->code);
    }

    public function test_get_status_v2_returns_array(): void
    {
        $json = '{"verificationType":0,"sms":{"code":"123456","text":"Your code"}}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getStatusV2(123);

        $this->assertIsArray($result);
        $this->assertSame(0, $result['verificationType']);
        $this->assertSame('123456', $result['sms']['code']);
    }

    public function test_get_countries_returns_array(): void
    {
        $json = '{"Brazil":{"id":73,"eng":"Brazil","visible":1}}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getCountries();

        $this->assertIsArray($result);
        $this->assertArrayHasKey('Brazil', $result);
        $this->assertSame(73, $result['Brazil']['id']);
    }

    public function test_get_services_list_returns_array(): void
    {
        $json = '{"status":"success","services":[{"code":"wa","name":"WhatsApp"}]}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getServicesList(73);

        $url = $this->transport->lastUrl;
        $this->assertStringContainsString('action=getServicesList', $url);
        $this->assertStringContainsString('country=73', $url);
    }

    public function test_get_operators_returns_array(): void
    {
        $json = '{"status":"success","countryOperators":["any","claro","vivo"]}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getOperators(73);

        $this->assertStringContainsString('action=getOperators', $this->transport->lastUrl);
        $this->assertSame(['any', 'claro', 'vivo'], $result);
    }

    public function test_get_prices_returns_array(): void
    {
        $json = '{"73":{"wa":{"cost":"1.50","count":"100"}}}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getPrices('wa', 73);

        $this->assertStringContainsString('action=getPrices', $this->transport->lastUrl);
        $this->assertSame('1.50', $result['73']['wa']['cost']);
    }

    public function test_get_prices_extended_returns_array(): void
    {
        $json = '{"73":{"wa":{"cnt":100,"cost":1.5}}}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getPricesExtended('wa', 73);

        $this->assertStringContainsString('action=getPricesExtended', $this->transport->lastUrl);
    }

    public function test_get_prices_verification_returns_array(): void
    {
        $json = '{"wa":{"73":{"count":100,"price":"1.50"}}}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getPricesVerification('wa');

        $this->assertStringContainsString('action=getPricesVerification', $this->transport->lastUrl);
    }

    public function test_get_numbers_status_returns_array(): void
    {
        $json = '{"tg_73":150,"wa_73":50}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getNumbersStatus(73);

        $this->assertStringContainsString('action=getNumbersStatus', $this->transport->lastUrl);
        $this->assertSame(150, $result['tg_73']);
    }

    public function test_get_top_countries_returns_array(): void
    {
        $json = '[{"country":"6","share":"29.74","rate":"61.73"}]';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getTopCountriesByService('wa');

        $this->assertStringContainsString('action=getListOfTopCountriesByService', $this->transport->lastUrl);
        $this->assertCount(1, $result);
    }

    public function test_get_active_activations_returns_array(): void
    {
        $json = '{"status":"success","activeActivations":[{"activationId":123}]}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getActiveActivations();

        $this->assertStringContainsString('action=getActiveActivations', $this->transport->lastUrl);
        $this->assertCount(1, $result);
    }

    public function test_check_extra_activation_returns_array(): void
    {
        $json = '{"status":"success","cost":200,"service":"tw","phone":777777777}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->checkExtraActivation(123);

        $this->assertStringContainsString('action=checkExtraActivation', $this->transport->lastUrl);
        $this->assertSame(200, $result['cost']);
    }

    public function test_get_extra_activation_returns_number_response(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_NUMBER:456:447777777777'));

        $result = $this->client->getExtraActivation(123);

        $this->assertInstanceOf(NumberResponse::class, $result);
        $this->assertSame(456, $result->activationId);
    }

    public function test_get_notifications_returns_array(): void
    {
        $json = '{"status":"success","notifications":[],"unreadCount":0}';
        $this->transport->setResponse(new Response(200, $json));

        $result = $this->client->getNotifications();

        $this->assertStringContainsString('action=getNotifications', $this->transport->lastUrl);
        $this->assertSame(0, $result['unreadCount']);
    }

    public function test_tracking_headers_are_sent(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50'));

        $this->client->getBalance();

        $headers = $this->transport->lastHeaders;
        $this->assertNotEmpty($headers['X-SDK-Version']);
        $this->assertSame('php', $headers['X-SDK-Language']);
        $this->assertNotEmpty($headers['X-SDK-Machine-Id']);
        $this->assertNotEmpty($headers['X-SDK-Timestamp']);
    }

    public function test_machine_id_is_stable_hash(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50'));

        $this->client->getBalance();
        $firstId = $this->transport->lastHeaders['X-SDK-Machine-Id'];

        $this->client->getBalance();
        $secondId = $this->transport->lastHeaders['X-SDK-Machine-Id'];

        $this->assertSame($firstId, $secondId);
        $this->assertSame(32, strlen($firstId));
    }

    public function test_get_rate_limit_info_returns_null_before_any_request(): void
    {
        $this->assertNull($this->client->getRateLimitInfo());
    }

    public function test_get_rate_limit_info_returns_headers_after_successful_request(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50', [
            'X-RateLimit-Limit' => '100',
            'X-RateLimit-Remaining' => '99',
        ]));

        $this->client->getBalance();

        $info = $this->client->getRateLimitInfo();
        $this->assertNotNull($info);
        $this->assertSame(100, $info->limit);
        $this->assertSame(99, $info->remaining);
    }

    public function test_get_rate_limit_info_updates_on_each_request(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50', [
            'X-RateLimit-Limit' => '100',
            'X-RateLimit-Remaining' => '99',
        ]));
        $this->client->getBalance();
        $this->assertSame(99, $this->client->getRateLimitInfo()->remaining);

        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50', [
            'X-RateLimit-Limit' => '100',
            'X-RateLimit-Remaining' => '98',
        ]));
        $this->client->getBalance();
        $this->assertSame(98, $this->client->getRateLimitInfo()->remaining);
    }

    public function test_get_rate_limit_info_returns_null_when_headers_absent(): void
    {
        $this->transport->setResponse(new Response(200, 'ACCESS_BALANCE:10.50'));

        $this->client->getBalance();

        $this->assertNull($this->client->getRateLimitInfo());
    }

    public function test_http_429_throws_rate_limit_exception_with_limit_and_remaining(): void
    {
        $this->transport->setResponse(new Response(429, 'BANNED', [
            'Retry-After' => '60',
            'X-RateLimit-Limit' => '100',
            'X-RateLimit-Remaining' => '0',
        ]));

        try {
            $this->client->getBalance();
            $this->fail('Expected RateLimitException was not thrown');
        } catch (RateLimitException $e) {
            $this->assertSame(60, $e->retryAfter);
            $this->assertSame(100, $e->rateLimitLimit);
            $this->assertSame(0, $e->rateLimitRemaining);
        }
    }

    public function test_http_429_throws_rate_limit_exception_without_rate_limit_headers(): void
    {
        $this->transport->setResponse(new Response(429, 'BANNED', [
            'Retry-After' => '30',
        ]));

        try {
            $this->client->getBalance();
            $this->fail('Expected RateLimitException was not thrown');
        } catch (RateLimitException $e) {
            $this->assertSame(30, $e->retryAfter);
            $this->assertNull($e->rateLimitLimit);
            $this->assertNull($e->rateLimitRemaining);
        }
    }

    public function test_rate_limit_info_populated_even_on_429(): void
    {
        $this->transport->setResponse(new Response(429, 'BANNED', [
            'Retry-After' => '60',
            'X-RateLimit-Limit' => '100',
            'X-RateLimit-Remaining' => '0',
        ]));

        try {
            $this->client->getBalance();
        } catch (RateLimitException $e) {
        }

        $info = $this->client->getRateLimitInfo();
        $this->assertNotNull($info);
        $this->assertSame(100, $info->limit);
        $this->assertSame(0, $info->remaining);
    }

    public function test_http_403_banned_throws_authentication_exception_not_rate_limit(): void
    {
        $this->transport->setResponse(new Response(403, 'BANNED'));

        $this->expectException(AuthenticationException::class);
        $this->client->getBalance();
    }
}

class MockTransport implements TransportInterface
{
    public ?string $lastUrl = null;
    public array $lastHeaders = [];
    private Response $response;

    public function setResponse(Response $response): void
    {
        $this->response = $response;
    }

    public function send(string $url, array $headers = []): Response
    {
        $this->lastUrl = $url;
        $this->lastHeaders = [];
        foreach ($headers as $header) {
            if (preg_match('/^([^:]+):\s*(.+)$/', $header, $m)) {
                $this->lastHeaders[$m[1]] = $m[2];
            }
        }
        return $this->response;
    }
}
