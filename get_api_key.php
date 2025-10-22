<?php
require __DIR__ . '/vendor/autoload.php';

$app = require_once __DIR__ . '/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$user = App\User::where('is_active', 1)->where('is_searchable', 1)->first();

if ($user) {
    echo "Customer Code: " . $user->username . "\n";
    echo "API Key: " . $user->api_key . "\n";
} else {
    echo "No active users found\n";
}
