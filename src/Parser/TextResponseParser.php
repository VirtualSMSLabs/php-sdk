<?php

declare(strict_types=1);

namespace VirtualSMS\Parser;

class TextResponseParser
{
    private const ERROR_CODES = [
        'BAD_KEY', 'BANNED', 'NO_BALANCE', 'NO_NUMBERS', 'WRONG_SERVICE',
        'WRONG_COUNTRY', 'NO_ACTIVATION', 'BAD_ACTION', 'BAD_STATUS',
        'EARLY_CANCEL_DENIED', 'WRONG_ACTIVATION_ID', 'RENEW_ACTIVATION_NOT_AVAILABLE',
        'PURCHASE_RESTRICTED', 'SERVICE_RESTRICTED', 'CONCURRENT_LIMIT',
        'NO_PRICES', 'INVALID_PROVIDER', 'ERROR_SQL', 'NO_METRICS',
        'NO_ACTIVATIONS', 'NEW_ACTIVATION_IMPOSSIBLE', 'SIM_OFFLINE',
        'WRONG_EXCEPTION_PHONE', 'WRONG_SECURITY',
    ];

    public function parse(string $body): ParsedResponse
    {
        $body = trim($body);

        if ($body === '') {
            return new ParsedResponse(false, errorCode: 'UNKNOWN', errorMessage: 'Empty response body.');
        }

        $jsonDecoded = json_decode($body, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($jsonDecoded)) {
            return $this->parseJson($jsonDecoded, $body);
        }

        if (str_starts_with($body, 'ACCESS_BALANCE:')) {
            $balance = (float) substr($body, strlen('ACCESS_BALANCE:'));
            return new ParsedResponse(true, 'balance', ['balance' => $balance]);
        }

        if (str_starts_with($body, 'ACCESS_NUMBER:')) {
            $parts = explode(':', $body, 3);
            if (count($parts) === 3) {
                return new ParsedResponse(true, 'number', [
                    'activationId' => (int) $parts[1],
                    'phoneNumber' => $parts[2],
                ]);
            }
        }

        if (str_starts_with($body, 'STATUS_OK:')) {
            $code = substr($body, strlen('STATUS_OK:'));
            return new ParsedResponse(true, 'status', [
                'status' => 'STATUS_OK',
                'code' => $code !== '' ? $code : null,
                'smsText' => null,
            ]);
        }

        if ($body === 'STATUS_OK') {
            return new ParsedResponse(true, 'status', [
                'status' => 'STATUS_OK',
                'code' => null,
                'smsText' => null,
            ]);
        }

        if (str_starts_with($body, 'FULL_SMS:')) {
            $smsText = substr($body, strlen('FULL_SMS:'));
            return new ParsedResponse(true, 'status', [
                'status' => 'FULL_SMS',
                'code' => null,
                'smsText' => $smsText,
            ]);
        }

        $statusTypes = ['STATUS_WAIT_CODE', 'STATUS_WAIT_RETRY', 'STATUS_CANCEL'];
        foreach ($statusTypes as $status) {
            if ($body === $status) {
                return new ParsedResponse(true, 'status', [
                    'status' => $status,
                    'code' => null,
                    'smsText' => null,
                ]);
            }
        }

        $setStatusTypes = ['ACCESS_READY', 'ACCESS_RETRY_GET', 'ACCESS_ACTIVATION', 'ACCESS_CANCEL'];
        foreach ($setStatusTypes as $status) {
            if ($body === $status) {
                return new ParsedResponse(true, 'set_status', ['status' => $status]);
            }
        }

        $errorCode = $this->detectErrorCode($body);
        if ($errorCode !== null) {
            return new ParsedResponse(false, errorCode: $errorCode);
        }

        return new ParsedResponse(false, errorCode: 'UNKNOWN', errorMessage: $body);
    }

    private function parseJson(array $decoded, string $raw): ParsedResponse
    {
        if (isset($decoded['status']) && $decoded['status'] === 'error') {
            $errorCode = $decoded['errorCode'] ?? 'UNKNOWN';
            $errorMessage = $decoded['error'] ?? 'Unknown error.';
            return new ParsedResponse(false, errorCode: $errorCode, errorMessage: $errorMessage);
        }

        return new ParsedResponse(true, 'json', [
            'raw' => $raw,
            'decoded' => $decoded,
        ]);
    }

    private function detectErrorCode(string $body): ?string
    {
        foreach (self::ERROR_CODES as $code) {
            if ($body === $code) {
                return $code;
            }
        }

        return null;
    }
}
