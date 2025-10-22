<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class AmazonApiService
{
    protected $rateLimiter;
    protected $clientId = 'amazon_global';
    protected $baseUrl = 'https://sellingpartnerapi-eu.amazon.com';
    protected $authUrl = 'https://api.amazon.co.uk/auth/o2/token';
    protected $maxRetries;
    protected $connectTimeout;
    protected $requestTimeout;
    
    public function __construct(AmazonRateLimiter $rateLimiter)
    {
        $this->rateLimiter = $rateLimiter;
        $this->maxRetries = config('amazon.retry_settings.max_retries', 3);
        $this->connectTimeout = config('amazon.api_timeouts.connect_timeout', 10);
        $this->requestTimeout = config('amazon.api_timeouts.request_timeout', 30);
    }
    
    /**
     * Create a shipment using Amazon's One-Click Shipment API
     */
    public function createOneClickShipment(array $payload)
    {
        return $this->rateLimiter->executeWithRetry($this->clientId, function() use ($payload) {
            $client = new \GuzzleHttp\Client([
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->requestTimeout,
            ]);

            $accessToken = $this->getAccessTokenWithRetry();

            Log::info("Making Amazon One-Click Shipment API call", ['payload_size' => strlen(json_encode($payload))]);

            $response = $client->post($this->baseUrl . '/shipping/v2/oneClickShipment', [
                'headers' => [
                    'x-amz-access-token' => $accessToken,
                    'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                    'Content-Type' => 'application/json',
                ],
                'json' => $payload,
            ]);

            $rawResponseBody = $response->getBody()->getContents();
            $responseBody = json_decode($rawResponseBody, true);
            
            Log::info("Amazon One-Click Shipment API response received", [
                'status_code' => $response->getStatusCode(),
                'has_payload' => isset($responseBody['payload'])
            ]);

            return $responseBody;
        });
    }
    
    /**
     * Cancel an Amazon shipment
     */
    public function cancelShipment(string $shipmentId)
    {
        return $this->rateLimiter->executeWithRetry($this->clientId, function() use ($shipmentId) {
            $client = new \GuzzleHttp\Client([
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->requestTimeout,
            ]);

            $accessToken = $this->getAccessTokenWithRetry();

            Log::info("Making Amazon Cancel Shipment API call", ['shipment_id' => $shipmentId]);

            $response = $client->put($this->baseUrl . '/shipping/v2/shipments/' . $shipmentId . '/cancel', [
                'headers' => [
                    'x-amz-access-token' => $accessToken,
                    'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                    'Content-Type' => 'application/json'
                ]
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = $response->getBody()->getContents();
            $amazonResponse = json_decode($responseBody, true);

            Log::info("Amazon Cancel Shipment API response received", [
                'status_code' => $statusCode,
                'shipment_id' => $shipmentId
            ]);

            return [
                'status_code' => $statusCode,
                'response' => $amazonResponse
            ];
        });
    }
    
    /**
     * Get tracking information for a shipment
     */
    public function getShipmentTracking(string $shipmentId)
    {
        return $this->rateLimiter->executeWithRetry($this->clientId, function() use ($shipmentId) {
            $client = new \GuzzleHttp\Client([
                'connect_timeout' => $this->connectTimeout,
                'timeout' => $this->requestTimeout,
            ]);

            $accessToken = $this->getAccessTokenWithRetry();

            Log::info("Making Amazon Get Shipment Tracking API call", ['shipment_id' => $shipmentId]);

            $response = $client->get($this->baseUrl . '/shipping/v2/shipments/' . $shipmentId . '/tracking', [
                'headers' => [
                    'x-amz-access-token' => $accessToken,
                    'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                    'Content-Type' => 'application/json'
                ]
            ]);

            $responseBody = $response->getBody()->getContents();
            $amazonResponse = json_decode($responseBody, true);

            Log::info("Amazon Get Shipment Tracking API response received", ['shipment_id' => $shipmentId]);

            return $amazonResponse;
        });
    }
    
    /**
     * Get access token with retry logic
     * NOTE: This method is called from within executeWithRetry(), so it should NOT wrap itself in another executeWithRetry()
     * to avoid double rate limit consumption.
     */
    public function getAccessTokenWithRetry()
    {
        // Check if token exists in cache and is not about to expire
        $cachedTokenData = Cache::get('amazon_access_token_data');
        if ($cachedTokenData && isset($cachedTokenData['token'], $cachedTokenData['expires_at'])) {
            // Refresh 5 minutes before expiry to prevent 403 errors
            if (time() < ($cachedTokenData['expires_at'] - 300)) {
                Log::debug("Using cached Amazon Access Token (expires in " . round(($cachedTokenData['expires_at'] - time()) / 60, 1) . " minutes)");
                return $cachedTokenData['token'];
            }
            Log::info("Cached token expires soon, refreshing proactively...");
        }

        // Direct token refresh without nested executeWithRetry to prevent double rate limit consumption
        Log::info("Refreshing Amazon Access Token...");

        $client = new \GuzzleHttp\Client([
            'connect_timeout' => $this->connectTimeout,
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

        $statusCode = $response->getStatusCode();
        $responseBody = $response->getBody()->getContents();

        if ($statusCode !== 200) {
            throw new \Exception("Token API returned status {$statusCode}: " . $responseBody);
        }

        $data = json_decode($responseBody, true);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response from Amazon token API: ' . json_last_error_msg());
        }

        if (empty($data['access_token'])) {
            throw new \Exception('Amazon token response missing access_token field');
        }

        // Calculate expiry time (Amazon tokens typically last 1 hour)
        $expiresIn = $data['expires_in'] ?? 3600;
        $expiresAt = time() + $expiresIn;

        // Store token with expiry information
        $tokenData = [
            'token' => $data['access_token'],
            'expires_at' => $expiresAt,
            'refreshed_at' => time()
        ];

        // Cache for 55 minutes (5 minutes before actual expiry) to ensure refresh buffer
        Cache::put('amazon_access_token_data', $tokenData, 55);

        Log::info("Successfully refreshed Amazon Access Token (expires in " . round($expiresIn / 60, 1) . " minutes)");
        return $data['access_token'];
    }
    
    /**
     * Check API health and rate limit status
     */
    public function getApiStatus()
    {
        return [
            'rate_limiter_stats' => $this->rateLimiter->getStats($this->clientId),
            'token_status' => $this->getTokenStatus(),
            'client_id' => $this->clientId
        ];
    }
    
    /**
     * Get current token status
     */
    protected function getTokenStatus()
    {
        $cachedTokenData = Cache::get('amazon_access_token_data');
        
        if (!$cachedTokenData || !isset($cachedTokenData['expires_at'])) {
            return ['status' => 'no_token', 'expires_in_minutes' => null];
        }
        
        $expiresInSeconds = $cachedTokenData['expires_at'] - time();
        $expiresInMinutes = round($expiresInSeconds / 60, 1);
        
        if ($expiresInSeconds <= 0) {
            return ['status' => 'expired', 'expires_in_minutes' => $expiresInMinutes];
        } elseif ($expiresInSeconds <= 300) {
            return ['status' => 'expiring_soon', 'expires_in_minutes' => $expiresInMinutes];
        } else {
            return ['status' => 'valid', 'expires_in_minutes' => $expiresInMinutes];
        }
    }
    
    /**
     * Reset rate limiter (useful for testing or manual intervention)
     */
    public function resetRateLimiter()
    {
        $this->rateLimiter->reset($this->clientId);
    }
}