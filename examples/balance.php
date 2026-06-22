<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use VirtualSMS\VirtualSMSClient;

$client = new VirtualSMSClient('YOUR_API_KEY', 'https://api.virtualsms.de');

try {
    $balance = $client->getBalance();
    echo "Current balance: $" . number_format($balance->balance, 2) . PHP_EOL;
} catch (\VirtualSMS\Exceptions\VirtualSMSException $e) {
    echo "Error: " . $e->getMessage() . " (code: {$e->errorCode})" . PHP_EOL;
}
