# Amazon API Latency Monitoring System - Setup Documentation

## 📋 Overview

This document describes the **Amazon API Latency Monitoring System**, an automated performance monitoring solution that continuously tests Amazon Selling Partner API latency and sends alerts when response times exceed acceptable thresholds.

### Purpose
- **Proactive Performance Monitoring**: Detect API slowdowns before they impact users
- **Early Warning System**: Alert IT team when Amazon APIs are experiencing degraded performance
- **Service Level Tracking**: Monitor and maintain SLA compliance with Amazon APIs
- **Operational Intelligence**: Gather latency metrics for performance analysis

### Problem Statement
Amazon Selling Partner APIs are critical for the Clinship aggregator system. High latency or degraded performance can cause:
- Order creation delays
- Shipment tracking delays
- Poor user experience
- Business process disruptions
- Revenue impact from failed transactions

This monitoring system provides early detection of latency issues to enable rapid response.

---

## 🏗️ Architecture & Components

### 1. **Latency Monitor Service**
- **File**: `app/Services/AmazonLatencyMonitor.php`
- **Purpose**: Core service that tests API endpoints and measures response times
- **Tests Performed**:
  - Token API latency (OAuth token refresh)
  - Shipping API latency (shipment tracking endpoint)
  - Average latency calculation
  - Historical metrics storage

### 2. **Console Command**
- **File**: `app/Console/Commands/clinship_command/MonitorAmazonLatency.php`
- **Command Signature**: `amazon:monitor-latency`
- **Options**: `--force` (send alert even if status is healthy)
- **Execution**: Runs automatically every 15 minutes via Laravel scheduler

### 3. **Mailable Class**
- **File**: `app/Mail/AmazonLatencyAlert.php`
- **Purpose**: Defines the alert email structure and recipients
- **Recipients**:
  - **TO**: it@asnmcare.com
  - **CC**: jyotsna.saxena@asnmcare.com, vivek.jadon@asnmcare.com, piyush@asnmcare.com, riteshsr@asnmcare.com, shivichan95@gmail.com

### 4. **Email Template**
- **File**: `resources/views/emails/amazon_latency_alert.blade.php`
- **Features**:
  - Status-based color theming (Critical=Red, Warning=Orange, Healthy=Green)
  - Individual API test results with progress bars
  - Latency threshold visualization
  - Comprehensive troubleshooting guide
  - Action items based on severity

### 5. **Task Scheduler**
- **File**: `app/Console/Kernel.php`
- **Schedule**: Runs every 15 minutes
- **Log File**: `storage/app/Commands_logs/amazon_latency_monitor.log`

---

## 🔍 Detection Logic

### API Endpoints Tested

#### 1. Token API (OAuth Authentication)
- **Endpoint**: `https://api.amazon.co.uk/auth/o2/token`
- **Method**: POST (Token Refresh)
- **Purpose**: Tests authentication layer performance
- **Thresholds**:
  - Warning: 2000ms (2 seconds)
  - Critical: 5000ms (5 seconds)

#### 2. Shipping API (Core Business Logic)
- **Endpoint**: `https://sellingpartnerapi-eu.amazon.com/shipping/v2/shipments/{id}/tracking`
- **Method**: GET (Tracking Information)
- **Purpose**: Tests main API infrastructure performance
- **Thresholds**:
  - Warning: 3000ms (3 seconds)
  - Critical: 8000ms (8 seconds)

#### 3. Average Latency
- **Calculation**: Mean of all successful API tests
- **Thresholds**:
  - Warning: 2500ms (2.5 seconds)
  - Critical: 6000ms (6 seconds)

### Status Levels

| Status | Description | Alert Sent | Action Required |
|--------|-------------|------------|-----------------|
| **Healthy** | Latency below warning threshold | No | None |
| **Warning** | Latency between warning and critical | Yes | Monitor closely |
| **Critical** | Latency above critical threshold | Yes | Immediate investigation |
| **Error** | API test failed (timeout, auth error, etc.) | Yes | Urgent troubleshooting |

### Alert Conditions
Alert is triggered when:
- Any API test results in **Warning** status
- Any API test results in **Critical** status
- Any API test results in **Error** status
- Overall status is not "Healthy"

---

## 📊 Latency Measurement Process

### Test Execution Flow

```
1. Command Triggered (every 15 minutes)
   ↓
2. Token API Test
   - Start timer
   - Make OAuth token refresh request
   - Measure response time
   - Determine status (healthy/warning/critical)
   ↓
3. Shipping API Test
   - Get access token (from cache or refresh)
   - Start timer
   - Make tracking API request
   - Measure response time
   - Determine status
   ↓
4. Calculate Metrics
   - Average latency across successful tests
   - Overall status (worst status wins)
   - Success/failure counts
   ↓
5. Store Historical Metrics
   - Cache results for 24 hours
   - Key format: amazon_latency_metrics_YYYY-MM-DD-HH
   ↓
6. Decision Point
   - If status = healthy → Log and exit
   - If status = warning/critical/error → Send alert email
   ↓
7. Alert Email Sent
   - Comprehensive test results
   - Troubleshooting guide
   - Action items
```

### Latency Calculation

```php
// Individual API latency
$startTime = microtime(true);
$response = $client->post($url, $params);
$endTime = microtime(true);
$latencyMs = round(($endTime - $startTime) * 1000, 2);

// Average latency
$totalLatency = $tokenApiLatency + $shippingApiLatency;
$averageLatency = $totalLatency / $successfulTests;
```

---

## 📧 Email Alert Contents

### Header
- **Subject**: `[Emoji] Amazon API Latency Alert - [status] - [timestamp]`
- **Emoji Key**:
  - 🔴 Critical
  - ❌ Error
  - ⚠️ Warning
  - ✅ Healthy (with --force flag)

### Summary Metrics Cards
- Overall Status (with color-coded badge)
- Average Latency (in ms and seconds)
- Tests Run count
- Successful Tests count
- Failed Tests count (if any)

### Test Information Table
- Test Timestamp
- Total Execution Time
- Average Latency with status badge

### Individual API Test Results
For each API (Token API, Shipping API):
- API Name
- Latency (ms and seconds) with color coding
- Visual progress bar showing percentage of critical threshold
- Status badge (Healthy/Warning/Critical/Error)
- HTTP Status Code
- Test Timestamp
- Error message (if test failed)

### Threshold Configuration Table
Shows configured thresholds for each API:
- Token API: Warning=2000ms, Critical=5000ms
- Shipping API: Warning=3000ms, Critical=8000ms
- Average: Warning=2500ms, Critical=6000ms

### Action Items (Status-Based)

**For Critical Status**:
- URGENT: Investigate Amazon API infrastructure immediately
- Check AWS Status: Verify Amazon Web Services health dashboard
- Network Diagnostics: Run traceroute to Amazon API endpoints
- Review Logs: Check application logs for patterns or errors
- Contact Amazon: If persistent, escalate to Amazon SP-API support

**For Error Status**:
- Verify Credentials: Check Amazon API credentials are valid
- Check Token: Ensure access token refresh is working
- Network Connectivity: Verify internet connectivity and DNS resolution
- Firewall Rules: Check if firewall is blocking Amazon API endpoints
- Review Logs: Check for authentication or connection errors

**For Warning Status**:
- Monitor Closely: Continue monitoring for further degradation
- Check Server Load: Verify server resources (CPU, Memory, Network)
- Review Recent Changes: Check for recent code deployments or config changes
- Database Performance: Ensure database queries are optimized
- AWS Status: Check Amazon service health status

### Troubleshooting Guide
- ✅ Check Amazon SP-API status: AWS Service Health Dashboard
- ✅ Verify API credentials in .env file
- ✅ Test network connectivity to Amazon endpoints
- ✅ Check application logs: storage/logs/laravel.log
- ✅ Review rate limiter status
- ✅ Test token refresh manually
- ✅ Check server resource usage
- ✅ Verify DNS resolution
- ✅ Review firewall rules and security groups
- ✅ Compare with historical latency metrics

### System Information
- Environment (Production/Staging)
- Server Time
- Monitoring Command
- Amazon Base URL
- Amazon Auth URL

---

## 🚀 Implementation

### Files Created

1. **app/Services/AmazonLatencyMonitor.php** (356 lines)
   - `testTokenApiLatency()` - Tests OAuth token API
   - `testShippingApiLatency()` - Tests shipping API
   - `runComprehensiveTest()` - Runs all tests and generates report
   - `determineStatus()` - Evaluates latency against thresholds
   - `determineOverallStatus()` - Calculates overall system status
   - `storeMetrics()` - Caches metrics for historical analysis
   - `getHistoricalMetrics()` - Retrieves past measurements
   - `requiresAlert()` - Determines if alert should be sent

2. **app/Mail/AmazonLatencyAlert.php** (61 lines)
   - Mailable class for latency alerts
   - Dynamic subject with status emoji
   - TO and CC recipients configuration
   - Passes test results to email template

3. **resources/views/emails/amazon_latency_alert.blade.php** (445 lines)
   - Responsive HTML email template
   - Status-based color theming (Red/Orange/Green)
   - Individual API test result cards
   - Visual progress bars for latency
   - Comprehensive troubleshooting guide
   - Action items and system information

4. **app/Console/Commands/clinship_command/MonitorAmazonLatency.php** (289 lines)
   - Console command for latency monitoring
   - Colored console output with status indicators
   - Detailed result display in terminal
   - Alert email sending logic
   - Error handling and error alerts
   - `--force` flag for testing

### Files Modified

1. **app/Console/Kernel.php**
   - Added `MonitorAmazonLatency::class` to `$commands` array (line 64)
   - Added schedule to run every 15 minutes (lines 85-88):
   ```php
   $schedule->command('amazon:monitor-latency')
           ->everyFifteenMinutes()
           ->appendOutputTo(storage_path('app/Commands_logs/amazon_latency_monitor.log'));
   ```

---

## 🧪 Testing

### Manual Testing

1. **Run the command manually**:
   ```bash
   php artisan amazon:monitor-latency
   ```

2. **Expected Console Output** (Healthy Status):
   ```
   ╔════════════════════════════════════════════════════════════════╗
   ║         Amazon API Latency Monitoring System                  ║
   ╚════════════════════════════════════════════════════════════════╝

   [LATENCY_MONITOR] Starting Amazon API latency tests at 2024-01-15 14:30:00

   🔍 Running comprehensive latency tests...

   ═══════════════════ SUMMARY ═══════════════════

     Overall Status: ✅ HEALTHY
     Average Latency: 1250ms (1.25s)
     Tests Run: 2
     Successful: 2

   ═══════════════ INDIVIDUAL TESTS ══════════════

     📊 Token API:
        Latency: 1100ms (1.1s)
        Status: ✅ HEALTHY
        HTTP Code: 200
        Tested At: 2024-01-15 14:30:01
        Thresholds: Warning=2000ms, Critical=5000ms

     📊 Shipping API:
        Latency: 1400ms (1.4s)
        Status: ✅ HEALTHY
        HTTP Code: 404
        Tested At: 2024-01-15 14:30:02
        Thresholds: Warning=3000ms, Critical=8000ms

   💾 Metrics stored for historical tracking

   ✅ Latency is within acceptable limits - no alert required

   ⏱️  Total execution time: 2.65 seconds

   ╔════════════════════════════════════════════════════════════════╗
   ║              Latency Monitoring Completed                      ║
   ╚════════════════════════════════════════════════════════════════╝
   ```

3. **Expected Output** (Warning/Critical - Alert Sent):
   ```
   [Similar format but with warnings]

     Overall Status: ⚠️ WARNING
     Average Latency: 4250ms (4.25s)

     📊 Token API:
        Latency: 3500ms (3.5s)
        Status: ⚠️ WARNING

     📊 Shipping API:
        Latency: 5000ms (5.0s)
        Status: 🔴 CRITICAL

   📧 Sending latency alert email...
   ✅ Alert email sent successfully to it@asnmcare.com with CC to team
   ```

### Force Alert Testing

To test the alert email without waiting for actual latency issues:

```bash
php artisan amazon:monitor-latency --force
```

This will:
- Run normal latency tests
- Send alert email regardless of status (even if healthy)
- Useful for verifying email configuration

### Verify Email Configuration

1. **Check mail settings**:
   ```bash
   php artisan config:cache
   php artisan cache:clear
   ```

2. **Test email sending**:
   ```bash
   php artisan amazon:monitor-latency --force
   ```

3. **Verify recipients received email**:
   - Check inbox at it@asnmcare.com
   - Verify CC recipients received copies
   - Confirm subject line format
   - Review email rendering

### Simulate High Latency

To test alert triggering, you can temporarily modify thresholds in `AmazonLatencyMonitor.php`:

```php
// Temporarily lower thresholds to trigger alerts
protected $thresholds = [
    'token_api' => [
        'warning' => 500,    // Very low threshold
        'critical' => 1000,
    ],
    'shipping_api' => [
        'warning' => 500,
        'critical' => 1000,
    ],
];
```

Run the command, verify alert is sent, then revert changes.

---

## 📊 Log Entries

### Successful Monitoring (Healthy)
```
[2024-01-15 14:30:00] local.INFO: [LATENCY_MONITOR] Token API test completed
{"latency_ms":1100,"status_code":200,"status":"healthy"}

[2024-01-15 14:30:02] local.INFO: [LATENCY_MONITOR] Shipping API test completed
{"latency_ms":1400,"status_code":404,"status":"healthy"}

[2024-01-15 14:30:02] local.INFO: [LATENCY_MONITOR] Comprehensive test completed
{"overall_status":"healthy","average_latency_ms":1250,"successful_tests":2}

[2024-01-15 14:30:02] local.INFO: [LATENCY_MONITOR] Monitoring completed - status healthy
{"overall_status":"healthy","average_latency_ms":1250}
```

### Alert Triggered (Warning/Critical)
```
[2024-01-15 14:30:00] local.INFO: [LATENCY_MONITOR] Token API test completed
{"latency_ms":3500,"status_code":200,"status":"warning"}

[2024-01-15 14:30:02] local.INFO: [LATENCY_MONITOR] Shipping API test completed
{"latency_ms":5000,"status_code":404,"status":"critical"}

[2024-01-15 14:30:02] local.INFO: [LATENCY_MONITOR] Comprehensive test completed
{"overall_status":"critical","average_latency_ms":4250,"successful_tests":2}

[2024-01-15 14:30:02] local.WARNING: [LATENCY_MONITOR] Alert sent
{"overall_status":"critical","average_latency_ms":4250,"force_sent":false}
```

### Error During Monitoring
```
[2024-01-15 14:30:00] local.ERROR: [LATENCY_MONITOR] Token API test failed
{"error":"cURL error 28: Connection timed out"}

[2024-01-15 14:30:00] local.ERROR: [LATENCY_MONITOR] Monitoring failed
{
    "error":"Failed to connect to Amazon API",
    "trace":"...",
    "file":"...",
    "line":123
}
```

---

## ⚙️ Configuration

### Email Recipients

**Primary Recipient (TO)**:
- it@asnmcare.com

**CC Recipients**:
- jyotsna.saxena@asnmcare.com
- vivek.jadon@asnmcare.com
- piyush@asnmcare.com
- riteshsr@asnmcare.com
- shivichan95@gmail.com

To modify recipients, edit `app/Mail/AmazonLatencyAlert.php`:
```php
public function build()
{
    return $this->view('emails.amazon_latency_alert')
                ->subject("...")
                ->cc([
                    // Add or remove email addresses here
                ])
                ->with(['alertData' => $this->alertData]);
}
```

### Monitoring Frequency

Currently set to **every 15 minutes**. To change frequency, edit `app/Console/Kernel.php`:

```php
// Current (every 15 minutes):
$schedule->command('amazon:monitor-latency')->everyFifteenMinutes();

// Every 5 minutes (more aggressive):
$schedule->command('amazon:monitor-latency')->everyFiveMinutes();

// Every 30 minutes (less frequent):
$schedule->command('amazon:monitor-latency')->everyThirtyMinutes();

// Hourly:
$schedule->command('amazon:monitor-latency')->hourly();
```

### Latency Thresholds

To adjust thresholds, edit `app/Services/AmazonLatencyMonitor.php`:

```php
protected $thresholds = [
    'token_api' => [
        'warning' => 2000,    // Default: 2 seconds
        'critical' => 5000,   // Default: 5 seconds
    ],
    'shipping_api' => [
        'warning' => 3000,    // Default: 3 seconds
        'critical' => 8000,   // Default: 8 seconds
    ],
    'average' => [
        'warning' => 2500,    // Default: 2.5 seconds
        'critical' => 6000,   // Default: 6 seconds
    ],
];
```

**Recommended Thresholds**:
- **Production**: Use defaults (2-8 seconds)
- **High-traffic periods**: Lower to 1.5-6 seconds for stricter monitoring
- **Development/Testing**: Raise to 5-15 seconds to reduce noise

### API Timeouts

API timeout configuration is in `config/amazon.php`:

```php
'api_timeouts' => [
    'connect_timeout' => env('AMAZON_CONNECT_TIMEOUT', 10),  // Connection timeout
    'request_timeout' => env('AMAZON_REQUEST_TIMEOUT', 30),  // Request timeout
    'token_refresh_timeout' => env('AMAZON_TOKEN_TIMEOUT', 30),
],
```

These timeouts prevent tests from hanging indefinitely if Amazon API is unresponsive.

---

## 🔧 Laravel Scheduler Setup

### Cron Job Configuration

The Laravel scheduler must be running for automated monitoring. Add this to your crontab:

```bash
* * * * * cd /path/to/clinship/aggr && php artisan schedule:run >> /dev/null 2>&1
```

### Verify Scheduler is Running

```bash
# List scheduled commands
php artisan schedule:list

# Expected output should include:
# */15 * * * *  amazon:monitor-latency .............. Next Due: 7 minutes from now
```

### Manual Execution (for testing)

```bash
# Run monitoring manually
php artisan amazon:monitor-latency

# Run with verbose output
php artisan amazon:monitor-latency -v

# Force send alert (even if healthy)
php artisan amazon:monitor-latency --force
```

---

## 📁 Related Files

| File Path | Purpose | Type |
|-----------|---------|------|
| `app/Services/AmazonLatencyMonitor.php` | Core latency testing service | Service |
| `app/Console/Commands/clinship_command/MonitorAmazonLatency.php` | Monitoring command | Command |
| `app/Mail/AmazonLatencyAlert.php` | Email alert mailable | Mailable |
| `resources/views/emails/amazon_latency_alert.blade.php` | Email template | View |
| `app/Console/Kernel.php` | Command registration & scheduling | Configuration |
| `config/amazon.php` | Amazon API configuration | Configuration |
| `storage/app/Commands_logs/amazon_latency_monitor.log` | Monitoring logs | Log File |
| `storage/logs/laravel.log` | Laravel application logs | Log File |

---

## 📈 Historical Metrics

### Storage Mechanism

Metrics are stored in cache with hourly keys:
- **Key Format**: `amazon_latency_metrics_YYYY-MM-DD-HH`
- **TTL**: 24 hours (1440 minutes)
- **Storage**: Redis/File cache (based on configuration)

### Retrieving Historical Data

```php
// In tinker or code
$monitor = new \App\Services\AmazonLatencyMonitor();

// Get last 24 hours of metrics
$metrics = $monitor->getHistoricalMetrics(24);

// Get last 6 hours of metrics
$metrics = $monitor->getHistoricalMetrics(6);

// Structure:
// [
//     '2024-01-15 14:00' => [
//         ['timestamp' => '...', 'summary' => [...], 'results' => [...]],
//         ['timestamp' => '...', 'summary' => [...], 'results' => [...]],
//     ],
//     '2024-01-15 13:00' => [...],
// ]
```

### Analysis Queries

```bash
# View historical metrics in tinker
php artisan tinker

>>> $monitor = new \App\Services\AmazonLatencyMonitor();
>>> $metrics = $monitor->getHistoricalMetrics(24);
>>> foreach ($metrics as $hour => $tests) {
...     echo "$hour: " . count($tests) . " tests\n";
... }
```

---

## 🛠️ Troubleshooting

### Alert Email Not Received

1. **Check mail configuration**:
   ```bash
   php artisan config:cache
   php artisan cache:clear
   ```

2. **Verify mail settings in `.env`**:
   ```
   MAIL_DRIVER=smtp
   MAIL_HOST=smtp.example.com
   MAIL_PORT=587
   MAIL_USERNAME=your-email@example.com
   MAIL_PASSWORD=your-password
   MAIL_ENCRYPTION=tls
   ```

3. **Test with force flag**:
   ```bash
   php artisan amazon:monitor-latency --force
   ```

4. **Check logs**:
   ```bash
   tail -f storage/logs/laravel.log | grep LATENCY_MONITOR
   tail -f storage/app/Commands_logs/amazon_latency_monitor.log
   ```

### Command Not Running Automatically

1. **Verify cron job**:
   ```bash
   crontab -l | grep artisan
   ```

2. **Check scheduler**:
   ```bash
   php artisan schedule:list
   ```

3. **Run scheduler manually**:
   ```bash
   php artisan schedule:run
   ```

### False Alerts (Alerts when latency is normal)

1. **Review thresholds** - May be set too low
2. **Check network** - Local network issues affecting tests
3. **Verify Amazon status** - Amazon may be experiencing regional issues
4. **Review historical data** - Compare with past measurements

### Tests Always Failing

1. **Check API credentials**:
   ```bash
   php artisan tinker
   >>> config('amazon.client_id')
   >>> config('amazon.refresh_token')
   ```

2. **Test token refresh manually**:
   ```bash
   php artisan tinker
   >>> $service = app(\App\Services\AmazonApiService::class);
   >>> $token = $service->getAccessTokenWithRetry();
   >>> echo $token;
   ```

3. **Check network connectivity**:
   ```bash
   curl -I https://api.amazon.co.uk/auth/o2/token
   curl -I https://sellingpartnerapi-eu.amazon.com
   ```

4. **Review DNS**:
   ```bash
   nslookup api.amazon.com
   nslookup sellingpartnerapi-eu.amazon.com
   ```

### High Latency Persists

1. **Check AWS Status**: https://status.aws.amazon.com/
2. **Verify server resources**:
   ```bash
   top
   free -h
   df -h
   ping -c 10 8.8.8.8
   ```
3. **Network diagnostics**:
   ```bash
   traceroute sellingpartnerapi-eu.amazon.com
   mtr sellingpartnerapi-eu.amazon.com
   ```
4. **Contact Amazon Support** if issue is on their end

---

## 🎯 Success Criteria

The Amazon API Latency Monitoring System is working correctly when:

1. ✅ **Command executes every 15 minutes** via Laravel scheduler
2. ✅ **Tests both APIs** (Token API and Shipping API)
3. ✅ **Measures latency accurately** in milliseconds
4. ✅ **Determines status correctly** (healthy/warning/critical/error)
5. ✅ **Calculates average latency** from successful tests
6. ✅ **Sends alert emails** when thresholds are exceeded
7. ✅ **Includes comprehensive data** in alert emails
8. ✅ **Stores metrics** for historical analysis
9. ✅ **Handles errors gracefully** without crashing
10. ✅ **Provides actionable troubleshooting** information
11. ✅ **Does NOT alert** when latency is healthy (unless --force)
12. ✅ **Logs all activity** for debugging and auditing

---

## 🚨 Alert Response Procedures

### When Warning Alert Received

1. **Acknowledge** receipt within 5 minutes
2. **Check AWS Status** dashboard for known issues
3. **Review logs** for patterns or anomalies
4. **Monitor next few checks** (wait 15-30 minutes)
5. **If persists**, investigate server and network
6. **Document findings** in incident log

### When Critical Alert Received

1. **Acknowledge** receipt within 2 minutes
2. **Immediately check AWS Status** dashboard
3. **Run manual test** with verbose logging
4. **Check server resources** (CPU, memory, network)
5. **Review recent changes** (deployments, config)
6. **Escalate to senior engineer** if not resolved in 15 minutes
7. **Contact Amazon Support** if issue is on their side
8. **Notify stakeholders** if business impact expected

### When Error Alert Received

1. **Acknowledge** receipt within 2 minutes
2. **Check credentials** are valid and active
3. **Verify network connectivity** to Amazon
4. **Check firewall/security groups** for blocks
5. **Review application logs** for auth errors
6. **Test token refresh** manually
7. **Escalate immediately** if authentication or connectivity issue
8. **Document root cause** once resolved

---

## 📞 Support & Contacts

### Amazon Support
- **SP-API Support**: https://developer.amazonservices.com/support
- **AWS Status**: https://status.aws.amazon.com/
- **Documentation**: https://developer-docs.amazon.com/sp-api/

### Internal Team Contacts
- **Primary**: it@asnmcare.com
- **Team**: jyotsna.saxena@asnmcare.com, vivek.jadon@asnmcare.com, piyush@asnmcare.com, riteshsr@asnmcare.com, shivichan95@gmail.com

---

## 📝 Version History

- **Version 1.0** - Initial implementation (2024-01-15)
  - Token API latency monitoring
  - Shipping API latency monitoring
  - Every 15-minute monitoring schedule
  - Email alerts with comprehensive diagnostics
  - Historical metrics storage
  - Status-based alerting (healthy/warning/critical/error)
  - Production ready ✅

---

## 🔒 Security Considerations

1. **API credentials** stored in .env (not in code)
2. **Email addresses** hardcoded in Mailable (controlled access)
3. **No sensitive data** exposed in email alerts
4. **Test endpoints** use non-sensitive probes (tracking with fake ID)
5. **Metrics data** stored in cache with 24-hour TTL
6. **Logs sanitized** to avoid credential exposure

---

## 📚 Additional Notes

### Why 15-Minute Monitoring?
- **Balanced Detection**: Catches issues quickly without excessive API calls
- **Cost Effective**: Minimizes monitoring overhead
- **Actionable Timeframe**: Allows time for issue investigation and resolution
- **SLA Alignment**: Matches typical SLA response times

### Why Test with Fake Shipment ID?
- **Lightweight**: 404 response is fast and doesn't consume resources
- **Latency Focus**: Measures network and API latency, not business logic
- **No Side Effects**: Doesn't create, modify, or delete real data
- **Safe for Production**: Can run in production without risk

### Integration with Existing Systems
- **Uses same email infrastructure** as other monitoring systems
- **Follows logging patterns** of Amazon API integration
- **Compatible with Laravel 5.4** framework
- **Works with existing rate limiter** and token management
- **Does not interfere** with production API calls

### Performance Impact
- **Minimal overhead**: 2-3 API calls every 15 minutes
- **No database queries**: Uses cache for metrics storage
- **Fast execution**: Typically completes in < 5 seconds
- **Non-blocking**: Runs in background via scheduler

---

**Documentation Complete** ✅

For questions or issues, contact the IT team at it@asnmcare.com
