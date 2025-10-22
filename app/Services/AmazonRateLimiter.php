<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AmazonRateLimiter
{
    protected $prefix = 'amazon_api_';
    protected $maxRequests;
    protected $timeWindow = 1; // 1 second
    protected $safetyMargin;
    protected $baseSleepTime;
    
    public function __construct()
    {
        $this->maxRequests = config('amazon.rate_limiting.max_requests_per_second', 10);
        $this->safetyMargin = config('amazon.rate_limiting.safety_margin', 2);
        $this->baseSleepTime = config('amazon.rate_limiting.base_sleep_time_ms', 100) * 1000; // Convert to microseconds
    }
    
    public function canMakeRequest($clientId)
    {
        $key = $this->prefix . $clientId;
        $currentRequests = Cache::get($key, 0);
        $effectiveLimit = $this->maxRequests - $this->safetyMargin;

        // Check if the request count is below the safe limit
        if ($currentRequests < $effectiveLimit) {
            // Increment the request count with a 1-second TTL
            // In Laravel 5.4 with Redis: integer TTL is in minutes, so convert seconds to minutes
            // For 1 second = 1/60 minute
            // Redis will properly handle fractional minute TTL values
            $ttlInMinutes = $this->timeWindow / 60;
            Cache::put($key, $currentRequests + 1, $ttlInMinutes);
            return true;
        }

        return false;
    }

    public function waitAndRetry($clientId, $attempt = 1)
    {
        $maxAttempts = 5;
        
        if ($attempt > $maxAttempts) {
            Log::warning("Amazon Rate Limiter: Maximum retry attempts ({$maxAttempts}) exceeded for client {$clientId}");
            return false;
        }
        
        // Exponential backoff with jitter
        $sleepTime = $this->baseSleepTime * pow(2, $attempt - 1);
        $jitter = rand(0, $sleepTime * 0.1); // Add up to 10% jitter
        $totalSleepTime = $sleepTime + $jitter;
        
        Log::info("Amazon Rate Limiter: Attempt {$attempt}, sleeping for " . round($totalSleepTime / 1000, 2) . "ms");
        usleep($totalSleepTime);
        
        if ($this->canMakeRequest($clientId)) {
            return true;
        }
        
        // Recursive retry with incremented attempt
        return $this->waitAndRetry($clientId, $attempt + 1);
    }

    public function executeWithRetry($clientId, callable $apiCall, $maxRetries = 3)
    {
        $attempt = 1;
        
        while ($attempt <= $maxRetries) {
            // Check if we can make the request
            if ($this->canMakeRequest($clientId)) {
                try {
                    return $apiCall();
                } catch (\GuzzleHttp\Exception\ClientException $e) {
                    // Check if it's a rate limit error (429)
                    if ($e->getResponse() && $e->getResponse()->getStatusCode() === 429) {
                        Log::warning("Amazon API Rate Limit hit (429) for client {$clientId}, attempt {$attempt}");
                        
                        if ($attempt < $maxRetries) {
                            $this->handleRateLimit($clientId, $attempt);
                            $attempt++;
                            continue;
                        }
                        throw new \Exception('Rate limit exceeded for Amazon API after ' . $maxRetries . ' attempts. Please retry after a moment.');
                    }
                    // Re-throw non-rate-limit exceptions
                    throw $e;
                } catch (\Exception $e) {
                    // For other exceptions, don't retry unless it's a rate limit related error
                    if (str_contains(strtolower($e->getMessage()), 'rate limit') || 
                        str_contains(strtolower($e->getMessage()), 'too many requests')) {
                        Log::warning("Rate limit detected in exception message for client {$clientId}, attempt {$attempt}");
                        
                        if ($attempt < $maxRetries) {
                            $this->handleRateLimit($clientId, $attempt);
                            $attempt++;
                            continue;
                        }
                    }
                    throw $e;
                }
            } else {
                // Rate limited before making the call
                if ($attempt < $maxRetries) {
                    Log::info("Pre-emptive rate limit check failed for client {$clientId}, attempt {$attempt}");
                    if (!$this->waitAndRetry($clientId)) {
                        throw new \Exception('Rate limit exceeded for Amazon API. Please retry after a moment.');
                    }
                    $attempt++;
                    continue;
                } else {
                    throw new \Exception('Rate limit exceeded for Amazon API. Please retry after a moment.');
                }
            }
        }
        
        throw new \Exception('Maximum retry attempts exceeded for Amazon API call.');
    }
    
    protected function handleRateLimit($clientId, $attempt)
    {
        // Progressive backoff for rate limit errors
        $backoffTime = min(1000000 * pow(2, $attempt), 5000000); // Max 5 second backoff
        Log::info("Amazon Rate Limiter: Handling rate limit, backing off for " . ($backoffTime / 1000000) . " seconds");
        usleep($backoffTime);
        
        // Reset the counter to allow fresh attempts
        $this->reset($clientId);
    }

    public function getStats($clientId)
    {
        $key = $this->prefix . $clientId;
        $currentRequests = Cache::get($key, 0);
        
        return [
            'current_requests' => $currentRequests,
            'max_requests' => $this->maxRequests,
            'effective_limit' => $this->maxRequests - $this->safetyMargin,
            'available_requests' => max(0, $this->maxRequests - $this->safetyMargin - $currentRequests),
            'time_window' => $this->timeWindow
        ];
    }

    public function reset($clientId)
    {
        Cache::forget($this->prefix . $clientId);
    }
}