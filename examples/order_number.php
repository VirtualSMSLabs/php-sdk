<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';

use VirtualSMS\VirtualSMSClient;

$client = new VirtualSMSClient('YOUR_API_KEY', 'https://api.virtualsms.de');

try {
    $number = $client->getNumber('wa', 73, maxPrice: 2.00);
    echo "Activation ID: {$number->activationId}" . PHP_EOL;
    echo "Phone Number: {$number->phoneNumber}" . PHP_EOL;
} catch (\VirtualSMS\Exceptions\InsufficientBalanceException $e) {
    echo "Not enough balance." . PHP_EOL;
} catch (\VirtualSMS\Exceptions\NoNumbersException $e) {
    echo "No numbers available." . PHP_EOL;
} catch (\VirtualSMS\Exceptions\VirtualSMSException $e) {
    echo "Error: " . $e->getMessage() . PHP_EOL;
}
