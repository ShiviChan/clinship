# Amazon API Retry Logic Implementation

## Overview
This implementation adds comprehensive retry logic for Amazon API calls to ensure the 10 TPS (Transactions Per Second) rate limit is well respected and prevents API failures due to rate limiting.

## Key Components

### 1. Enhanced AmazonRateLimiter Service
**Location:** `app/Services/AmazonRateLimiter.php`

**Features:**
- Respects Amazon's 10 TPS limit with a configurable safety margin (default: 2 requests)
- Exponential backoff with jitter to reduce API collision
- Progressive retry mechanism (up to 5 attempts)
- Comprehensive logging and monitoring

**Key Methods:**
- `canMakeRequest($clientId)` - Check if a request can be made without hitting rate limits
- `waitAndRetry($clientId, $attempt)` - Implement exponential backoff retry logic
- `executeWithRetry($clientId, callable $apiCall, $maxRetries)` - Execute API calls with automatic retry
- `getStats($clientId)` - Get current rate limiter statistics

### 2. Centralized AmazonApiService
**Location:** `app/Services/AmazonApiService.php`

**Features:**
- Centralized handling of all Amazon API calls
- Automatic token refresh with retry logic
- Built-in rate limiting and retry mechanisms
- Consistent error handling and logging

**Key Methods:**
- `createOneClickShipment(array $payload)` - Create shipments with retry logic
- `cancelShipment(string $shipmentId)` - Cancel shipments with retry logic
- `getShipmentTracking(string $shipmentId)` - Get tracking info with retry logic
- `getAccessTokenWithRetry()` - Token refresh with retry and caching
- `getApiStatus()` - Monitor API health and rate limit status

### 3. Updated WebserviceController
**Location:** `app/Http/Controllers/WebserviceController.php`

**Changes:**
- `addOrder()` method now uses `AmazonApiService` instead of direct Guzzle calls
- `cancelAmazonOrder()` method updated to use centralized service
- Legacy `getAccessToken()` methods delegate to centralized service
- Enhanced error handling with specific rate limit detection

### 4. Configuration
**Location:** `config/amazon.php`

**New Configuration Options:**
```php
'rate_limiting' => [
    'max_requests_per_second' => 10,    // Amazon's TPS limit
    'safety_margin' => 2,                // Keep 2 requests as buffer
    'base_sleep_time_ms' => 100,        // Base sleep time in milliseconds
],

'retry_settings' => [
    'max_retries' => 3,                 // Maximum retry attempts
    'max_rate_limit_retries' => 5,      // Max retries for rate limit errors
    'backoff_multiplier' => 2,          // Exponential backoff multiplier
    'max_backoff_seconds' => 5,         // Maximum backoff time
    'jitter_percentage' => 10,          // Jitter to reduce collision
],

'api_timeouts' => [
    'connect_timeout' => 10,            // Connection timeout
    'request_timeout' => 30,            // Request timeout
    'token_refresh_timeout' => 30,      // Token refresh timeout
],
```

### 5. API Monitoring Controller
**Location:** `app/Http/Controllers/ApiMonitorController.php`

**Features:**
- Monitor Amazon API status and rate limiter statistics
- Emergency rate limiter reset capability
- Real-time visibility into API health

## Environment Variables

Add these to your `.env` file for customization:

```env
# Amazon API Rate Limiting
AMAZON_MAX_TPS=10
AMAZON_SAFETY_MARGIN=2
AMAZON_BASE_SLEEP_MS=100

# Retry Settings
AMAZON_MAX_RETRIES=3
AMAZON_MAX_RATE_LIMIT_RETRIES=5
AMAZON_BACKOFF_MULTIPLIER=2
AMAZON_MAX_BACKOFF_SECONDS=5
AMAZON_JITTER_PERCENTAGE=10

# API Timeouts
AMAZON_CONNECT_TIMEOUT=10
AMAZON_REQUEST_TIMEOUT=30
AMAZON_TOKEN_TIMEOUT=30

# Monitoring (optional)
API_MONITOR_ADMIN_KEY=your-secure-admin-key-here
```

## How It Works

### Rate Limiting Strategy
1. **Effective Limit**: Uses 8 TPS (10 - 2 safety margin) to ensure we never hit the actual limit
2. **Request Tracking**: Tracks requests per second using Laravel Cache with 1-second TTL
3. **Pre-emptive Blocking**: Prevents requests if rate limit would be exceeded

### Retry Mechanism
1. **Immediate Check**: Verify rate limit before making API call
2. **Exponential Backoff**: Wait time doubles with each retry attempt
3. **Jitter**: Add randomness to prevent thundering herd problems
4. **Maximum Attempts**: Limit retries to prevent infinite loops
5. **Smart Detection**: Detect rate limit errors (429 status) and retry automatically

### Error Handling
- Rate limit errors (HTTP 429) trigger automatic retry
- Connection timeouts use exponential backoff
- Token refresh failures are handled gracefully
- All errors are logged with context for debugging

## Usage Examples

### In Controllers (Automatic)
The `addOrder()` method now automatically uses the enhanced retry logic:

```php
// This now includes automatic retry and rate limiting
$order = new Order();
// ... set order properties ...
$order->save();
// Amazon API call happens automatically with retry logic
```

### Manual API Calls
```php
$amazonApiService = app(\App\Services\AmazonApiService::class);

// Create shipment with automatic retry
$response = $amazonApiService->createOneClickShipment($payload);

// Cancel shipment with automatic retry
$result = $amazonApiService->cancelShipment($shipmentId);

// Get API status
$status = $amazonApiService->getApiStatus();
```

### Monitoring
```php
// Get current rate limiter statistics
$rateLimiter = app(\App\Services\AmazonRateLimiter::class);
$stats = $rateLimiter->getStats('amazon_global');

// Reset rate limiter (emergency use)
$rateLimiter->reset('amazon_global');
```

## Benefits

1. **Reliability**: No more API failures due to rate limiting
2. **Efficiency**: Smart rate limiting prevents unnecessary delays
3. **Observability**: Comprehensive logging and monitoring
4. **Configurability**: All parameters can be adjusted via environment variables
5. **Maintainability**: Centralized API handling makes updates easier
6. **Scalability**: Handles high load gracefully with exponential backoff

## Testing

Run the test script to verify the implementation:
```bash
php test_amazon_retry_logic.php
```

## Monitoring Endpoints

Add these routes for monitoring (optional):
```php
Route::get('/api/monitor/amazon-status', [ApiMonitorController::class, 'amazonApiStatus']);
Route::post('/api/monitor/reset-amazon-limiter', [ApiMonitorController::class, 'resetAmazonRateLimiter']);
```

## Troubleshooting

### Still Getting Rate Limited?
1. Check if `AMAZON_SAFETY_MARGIN` is sufficient (increase to 3-4)
2. Verify `AMAZON_MAX_TPS` matches Amazon's current limits
3. Monitor the API status endpoint for insights

### Slow Performance?
1. Reduce `AMAZON_BASE_SLEEP_MS` (but increase retry attempts)
2. Adjust `AMAZON_BACKOFF_MULTIPLIER` (try 1.5 instead of 2)
3. Check if timeouts are appropriate for your network

### Token Refresh Issues?
1. Verify Amazon credentials in `.env`
2. Check `AMAZON_TOKEN_TIMEOUT` setting
3. Monitor logs for specific token errors

## Future Enhancements

1. **Circuit Breaker**: Temporarily disable API calls after consecutive failures
2. **Metrics Collection**: Store performance metrics for analysis
3. **Load Balancing**: Distribute requests across multiple Amazon accounts
4. **Predictive Rate Limiting**: Use machine learning to predict optimal request timing