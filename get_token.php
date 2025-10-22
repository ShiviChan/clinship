<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$client = App\Client::first();

if ($client) {
    echo $client->api_token;
} else {
    echo "No clients found";
}
