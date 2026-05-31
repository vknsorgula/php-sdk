<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use VknSorgula\Client;
use VknSorgula\Exception\ApiException;

$client = new Client(getenv('VKN_API_KEY') ?: 'YOUR_API_KEY');

try {
    $company = $client->company('0123456789');
    print_r($company);
} catch (ApiException $e) {
    echo 'Hata: ' . $e->getMessage() . PHP_EOL;
}
