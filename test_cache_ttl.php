<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\Cache;

echo "Testing Cache TTL Behavior\n";
echo "==========================\n\n";

// Test 1: Fractional minute TTL
echo "Test 1: Setting cache with 1/60 minute TTL (1 second)\n";
Cache::put('test_key_1', 'test_value', 1/60);
echo "Value immediately: " . Cache::get('test_key_1', 'null') . "\n";
sleep(2);
echo "Value after 2 seconds: " . Cache::get('test_key_1', 'null') . "\n\n";

// Test 2: Integer 1 TTL (should be 1 minute)
echo "Test 2: Setting cache with integer 1 TTL (should be 1 minute in Laravel 5.4)\n";
Cache::put('test_key_2', 'test_value', 1);
echo "Value immediately: " . Cache::get('test_key_2', 'null') . "\n";
sleep(2);
echo "Value after 2 seconds: " . Cache::get('test_key_2', 'null') . "\n\n";

// Test 3: Using Carbon/DateTime
echo "Test 3: Setting cache with DateTime +1 second\n";
$expiresAt = \Carbon\Carbon::now()->addSeconds(1);
Cache::put('test_key_3', 'test_value', $expiresAt);
echo "Value immediately: " . Cache::get('test_key_3', 'null') . "\n";
sleep(2);
echo "Value after 2 seconds: " . Cache::get('test_key_3', 'null') . "\n\n";

echo "Current cache driver: " . env('CACHE_DRIVER') . "\n";
