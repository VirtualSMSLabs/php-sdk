<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use VirtualSMS\VirtualSMSClient;
use VirtualSMS\Constants\ActivationStatus;
use VirtualSMS\Exceptions\VirtualSMSException;

$client = new VirtualSMSClient('YOUR_API_KEY', 'https://api.virtualsms.de');

try {
    echo "=== Step 1: Check Balance ===" . PHP_EOL;
    $balance = $client->getBalance();
    echo "Balance: $" . number_format($balance->balance, 2) . PHP_EOL . PHP_EOL;

    echo "=== Step 2: Check Prices ===" . PHP_EOL;
    $prices = $client->getPrices('wa', 73);
    if (isset($prices['73']['wa'])) {
        $price = $prices['73']['wa'];
        echo "WhatsApp in Brazil: $" . $price['cost'] . " ({$price['count']} available)" . PHP_EOL;
    }
    echo PHP_EOL;

    echo "=== Step 3: Order Number ===" . PHP_EOL;
    $number = $client->getNumber('wa', 73, maxPrice: 2.00);
    echo "Got number: {$number->phoneNumber} (activation #{$number->activationId})" . PHP_EOL . PHP_EOL;

    echo "=== Step 4: Set Status Ready ===" . PHP_EOL;
    $client->setStatus($number->activationId, ActivationStatus::READY);
    echo "Status set to READY (waiting for SMS)" . PHP_EOL . PHP_EOL;

    echo "=== Step 5: Poll for SMS Code ===" . PHP_EOL;
    $maxAttempts = 30;
    $code = null;
    for ($i = 0; $i < $maxAttempts; $i++) {
        sleep(5);
        $status = $client->getStatus($number->activationId);
        echo "Attempt " . ($i + 1) . ": {$status->status}" . PHP_EOL;
        if ($status->code !== null) {
            $code = $status->code;
            break;
        }
        if ($status->status === 'STATUS_CANCEL') {
            echo "Activation was cancelled." . PHP_EOL;
            exit(1);
        }
    }

    if ($code !== null) {
        echo PHP_EOL . "=== SMS Code Received: $code ===" . PHP_EOL . PHP_EOL;
        echo "=== Step 6: Complete Activation ===" . PHP_EOL;
        $client->setStatus($number->activationId, ActivationStatus::COMPLETE);
        echo "Activation completed." . PHP_EOL;
    } else {
        echo PHP_EOL . "No SMS received after $maxAttempts attempts." . PHP_EOL;
        $client->setStatus($number->activationId, ActivationStatus::CANCEL);
        echo "Activation cancelled." . PHP_EOL;
    }

} catch (VirtualSMSException $e) {
    echo "Error: " . $e->getMessage() . " (code: {$e->errorCode}, http: {$e->httpStatus})" . PHP_EOL;
    exit(1);
}
