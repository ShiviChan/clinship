<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\AmazonRateLimiter;
use Illuminate\Support\Facades\Log;

class TestAmazonRateLimit extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:test-rate-limit {--requests=15 : Number of test requests to make}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Test Amazon API rate limiting with simulated requests';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $rateLimiter = app(AmazonRateLimiter::class);
        $clientId = 'amazon_global';
        $requestCount = (int) $this->option('requests');

        $this->info("Testing Amazon API rate limiter with {$requestCount} requests...");
        $this->info('Expected behavior: Max 10 requests per second with 102ms intervals');
        
        // Reset counters first
        $rateLimiter->reset($clientId);
        
        $startTime = microtime(true);
        $successCount = 0;
        $failedCount = 0;
        $retrySuccessCount = 0;
        
        for ($i = 1; $i <= $requestCount; $i++) {
            $requestStartTime = microtime(true);
            
            if ($rateLimiter->canMakeRequest($clientId)) {
                $successCount++;
                $this->info("Request {$i}: ✓ ALLOWED");
            } else {
                $this->comment("Request {$i}: ✗ BLOCKED - Attempting retry...");
                if ($rateLimiter->waitAndRetry($clientId, 1)) {
                    $retrySuccessCount++;
                    $this->info("Request {$i}: ✓ ALLOWED after retry");
                } else {
                    $failedCount++;
                    $this->error("Request {$i}: ✗ FAILED after retry");
                }
            }
            
            $requestDuration = (microtime(true) - $requestStartTime) * 1000;
            $stats = $rateLimiter->getStats($clientId);
            
            $this->line("  └─ Duration: " . round($requestDuration, 2) . "ms | " .
                       "Current: {$stats['current_requests']}/{$stats['max_requests']} | " .
                       "Utilization: " . round($stats['utilization_percent'], 1) . "%");
            
            // Small delay between requests to simulate real usage
            usleep(50000); // 50ms
        }
        
        $totalDuration = (microtime(true) - $startTime);
        $actualTPS = $requestCount / $totalDuration;
        
        $this->info('');
        $this->info('=== Test Results ===');
        $this->info("Total requests: {$requestCount}");
        $this->info("Successful (immediate): {$successCount}");
        $this->info("Successful (after retry): {$retrySuccessCount}");
        $this->info("Failed: {$failedCount}");
        $this->info("Total duration: " . round($totalDuration, 2) . " seconds");
        $this->info("Actual TPS: " . round($actualTPS, 2));
        $this->info("Target TPS: 10.0");
        
        if ($actualTPS <= 10.5) { // Allow small margin for testing overhead
            $this->info('✓ Rate limiting is working correctly!');
        } else {
            $this->error('✗ Rate limiting may not be working properly - TPS too high');
        }
        
        return 0;
    }
}