<?php

/**
 * Amazon Rate Limiter Test Script
 *
 * This script tests the rate limiter implementation to verify:
 * 1. Counter resets properly every second
 * 2. Rate limiting works correctly
 * 3. No double-counting of requests
 *
 * Usage: php test_rate_limiter.php
 */

require __DIR__.'/vendor/autoload.php';

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

// Bootstrap Laravel application
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Color output helpers
function colorOutput($text, $color = 'green') {
    $colors = [
        'green' => "\033[0;32m",
        'red' => "\033[0;31m",
        'yellow' => "\033[0;33m",
        'blue' => "\033[0;34m",
        'cyan' => "\033[0;36m",
        'reset' => "\033[0m"
    ];
    return $colors[$color] . $text . $colors['reset'];
}

function testHeader($title) {
    echo "\n" . colorOutput("═══════════════════════════════════════════════════════", 'cyan') . "\n";
    echo colorOutput("  $title", 'cyan') . "\n";
    echo colorOutput("═══════════════════════════════════════════════════════", 'cyan') . "\n\n";
}

function testResult($passed, $message) {
    $status = $passed ? colorOutput("✓ PASS", 'green') : colorOutput("✗ FAIL", 'red');
    echo "[$status] $message\n";
}

// Initialize services
$rateLimiter = app(\App\Services\AmazonRateLimiter::class);
$amazonApiService = app(\App\Services\AmazonApiService::class);
$clientId = 'amazon_global';

echo colorOutput("\n╔══════════════════════════════════════════════════════════╗\n", 'blue');
echo colorOutput("║     Amazon Rate Limiter - Comprehensive Test Suite      ║\n", 'blue');
echo colorOutput("╚══════════════════════════════════════════════════════════╝\n", 'blue');

// Clear any existing cache
$rateLimiter->reset($clientId);
sleep(1); // Ensure clean slate

// ==================== TEST 1: Basic Configuration ====================
testHeader("TEST 1: Configuration Check");

$stats = $rateLimiter->getStats($clientId);
echo "Max Requests: " . colorOutput($stats['max_requests'], 'yellow') . "\n";
echo "Effective Limit: " . colorOutput($stats['effective_limit'], 'yellow') . "\n";
echo "Time Window: " . colorOutput($stats['time_window'] . " second(s)", 'yellow') . "\n";
echo "Safety Margin: " . colorOutput($stats['max_requests'] - $stats['effective_limit'], 'yellow') . "\n\n";

testResult($stats['effective_limit'] == 8, "Effective limit is 8 requests/second");
testResult($stats['time_window'] == 1, "Time window is 1 second");

// ==================== TEST 2: Basic Rate Limiting ====================
testHeader("TEST 2: Basic Rate Limiting");

$rateLimiter->reset($clientId);
sleep(1);

$successCount = 0;
for ($i = 1; $i <= 10; $i++) {
    if ($rateLimiter->canMakeRequest($clientId)) {
        $successCount++;
        echo colorOutput(".", 'green');
    } else {
        echo colorOutput("X", 'red');
    }
}
echo "\n\n";

testResult($successCount == 8, "Exactly 8 requests allowed (got $successCount)");
testResult($successCount < 10, "Requests 9 and 10 were blocked");

// ==================== TEST 3: Counter Reset After 1 Second ====================
testHeader("TEST 3: Counter Reset After 1 Second");

$rateLimiter->reset($clientId);
sleep(1);

// Fill up to limit
for ($i = 0; $i < 8; $i++) {
    $rateLimiter->canMakeRequest($clientId);
}

$statsBeforeWait = $rateLimiter->getStats($clientId);
echo "Requests before wait: " . colorOutput($statsBeforeWait['current_requests'], 'yellow') . "\n";

// Check that we're at limit
$canMakeBefore = $rateLimiter->canMakeRequest($clientId);
testResult(!$canMakeBefore, "Rate limit reached (9th request blocked)");

echo "Waiting 2 seconds for counter to reset...\n";
sleep(2);

$statsAfterWait = $rateLimiter->getStats($clientId);
echo "Requests after wait: " . colorOutput($statsAfterWait['current_requests'], 'yellow') . "\n";

// Try making a request after reset
$canMakeAfter = $rateLimiter->canMakeRequest($clientId);
testResult($canMakeAfter, "Counter reset - new request allowed");
testResult($statsAfterWait['current_requests'] <= 1, "Counter properly reset to 0 or near 0");

// ==================== TEST 4: Rapid Fire Test (Simulating Concurrent Orders) ====================
testHeader("TEST 4: Rapid Fire Test (Simulating Concurrent Orders)");

$rateLimiter->reset($clientId);
sleep(1);

$results = [];
$startTime = microtime(true);

// Try 15 requests as fast as possible
for ($i = 1; $i <= 15; $i++) {
    $canMake = $rateLimiter->canMakeRequest($clientId);
    $results[] = [
        'request' => $i,
        'allowed' => $canMake,
        'time' => microtime(true) - $startTime
    ];
    usleep(10000); // 10ms between requests to simulate near-concurrent
}

$allowedCount = count(array_filter($results, function($r) { return $r['allowed']; }));
$blockedCount = count(array_filter($results, function($r) { return !$r['allowed']; }));

echo "\nResults:\n";
foreach ($results as $result) {
    $status = $result['allowed'] ? colorOutput("✓", 'green') : colorOutput("✗", 'red');
    echo sprintf("  Request #%2d at %.3fs: %s\n", $result['request'], $result['time'], $status);
}

echo "\nSummary:\n";
echo "  Allowed: " . colorOutput($allowedCount, 'green') . "\n";
echo "  Blocked: " . colorOutput($blockedCount, 'red') . "\n\n";

testResult($allowedCount == 8, "Exactly 8 requests allowed in rapid fire (got $allowedCount)");

// ==================== TEST 5: No Double Counting (Nested Calls) ====================
testHeader("TEST 5: No Double Counting Check");

$rateLimiter->reset($clientId);
sleep(1);

// Simulate the pattern: outer executeWithRetry -> getAccessToken -> should not double count
$testCallCount = 0;
$testCall = function() use (&$testCallCount) {
    $testCallCount++;
    // Simulate token refresh happening inside
    return "success";
};

try {
    // This simulates what happens in createOneClickShipment
    $result = $rateLimiter->executeWithRetry($clientId, $testCall);
    $statsAfterCall = $rateLimiter->getStats($clientId);

    echo "Stats after one executeWithRetry call:\n";
    echo "  Current requests: " . colorOutput($statsAfterCall['current_requests'], 'yellow') . "\n";
    echo "  Available requests: " . colorOutput($statsAfterCall['available_requests'], 'yellow') . "\n\n";

    testResult($statsAfterCall['current_requests'] == 1, "Only 1 slot consumed for executeWithRetry call");
    testResult($testCallCount == 1, "Callback executed exactly once");
} catch (\Exception $e) {
    testResult(false, "Exception during executeWithRetry test: " . $e->getMessage());
}

// ==================== TEST 6: Cache Expiry Timing ====================
testHeader("TEST 6: Cache Expiry Timing Test");

$rateLimiter->reset($clientId);
sleep(1);

// Make one request and check cache behavior
$rateLimiter->canMakeRequest($clientId);
$t1 = time();
echo "Request made at: " . date('H:i:s', $t1) . "\n";

$stats1 = $rateLimiter->getStats($clientId);
echo "Counter value: " . colorOutput($stats1['current_requests'], 'yellow') . "\n";

// Check immediately
$cacheKey = 'amazon_api_' . $clientId;
$cachedValue = Cache::get($cacheKey);
echo "Cached value (immediate): " . colorOutput($cachedValue ?? 'null', 'yellow') . "\n";

// Wait 0.5 seconds and check again
usleep(500000);
$cachedValueHalf = Cache::get($cacheKey);
echo "Cached value (0.5s later): " . colorOutput($cachedValueHalf ?? 'null', 'yellow') . "\n";

// Wait full second and check
sleep(1);
$cachedValue1s = Cache::get($cacheKey);
echo "Cached value (1.5s later): " . colorOutput($cachedValue1s ?? 'null', 'yellow') . "\n";

testResult($cachedValue == 1, "Cache set immediately after request");
testResult($cachedValue1s === null || $cachedValue1s === 0, "Cache expired after TTL");

// ==================== TEST 7: Token Status Check ====================
testHeader("TEST 7: Token Status Check");

try {
    $apiStatus = $amazonApiService->getApiStatus();

    echo "Rate Limiter Stats:\n";
    echo "  Current requests: " . colorOutput($apiStatus['rate_limiter_stats']['current_requests'], 'yellow') . "\n";
    echo "  Available requests: " . colorOutput($apiStatus['rate_limiter_stats']['available_requests'], 'yellow') . "\n";

    echo "\nToken Status:\n";
    echo "  Status: " . colorOutput($apiStatus['token_status']['status'], 'yellow') . "\n";
    if (isset($apiStatus['token_status']['expires_in_minutes'])) {
        echo "  Expires in: " . colorOutput($apiStatus['token_status']['expires_in_minutes'] . " minutes", 'yellow') . "\n";
    }

    testResult(true, "API status retrieved successfully");
} catch (\Exception $e) {
    testResult(false, "Failed to get API status: " . $e->getMessage());
}

// ==================== TEST 8: Multiple Time Windows ====================
testHeader("TEST 8: Multiple Time Windows Test");

$rateLimiter->reset($clientId);
sleep(1);

echo "Testing request distribution across 3 seconds...\n\n";

$windowResults = [];
for ($window = 1; $window <= 3; $window++) {
    echo "Window $window: ";
    $allowed = 0;

    for ($i = 1; $i <= 10; $i++) {
        if ($rateLimiter->canMakeRequest($clientId)) {
            $allowed++;
            echo colorOutput("✓", 'green');
        } else {
            echo colorOutput("✗", 'red');
        }
    }

    $windowResults[$window] = $allowed;
    echo " ($allowed allowed)\n";

    if ($window < 3) {
        sleep(1); // Wait for next window
    }
}

echo "\n";
$allWindowsCorrect = true;
foreach ($windowResults as $window => $count) {
    $correct = ($count == 8);
    $allWindowsCorrect = $allWindowsCorrect && $correct;
    testResult($correct, "Window $window: 8 requests allowed (got $count)");
}

testResult($allWindowsCorrect, "All windows behave consistently");

// ==================== FINAL SUMMARY ====================
echo "\n" . colorOutput("═══════════════════════════════════════════════════════", 'blue') . "\n";
echo colorOutput("                    TEST SUMMARY                          ", 'blue') . "\n";
echo colorOutput("═══════════════════════════════════════════════════════", 'blue') . "\n\n";

$finalStats = $rateLimiter->getStats($clientId);
echo "Final Rate Limiter State:\n";
echo "  Current requests: " . colorOutput($finalStats['current_requests'], 'yellow') . "\n";
echo "  Available requests: " . colorOutput($finalStats['available_requests'], 'yellow') . "\n";
echo "  Max requests: " . colorOutput($finalStats['max_requests'], 'yellow') . "\n";
echo "  Effective limit: " . colorOutput($finalStats['effective_limit'], 'yellow') . "\n\n";

echo colorOutput("✓ Testing Complete!\n\n", 'green');
echo "Review the test results above. All tests should show " . colorOutput("✓ PASS", 'green') . "\n";
echo "If any tests show " . colorOutput("✗ FAIL", 'red') . ", investigate the rate limiter configuration.\n\n";

// Cleanup
$rateLimiter->reset($clientId);
