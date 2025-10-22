<?php

require __DIR__.'/vendor/autoload.php';

$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "Amazon Rate Limiter Configuration\n";
echo "==================================\n\n";

$maxTps = config('amazon.rate_limiting.max_requests_per_second');
$safetyMargin = config('amazon.rate_limiting.safety_margin');
$effectiveTps = $maxTps - $safetyMargin;

echo "Max TPS: $maxTps\n";
echo "Safety Margin: $safetyMargin\n";
echo "Effective TPS: $effectiveTps\n\n";

echo "Capacity:\n";
echo "  - Per Second: $effectiveTps orders\n";
echo "  - Per Minute: " . ($effectiveTps * 60) . " orders\n";
echo "  - Per Hour: " . ($effectiveTps * 3600) . " orders\n\n";

// Test with rate limiter instance
$rateLimiter = app(\App\Services\AmazonRateLimiter::class);
$stats = $rateLimiter->getStats('amazon_global');

echo "Rate Limiter Stats:\n";
echo "  - Max Requests: {$stats['max_requests']}\n";
echo "  - Effective Limit: {$stats['effective_limit']}\n";
echo "  - Current Requests: {$stats['current_requests']}\n";
echo "  - Available Requests: {$stats['available_requests']}\n";
