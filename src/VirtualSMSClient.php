<?php

declare(strict_types=1);

namespace VirtualSMS;

use VirtualSMS\Constants\ActivationStatus;
use VirtualSMS\Exceptions\RateLimitException;
use VirtualSMS\Exceptions\VirtualSMSException;
use VirtualSMS\Parser\TextResponseParser;
use VirtualSMS\Parser\ParsedResponse;
use VirtualSMS\Response\BalanceResponse;
use VirtualSMS\Response\NumberResponse;
use VirtualSMS\Response\RateLimitInfo;
use VirtualSMS\Response\StatusResponse;
use VirtualSMS\Transport\TransportInterface;
use VirtualSMS\Transport\CurlTransport;
use VirtualSMS\Transport\Response;

class VirtualSMSClient
{
    public const VERSION = '1.1.0';
    public const SDK_LANGUAGE = 'php';

    private string $apiKey;
    private string $baseUrl;
    private TransportInterface $transport;
    private TextResponseParser $parser;
    private string $machineId;
    private ?RateLimitInfo $rateLimitInfo = null;

    public function __construct(
        string $apiKey,
        string $baseUrl = 'https://api.virtualsms.de',
        ?TransportInterface $transport = null
    ) {
        $this->apiKey = $apiKey;
        $this->baseUrl = rtrim($baseUrl, '/');
        $this->transport = $transport ?? new CurlTransport();
        $this->parser = new TextResponseParser();
        $this->machineId = substr(hash('sha256', php_uname() . PHP_SAPI), 0, 32);
    }

    public function getRateLimitInfo(): ?RateLimitInfo
    {
        return $this->rateLimitInfo;
    }

    public function getBalance(): BalanceResponse
    {
        $response = $this->callApi('getBalance');
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return new BalanceResponse($parsed->data['balance']);
    }

    public function getCountries(?string $poolProvider = null): array
    {
        $response = $this->callApi('getCountries', ['poolProvider' => $poolProvider]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getServicesList(?int $country = null, ?string $lang = null): array
    {
        $response = $this->callApi('getServicesList', [
            'country' => $country,
            'lang' => $lang,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getOperators(int $country, ?string $poolProvider = null): array
    {
        $response = $this->callApi('getOperators', [
            'country' => $country,
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        $decoded = $parsed->data['decoded'];
        return $decoded['countryOperators'] ?? $decoded;
    }

    public function getPrices(?string $service = null, ?int $country = null, ?string $poolProvider = null): array
    {
        $response = $this->callApi('getPrices', [
            'service' => $service,
            'country' => $country,
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getPricesExtended(?string $service = null, ?int $country = null, ?bool $freePrice = null, ?string $poolProvider = null): array
    {
        $response = $this->callApi('getPricesExtended', [
            'service' => $service,
            'country' => $country,
            'freePrice' => $freePrice === null ? null : ($freePrice ? 'true' : 'false'),
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getPricesVerification(?string $service = null, ?string $poolProvider = null): array
    {
        $response = $this->callApi('getPricesVerification', [
            'service' => $service,
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getNumbersStatus(int $country, ?string $operator = null, ?string $poolProvider = null): array
    {
        $response = $this->callApi('getNumbersStatus', [
            'country' => $country,
            'operator' => $operator,
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getNumber(
        string $service,
        int $country,
        ?float $maxPrice = null,
        ?string $operator = null,
        ?string $phoneException = null,
        ?bool $forward = null,
        ?int $activationType = null,
        ?string $language = null,
        ?bool $useCashBack = null,
        ?string $userId = null,
        ?string $ref = null,
        ?string $poolProvider = null
    ): NumberResponse {
        $response = $this->callApi('getNumber', [
            'service' => $service,
            'country' => $country,
            'maxPrice' => $maxPrice,
            'operator' => $operator,
            'phoneException' => $phoneException,
            'forward' => $forward === null ? null : ($forward ? '1' : '0'),
            'activationType' => $activationType,
            'language' => $language,
            'useCashBack' => $useCashBack === null ? null : ($useCashBack ? 'true' : 'false'),
            'userId' => $userId,
            'ref' => $ref,
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return new NumberResponse(
            $parsed->data['activationId'],
            $parsed->data['phoneNumber']
        );
    }

    public function getNumberV2(
        string $service,
        int $country,
        ?float $maxPrice = null,
        ?string $operator = null,
        ?string $phoneException = null,
        ?bool $forward = null,
        ?int $activationType = null,
        ?string $language = null,
        ?bool $useCashBack = null,
        ?string $userId = null,
        ?string $ref = null,
        ?string $orderId = null,
        ?string $poolProvider = null
    ): array {
        $response = $this->callApi('getNumberV2', [
            'service' => $service,
            'country' => $country,
            'maxPrice' => $maxPrice,
            'operator' => $operator,
            'phoneException' => $phoneException,
            'forward' => $forward === null ? null : ($forward ? '1' : '0'),
            'activationType' => $activationType,
            'language' => $language,
            'useCashBack' => $useCashBack === null ? null : ($useCashBack ? 'true' : 'false'),
            'userId' => $userId,
            'ref' => $ref,
            'orderId' => $orderId,
            'poolProvider' => $poolProvider,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function setStatus(int $id, int $status): string
    {
        $response = $this->callApi('setStatus', [
            'id' => $id,
            'status' => $status,
        ]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['status'];
    }

    public function getStatus(int $id): StatusResponse
    {
        $response = $this->callApi('getStatus', ['id' => $id]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return new StatusResponse(
            $parsed->data['status'],
            $parsed->data['code'] ?? null,
            $parsed->data['smsText'] ?? null
        );
    }

    public function getStatusV2(int $id): array
    {
        $response = $this->callApi('getStatusV2', ['id' => $id]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getActiveActivations(): array
    {
        $response = $this->callApi('getActiveActivations');
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        $decoded = $parsed->data['decoded'];
        return $decoded['activeActivations'] ?? [];
    }

    public function checkExtraActivation(int $id): array
    {
        $response = $this->callApi('checkExtraActivation', ['id' => $id]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getExtraActivation(int $id): NumberResponse
    {
        $response = $this->callApi('getExtraActivation', ['id' => $id]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return new NumberResponse(
            $parsed->data['activationId'],
            $parsed->data['phoneNumber']
        );
    }

    public function getTopCountriesByService(string $service): array
    {
        $response = $this->callApi('getListOfTopCountriesByService', ['service' => $service]);
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    public function getNotifications(): array
    {
        $response = $this->callApi('getNotifications');
        $parsed = $this->parser->parse($response->body);

        $this->ensureSuccess($parsed, $response);

        return $parsed->data['decoded'];
    }

    private function callApi(string $action, array $params = []): Response
    {
        $queryParams = array_merge([
            'api_key' => $this->apiKey,
            'action' => $action,
        ], array_filter($params, fn($v) => $v !== null));

        $url = $this->baseUrl . '/stubs/handler_api?' . http_build_query($queryParams);
        $headers = $this->buildHeaders();

        $response = $this->transport->send($url, $headers);

        $this->rateLimitInfo = $this->extractRateLimitInfo($response->headers);

        return $response;
    }

    private function extractRateLimitInfo(array $headers): ?RateLimitInfo
    {
        $limit = $headers['X-RateLimit-Limit'] ?? null;
        $remaining = $headers['X-RateLimit-Remaining'] ?? null;

        if ($limit === null && $remaining === null) {
            return null;
        }

        return new RateLimitInfo(
            (int) ($limit ?? 0),
            (int) ($remaining ?? 0),
        );
    }

    private function buildHeaders(): array
    {
        return [
            'X-SDK-Version: ' . self::VERSION,
            'X-SDK-Language: ' . self::SDK_LANGUAGE,
            'X-SDK-Machine-Id: ' . $this->machineId,
            'X-SDK-Timestamp: ' . gmdate('c'),
        ];
    }

    private function ensureSuccess(ParsedResponse $parsed, Response $response): void
    {
        if (!$parsed->isSuccess) {
            $retryAfter = null;
            $rateLimitLimit = null;
            $rateLimitRemaining = null;

            if (isset($response->headers['Retry-After'])) {
                $retryAfter = (int) $response->headers['Retry-After'];
            }
            if (isset($response->headers['X-RateLimit-Limit'])) {
                $rateLimitLimit = (int) $response->headers['X-RateLimit-Limit'];
            }
            if (isset($response->headers['X-RateLimit-Remaining'])) {
                $rateLimitRemaining = (int) $response->headers['X-RateLimit-Remaining'];
            }

            $errorCode = $parsed->errorCode ?? 'UNKNOWN';

            if ($response->statusCode === 429) {
                throw new RateLimitException(
                    VirtualSMSException::messageForCode($errorCode),
                    $errorCode,
                    $response->statusCode,
                    $retryAfter ?? 0,
                    $rateLimitLimit,
                    $rateLimitRemaining,
                );
            }

            throw VirtualSMSException::fromErrorCode(
                $errorCode,
                $response->statusCode,
                $retryAfter,
            );
        }
    }
}
