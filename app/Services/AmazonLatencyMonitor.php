<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use GuzzleHttp\Client;

class AmazonLatencyMonitor
{
    protected $baseUrl = 'https://sellingpartnerapi-eu.amazon.com';
    protected $authUrl = 'https://api.amazon.co.uk/auth/o2/token';

    // Latency thresholds in milliseconds
    protected $thresholds = [
        'token_api' => [
            'warning' => 2000,    // 2 seconds
            'critical' => 5000,   // 5 seconds
        ],
        'shipping_api' => [
            'warning' => 3000,    // 3 seconds
            'critical' => 8000,   // 8 seconds
        ],
        'average' => [
            'warning' => 2500,    // 2.5 seconds
            'critical' => 6000,   // 6 seconds
        ],
    ];

    /**
     * Test Amazon Token API latency
     *
     * @return array
     */
    public function testTokenApiLatency()
    {
        try {
            $startTime = microtime(true);

            $client = new Client([
                'connect_timeout' => config('amazon.api_timeouts.connect_timeout', 10),
                'timeout' => config('amazon.api_timeouts.token_refresh_timeout', 30),
            ]);

            $response = $client->post($this->authUrl, [
                'form_params' => [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => config('amazon.refresh_token'),
                    'client_id' => config('amazon.client_id'),
                    'client_secret' => config('amazon.client_secret'),
                ],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Accept' => 'application/json',
                ],
            ]);

            $endTime = microtime(true);
            $latencyMs = round(($endTime - $startTime) * 1000, 2);
            $statusCode = $response->getStatusCode();

            // Determine status level
            $status = $this->determineStatus($latencyMs, 'token_api');

            Log::info("[LATENCY_MONITOR] Token API test completed", [
                'latency_ms' => $latencyMs,
                'status_code' => $statusCode,
                'status' => $status
            ]);

            return [
                'success' => true,
                'api_name' => 'Token API',
                'latency_ms' => $latencyMs,
                'latency_seconds' => round($latencyMs / 1000, 3),
                'status_code' => $statusCode,
                'status' => $status,
                'tested_at' => date('Y-m-d H:i:s'),
            ];

        } catch (\Exception $e) {
            Log::error("[LATENCY_MONITOR] Token API test failed", [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'api_name' => 'Token API',
                'error' => $e->getMessage(),
                'status' => 'error',
                'tested_at' => date('Y-m-d H:i:s'),
            ];
        }
    }

    /**
     * Test Amazon Shipping API latency (health check endpoint)
     *
     * @return array
     */
    public function testShippingApiLatency()
    {
        try {
            // First get access token
            $accessToken = $this->getAccessToken();

            if (!$accessToken) {
                return [
                    'success' => false,
                    'api_name' => 'Shipping API',
                    'error' => 'Failed to obtain access token',
                    'status' => 'error',
                    'tested_at' => date('Y-m-d H:i:s'),
                ];
            }

            // Test with a lightweight API call (we'll use the tracking endpoint with a test shipment ID)
            // Since we may not have a valid shipment ID, we'll time the request even if it fails with 404
            $startTime = microtime(true);

            $client = new Client([
                'connect_timeout' => config('amazon.api_timeouts.connect_timeout', 10),
                'timeout' => config('amazon.api_timeouts.request_timeout', 30),
                'http_errors' => false, // Don't throw exceptions on 4xx/5xx responses
            ]);

            $response = $client->get($this->baseUrl . '/shipping/v2/shipments/LATENCY_TEST_PROBE/tracking', [
                'headers' => [
                    'x-amz-access-token' => $accessToken,
                    'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                    'Content-Type' => 'application/json'
                ]
            ]);

            $endTime = microtime(true);
            $latencyMs = round(($endTime - $startTime) * 1000, 2);
            $statusCode = $response->getStatusCode();

            // Determine status level (even 404 is ok for latency test)
            $status = $this->determineStatus($latencyMs, 'shipping_api');

            Log::info("[LATENCY_MONITOR] Shipping API test completed", [
                'latency_ms' => $latencyMs,
                'status_code' => $statusCode,
                'status' => $status
            ]);

            return [
                'success' => true,
                'api_name' => 'Shipping API',
                'latency_ms' => $latencyMs,
                'latency_seconds' => round($latencyMs / 1000, 3),
                'status_code' => $statusCode,
                'status' => $status,
                'tested_at' => date('Y-m-d H:i:s'),
            ];

        } catch (\Exception $e) {
            Log::error("[LATENCY_MONITOR] Shipping API test failed", [
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'api_name' => 'Shipping API',
                'error' => $e->getMessage(),
                'status' => 'error',
                'tested_at' => date('Y-m-d H:i:s'),
            ];
        }
    }

    /**
     * Run comprehensive latency tests on all Amazon APIs
     *
     * @return array
     */
    public function runComprehensiveTest()
    {
        $results = [];
        $startTime = microtime(true);

        // Test Token API
        $results['token_api'] = $this->testTokenApiLatency();

        // Test Shipping API
        $results['shipping_api'] = $this->testShippingApiLatency();

        // Calculate average latency
        $totalLatency = 0;
        $successfulTests = 0;

        foreach ($results as $test) {
            if ($test['success'] && isset($test['latency_ms'])) {
                $totalLatency += $test['latency_ms'];
                $successfulTests++;
            }
        }

        $averageLatency = $successfulTests > 0 ? round($totalLatency / $successfulTests, 2) : 0;
        $averageStatus = $this->determineStatus($averageLatency, 'average');

        $endTime = microtime(true);
        $totalExecutionTime = round(($endTime - $startTime) * 1000, 2);

        // Overall assessment
        $overallStatus = $this->determineOverallStatus($results);

        $summary = [
            'test_timestamp' => date('Y-m-d H:i:s'),
            'total_execution_time_ms' => $totalExecutionTime,
            'tests_run' => count($results),
            'successful_tests' => $successfulTests,
            'failed_tests' => count($results) - $successfulTests,
            'average_latency_ms' => $averageLatency,
            'average_latency_seconds' => round($averageLatency / 1000, 3),
            'average_status' => $averageStatus,
            'overall_status' => $overallStatus,
            'thresholds' => $this->thresholds,
        ];

        Log::info("[LATENCY_MONITOR] Comprehensive test completed", [
            'overall_status' => $overallStatus,
            'average_latency_ms' => $averageLatency,
            'successful_tests' => $successfulTests
        ]);

        return [
            'summary' => $summary,
            'results' => $results,
        ];
    }

    /**
     * Determine status based on latency and thresholds
     *
     * @param float $latencyMs
     * @param string $type
     * @return string
     */
    protected function determineStatus($latencyMs, $type)
    {
        $thresholds = $this->thresholds[$type] ?? $this->thresholds['average'];

        if ($latencyMs >= $thresholds['critical']) {
            return 'critical';
        } elseif ($latencyMs >= $thresholds['warning']) {
            return 'warning';
        } else {
            return 'healthy';
        }
    }

    /**
     * Determine overall status from all test results
     *
     * @param array $results
     * @return string
     */
    protected function determineOverallStatus($results)
    {
        $hasCritical = false;
        $hasWarning = false;
        $hasError = false;

        foreach ($results as $test) {
            if (!$test['success'] || $test['status'] === 'error') {
                $hasError = true;
            } elseif ($test['status'] === 'critical') {
                $hasCritical = true;
            } elseif ($test['status'] === 'warning') {
                $hasWarning = true;
            }
        }

        if ($hasError) {
            return 'error';
        } elseif ($hasCritical) {
            return 'critical';
        } elseif ($hasWarning) {
            return 'warning';
        } else {
            return 'healthy';
        }
    }

    /**
     * Get access token (from cache or refresh)
     *
     * @return string|null
     */
    protected function getAccessToken()
    {
        try {
            $cachedTokenData = Cache::get('amazon_access_token_data');

            if ($cachedTokenData && isset($cachedTokenData['token'], $cachedTokenData['expires_at'])) {
                if (time() < ($cachedTokenData['expires_at'] - 300)) {
                    return $cachedTokenData['token'];
                }
            }

            // Need to refresh - use testTokenApiLatency which already does this
            $tokenTest = $this->testTokenApiLatency();

            // Get token from cache after refresh
            $cachedTokenData = Cache::get('amazon_access_token_data');
            return $cachedTokenData['token'] ?? null;

        } catch (\Exception $e) {
            Log::error("[LATENCY_MONITOR] Failed to get access token: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Store latency metrics for historical tracking
     *
     * @param array $testResults
     * @return void
     */
    public function storeMetrics($testResults)
    {
        try {
            $metricsKey = 'amazon_latency_metrics_' . date('Y-m-d-H');
            $existingMetrics = Cache::get($metricsKey, []);

            $existingMetrics[] = [
                'timestamp' => date('Y-m-d H:i:s'),
                'summary' => $testResults['summary'],
                'results' => $testResults['results'],
            ];

            // Store for 24 hours
            Cache::put($metricsKey, $existingMetrics, 1440);

            Log::debug("[LATENCY_MONITOR] Metrics stored successfully");

        } catch (\Exception $e) {
            Log::error("[LATENCY_MONITOR] Failed to store metrics: " . $e->getMessage());
        }
    }

    /**
     * Get historical metrics
     *
     * @param int $hours
     * @return array
     */
    public function getHistoricalMetrics($hours = 24)
    {
        $metrics = [];
        $now = new \DateTime();

        for ($i = 0; $i < $hours; $i++) {
            $time = clone $now;
            $time->sub(new \DateInterval('PT' . $i . 'H'));
            $metricsKey = 'amazon_latency_metrics_' . $time->format('Y-m-d-H');

            $hourMetrics = Cache::get($metricsKey, []);
            if (!empty($hourMetrics)) {
                $metrics[$time->format('Y-m-d H:00')] = $hourMetrics;
            }
        }

        return $metrics;
    }

    /**
     * Check if latency requires alert
     *
     * @param array $testResults
     * @return bool
     */
    public function requiresAlert($testResults)
    {
        $overallStatus = $testResults['summary']['overall_status'];

        // Alert on warning, critical, or error status
        return in_array($overallStatus, ['warning', 'critical', 'error']);
    }

    /**
     * Get thresholds configuration
     *
     * @return array
     */
    public function getThresholds()
    {
        return $this->thresholds;
    }

    /**
     * Update thresholds dynamically
     *
     * @param array $thresholds
     * @return void
     */
    public function setThresholds($thresholds)
    {
        $this->thresholds = array_merge($this->thresholds, $thresholds);
    }
}
