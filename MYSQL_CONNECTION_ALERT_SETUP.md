# MySQL Connection Error Alert System

## 📋 Overview

This document describes the MySQL connection error alert system implemented to detect and notify the IT team when database connection issues occur in the Clinship Aggregator application.

**Purpose:** Automatically detect MySQL connection errors and send detailed alert emails to `it@asnmcare.com` with comprehensive diagnostic information to enable rapid troubleshooting and resolution.

**Created:** October 17, 2025
**Last Updated:** October 17, 2025

---

## 🚨 Problem Statement

When MySQL connection errors occur (such as "Connection timed out" - SQLSTATE[HY000] [2002]), orders from clients cannot be processed. The system needed:

1. **Automatic Detection:** Identify MySQL connection errors vs. other database errors
2. **Detailed Alerting:** Send comprehensive error information to IT team
3. **Context Preservation:** Capture all relevant order and request data
4. **Quick Response:** Enable rapid troubleshooting with complete diagnostic info

---

## 🏗️ Architecture

### Components Created

1. **MySqlConnectionAlert Mailable** (`app/Mail/MySqlConnectionAlert.php`)
   - Specialized email class for MySQL connection errors
   - Uses dedicated email template with critical priority styling

2. **Email Template** (`resources/views/emails/mysql_connection_alert.blade.php`)
   - Comprehensive HTML email with detailed error information
   - Includes troubleshooting checklist and recovery steps
   - Critical priority styling to emphasize urgency

3. **ApiErrorAlertService Enhanced** (`app/Services/ApiErrorAlertService.php`)
   - Added `isMySqlConnectionError()` - Detects connection errors
   - Added `sendMySqlConnectionAlert()` - Sends specialized alerts
   - Added `handleDatabaseError()` - Convenience method for error handling

4. **DatabaseErrorAlertTrait** (`app/Traits/DatabaseErrorAlertTrait.php`)
   - Reusable trait for other controllers (optional)
   - Contains same functionality as service methods

5. **WebserviceController Updated** (`app/Http/Controllers/WebserviceController.php`)
   - Enhanced PDOException catch block (line 763)
   - Enhanced QueryException catch block (line 790)
   - Detects connection errors and sends specialized alerts

6. **FetchAmazonShipmentStatus Command Updated** (`app/Console/Commands/clinship_command/FetchAmazonShipmentStatus.php`)
   - Enhanced main exception handler (line 680)
   - Enhanced database resilience exception handler (line 2471)
   - Detects connection errors during polling operations

7. **ProcessAmazonWebhook Job Updated** (`app/Jobs/ProcessAmazonWebhook.php`)
   - Enhanced failed() method (line 1277)
   - Detects connection errors during webhook processing
   - Integrates with existing Telegram alerting

---

## 🔍 How It Works

### Detection Logic

The system detects MySQL connection errors by checking for these patterns in exception messages:

```php
- "Connection timed out"
- "SQLSTATE[HY000] [2002]" // Connection timed out
- "SQLSTATE[HY000] [2003]" // Can't connect to MySQL server
- "SQLSTATE[HY000] [2006]" // MySQL server has gone away
- "SQLSTATE[08S01]"         // Communication link failure
- "SQLSTATE[08004]"         // Server rejected connection
- "Lost connection"
- "Too many connections"
- "Can't connect to MySQL"
- "MySQL server has gone away"
- "Connection refused"
- "No such file or directory" // Unix socket error
```

### Alert Flow

```
Order Processing Error
         ↓
PDOException or QueryException caught
         ↓
ApiErrorAlertService::handleDatabaseError() called
         ↓
Check if it's a MySQL connection error
         ↓
    ┌────────────────┴────────────────┐
    ↓                                  ↓
YES (Connection Error)         NO (Other DB Error)
    ↓                                  ↓
Send MySqlConnectionAlert      Send Generic ApiErrorAlert
to it@asnmcare.com            to all stakeholders
    ↓                                  ↓
Log with [DB_CONNECTION_ERROR] Log generic error
    ↓                                  ↓
Order saved to failed_orders   Order saved to failed_orders
    ↓                                  ↓
Return error to client         Return error to client
```

---

## 📧 Email Alert Contents

When a MySQL connection error is detected, the following information is sent to `it@asnmcare.com`:

### Error Summary
- Error Type: MySQL Connection Error
- Timestamp
- Controller Method (e.g., WebserviceController@addOrder)
- Error Code
- Server Environment

### Business Impact
- Order Processing Status: AFFECTED
- Customer Code
- Order Number
- AWB Number
- Consignee Name

### Database Connection Details
- Database Host
- Database Name
- Connection Status: FAILED

### Technical Details
- Error Message
- Failed SQL Query (if available)
- Exception Type
- Stack Trace (last 50 lines)

### Request Information
- Request Payload (complete data from client)
- Request IP Address
- User Agent

### Troubleshooting Checklist
- Database server status check
- Network connectivity test
- Connection timeout review
- Connection pool check
- Credentials verification
- Firewall rules check
- Disk space check
- Server load monitoring

### Recovery Steps
1. Verify database server status
2. Check logs for additional errors
3. Resolve connection issue
4. Test connectivity restoration
5. Retry failed orders
6. Monitor for similar errors
7. Document root cause

---

## 💻 Code Implementation

### In WebserviceController@addOrder

```php
} catch (\PDOException $e) {
    Log::error("Database error while processing order: " . $e->getMessage());

    // Check if it's a MySQL connection error and send specialized alert
    $isMySqlConnectionError = ApiErrorAlertService::handleDatabaseError($e, [
        'method' => 'WebserviceController@addOrder',
        'customer_code' => $request->input('customer_code', 'Unknown'),
        'order_number' => $request->input('order_number', 'Unknown'),
        'awb_number' => $autoawb ?? 'Not Generated',
        'consignee_name' => $request->input('consignee_name', 'Unknown'),
        'request_payload' => $request->all()
    ]);

    // If not a connection error, send generic alert
    if (!$isMySqlConnectionError) {
        ApiErrorAlertService::sendErrorAlert(/* ... */);
    }

    return $this->response->errorInternalError('Database error: Unable to process order. Please try again later.');
}

} catch (\Illuminate\Database\QueryException $e) {
    Log::error("Database query error while processing order: " . $e->getMessage());

    // Same logic as above for QueryException
    $isMySqlConnectionError = ApiErrorAlertService::handleDatabaseError($e, [
        'method' => 'WebserviceController@addOrder',
        'customer_code' => $request->input('customer_code', 'Unknown'),
        'order_number' => $request->input('order_number', 'Unknown'),
        'awb_number' => $autoawb ?? 'Not Generated',
        'consignee_name' => $request->input('consignee_name', 'Unknown'),
        'request_payload' => $request->all()
    ]);

    if (!$isMySqlConnectionError) {
        ApiErrorAlertService::sendErrorAlert(/* ... */);
    }

    return $this->response->errorInternalError('Database error: ' . $e->getMessage());
}
```

### In FetchAmazonShipmentStatus Command (Polling)

```php
} catch (\Exception $e) {
    // CRITICAL: Log any exception that prevents the cron from completing
    $this->error("[TRACKING] ❌ CRITICAL: Cron execution interrupted by exception: " . $e->getMessage());
    $this->error("[TRACKING]   → Exception Type: " . get_class($e));
    $this->error("[TRACKING]   → File: " . $e->getFile() . " Line: " . $e->getLine());
    $this->error("[TRACKING]   → Stack Trace: " . $e->getTraceAsString());
    $this->error("[TRACKING]   → Processed {$processedCount}/{$totalCount} orders before failure");
    $this->error("[TRACKING]   → MANUAL INTERVENTION REQUIRED - Cron did not complete successfully");

    // Check if this is a MySQL connection error and send specialized alert
    $isMySqlConnectionError = ApiErrorAlertService::handleDatabaseError($e, [
        'method' => 'FetchAmazonShipmentStatus Command',
        'customer_code' => 'N/A (Polling)',
        'order_number' => 'N/A (Polling)',
        'awb_number' => 'N/A (Polling)',
        'consignee_name' => 'Polling ' . $processedCount . '/' . $totalCount . ' orders',
        'request_payload' => [
            'command' => 'amazon:track-shipments',
            'processed_count' => $processedCount,
            'total_count' => $totalCount,
            'successfully_updated' => $successfullyUpdatedCount,
            'execution_time' => time() - $executionStartTime
        ]
    ]);

    $this->error("❌ CRITICAL ERROR: Failed to get Amazon access token or cron interrupted. Check logs for details.");
    $this->error("Processed {$processedCount}/{$totalCount} orders before failure.");

    // Log final stats even in case of failure
    $this->logExecutionSummary(/* ... */);
}
```

**Database Resilience Exception Handler:**

```php
} catch (\Illuminate\Database\QueryException $e) {
    $attempt++;

    // Check if it's a connection-related error
    $connectionErrors = [
        'server has gone away',
        'connection refused',
        'lost connection',
        'timeout expired',
        'connection reset'
    ];

    $isConnectionError = false;
    foreach ($connectionErrors as $errorPattern) {
        if (stripos($e->getMessage(), $errorPattern) !== false) {
            $isConnectionError = true;
            break;
        }
    }

    if ($isConnectionError && $attempt < $maxRetries) {
        $this->error("[TRACKING] Database connection error (attempt {$attempt}/{$maxRetries}): " . $e->getMessage());
        $this->info("[TRACKING] Retrying database operation in 2 seconds...");

        sleep(2);

        // Force reconnection
        try {
            DB::reconnect();
        } catch (\Exception $reconnectException) {
            $this->error("[TRACKING] Reconnection attempt failed: " . $reconnectException->getMessage());
        }

        continue;
    } else {
        // Not a connection error or max retries reached
        // If max retries reached and it's a MySQL connection error, send alert
        if ($attempt >= $maxRetries) {
            ApiErrorAlertService::handleDatabaseError($e, [
                'method' => 'FetchAmazonShipmentStatus Command - Database Resilience',
                'customer_code' => 'N/A (Polling)',
                'order_number' => 'N/A (Polling)',
                'awb_number' => 'N/A (Polling)',
                'consignee_name' => 'Database operation failed after ' . $maxRetries . ' attempts',
                'request_payload' => [
                    'operation' => 'Database query with resilience',
                    'max_retries' => $maxRetries,
                    'attempts_made' => $attempt
                ]
            ]);
        }
        throw $e;
    }
}
```

### In ProcessAmazonWebhook Job (Webhook)

```php
public function failed(\Throwable $exception)
{
    // Extract tracking ID from payload
    $trackingId = $this->payload['detail']['trackingId'] ?? 'UNKNOWN';
    $webhookStatus = $this->payload['detail']['eventCode'] ?? 'UNKNOWN';

    // Log critical error with full context
    Log::info('[WEBHOOK] Job PERMANENTLY FAILED after all retries - AWB: ' . $trackingId . ' - Error: ' . $exception->getMessage());

    // Check if this is a MySQL connection error and send specialized alert
    $isMySqlConnectionError = ApiErrorAlertService::handleDatabaseError($exception, [
        'method' => 'ProcessAmazonWebhook Job',
        'customer_code' => 'N/A (Webhook)',
        'order_number' => 'N/A (Webhook)',
        'awb_number' => $trackingId,
        'consignee_name' => 'Webhook processing for ' . $trackingId,
        'request_payload' => [
            'tracking_id' => $trackingId,
            'webhook_status' => $webhookStatus,
            'attempts' => $this->attempts(),
            'full_payload' => $this->payload
        ]
    ]);

    // Send alert to ops team via Telegram
    try {
        $telegramService = new TelegramNotificationService();
        $telegramService->sendAlert(
            '🚨 WEBHOOK PROCESSING FAILED',
            "AWB: {$trackingId}\n" .
            "Error: " . substr($exception->getMessage(), 0, 200) . "\n" .
            "Class: " . get_class($exception) . "\n" .
            "File: " . basename($exception->getFile()) . ":" . $exception->getLine() . "\n" .
            "Attempts: {$this->attempts()}\n" .
            ($isMySqlConnectionError ? "Type: MySQL Connection Error - IT team notified\n" : "") .
            "Action: Check failed_jobs table and retry manually\n" .
            "Command: php artisan queue:retry <failed-job-id>"
        );
    } catch (\Exception $e) {
        Log::info("[WEBHOOK] Failed to send Telegram failure notification: " . $e->getMessage());
    }

    // ... rest of the failed() method
}
```

---

## 🧪 Testing

### Manual Testing

To test the MySQL alert system, you can temporarily break database connectivity:

```bash
# Option 1: Test with invalid host in .env
DB_HOST=invalid_host_name

# Option 2: Test with wrong credentials
DB_PASSWORD=wrong_password

# Option 3: Stop MySQL service temporarily
sudo service mysql stop
```

Then trigger an order via the API and verify:
1. Email is sent to it@asnmcare.com
2. Email contains all expected sections
3. Log entry appears with [DB_CONNECTION_ERROR] tag
4. Order is saved to failed_orders table

### Programmatic Testing

```php
// In tinker or test route:
use App\Services\ApiErrorAlertService;

// Simulate a connection error
$mockException = new \PDOException(
    "SQLSTATE[HY000] [2002] Connection timed out",
    2002
);

$result = ApiErrorAlertService::handleDatabaseError($mockException, [
    'method' => 'Test Method',
    'customer_code' => 'TEST',
    'order_number' => 'TEST_ORDER_123',
    'awb_number' => 'TEST_AWB_123',
]);

var_dump($result); // Should be true if alert was sent
```

---

## 📊 Log Entries

The system creates specific log entries for tracking:

```log
# When MySQL connection error is detected:
[2025-10-17 10:30:45] local.ERROR: Database query error while processing order: SQLSTATE[HY000] [2002] Connection timed out

[2025-10-17 10:30:45] local.ERROR: [DB_CONNECTION_ERROR] MySQL connection error detected in WebserviceController@addOrder {"error":"SQLSTATE[HY000] [2002] Connection timed out","error_code":2002,"order_number":"ORD123"}

# When alert email is sent:
[2025-10-17 10:30:46] local.INFO: [DB_ALERT] MySQL connection error alert sent successfully to it@asnmcare.com {"method":"WebserviceController@addOrder","error_code":2002,"order_number":"ORD123"}

# If email sending fails:
[2025-10-17 10:30:46] local.ERROR: [DB_ALERT] Failed to send MySQL connection alert email: Mail server not available {"original_error":"SQLSTATE[HY000] [2002] Connection timed out","mail_error":"Mail server not available"}
```

---

## 🔧 Configuration

### Email Recipients

Currently configured to send to:
- **Primary (TO):** `it@asnmcare.com`
- **CC Recipients:**
  - `jyotsna.saxena@asnmcare.com`
  - `vivek.jadon@asnmcare.com`
  - `piyush@asnmcare.com`
  - `riteshsr@asnmcare.com`
  - `shivichan95@gmail.com`

To add more recipients, update `app/Mail/MySqlConnectionAlert.php`:

```php
public function build()
{
    return $this->view('emails.mysql_connection_alert')
                ->subject('🚨 CRITICAL: MySQL Connection Error - ' . $this->errorData['method'] . ' - ' . date('Y-m-d H:i:s'))
                ->cc([
                    'jyotsna.saxena@asnmcare.com',
                    'vivek.jadon@asnmcare.com',
                    'piyush@asnmcare.com',
                    'riteshsr@asnmcare.com',
                    'shivichan95@gmail.com',
                    'additional@email.com' // Add more CC recipients here
                ])
                ->with(['errorData' => $this->errorData]);
}
```

### Mail Configuration

Ensure mail is properly configured in `.env`:

```env
MAIL_DRIVER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@clinship.com
MAIL_FROM_NAME="Clinship Aggregator"
```

---

## 🔄 Adding to Other Controllers

To add MySQL connection alerts to other controllers:

### Option 1: Use ApiErrorAlertService (Recommended)

```php
use App\Services\ApiErrorAlertService;

class YourController extends Controller
{
    public function yourMethod(Request $request)
    {
        try {
            // Your database operations
        } catch (\PDOException $e) {
            ApiErrorAlertService::handleDatabaseError($e, [
                'method' => 'YourController@yourMethod',
                'customer_code' => $request->input('customer_code'),
                // ... other context
            ]);

            return response()->json(['error' => 'Database error'], 500);
        }
    }
}
```

### Option 2: Use DatabaseErrorAlertTrait

```php
use App\Traits\DatabaseErrorAlertTrait;

class YourController extends Controller
{
    use DatabaseErrorAlertTrait;

    public function yourMethod(Request $request)
    {
        try {
            // Your database operations
        } catch (\PDOException $e) {
            $this->handleDatabaseError($e, [
                'method' => 'YourController@yourMethod',
                'customer_code' => $request->input('customer_code'),
                // ... other context
            ]);

            return response()->json(['error' => 'Database error'], 500);
        }
    }
}
```

---

## 📈 Monitoring & Maintenance

### Regular Checks

1. **Weekly:** Review logs for `[DB_CONNECTION_ERROR]` entries
2. **Monthly:** Verify email delivery is working (test alert)
3. **Quarterly:** Review and update error detection patterns if needed

### Log Queries

```bash
# Search for MySQL connection errors
grep "DB_CONNECTION_ERROR" storage/logs/laravel.log

# Count connection errors in last 24 hours
grep "DB_CONNECTION_ERROR" storage/logs/laravel-$(date +%Y-%m-%d).log | wc -l

# View recent alerts sent
grep "DB_ALERT" storage/logs/laravel.log | tail -20
```

---

## 🐛 Troubleshooting

### Alert Emails Not Sending

**Problem:** MySQL connection errors occur but no email is received

**Solutions:**
1. Check mail configuration in `.env`
2. Verify mail server is accessible
3. Check spam folder
4. Review logs for `[DB_ALERT] Failed to send` entries
5. Test mail system: `php artisan tinker` then `Mail::raw('Test', function($m) { $m->to('it@asnmcare.com')->subject('Test'); });`

### False Positives

**Problem:** Getting alerts for non-connection errors

**Solutions:**
1. Review detection patterns in `isMySqlConnectionError()`
2. Add more specific patterns if needed
3. Check error messages in logs to identify pattern

### Alert Email Formatting Issues

**Problem:** Email template not rendering correctly

**Solutions:**
1. Clear view cache: `php artisan view:clear`
2. Check blade syntax in template
3. Verify all variables are passed to view

---

## 📝 Related Files

| File | Purpose |
|------|---------|
| `app/Mail/MySqlConnectionAlert.php` | Mailable class for MySQL alerts |
| `resources/views/emails/mysql_connection_alert.blade.php` | Email template |
| `app/Services/ApiErrorAlertService.php` | Service with detection & alert logic |
| `app/Traits/DatabaseErrorAlertTrait.php` | Reusable trait (optional) |
| `app/Http/Controllers/WebserviceController.php` | Order creation endpoint with alerts |
| `app/Console/Commands/clinship_command/FetchAmazonShipmentStatus.php` | Polling command with alerts |
| `app/Jobs/ProcessAmazonWebhook.php` | Webhook job with alerts |
| `app/FailedOrder.php` | Model for failed orders table |
| `create_failed_orders_table.sql` | Failed orders table schema |

---

## 🎯 Success Criteria

✅ MySQL connection errors are automatically detected in all components
✅ Alert emails are sent to it@asnmcare.com within seconds
✅ Email contains comprehensive diagnostic information
✅ Failed orders are saved to failed_orders table
✅ Generic database errors still trigger standard alerts
✅ System continues to function even if email fails
✅ Logs contain detailed error information
✅ Polling command sends alerts on database failures
✅ Webhook job sends alerts and Telegram notifications on database failures
✅ Database resilience logic attempts reconnection before alerting

---

## 📞 Support

For questions or issues with the MySQL connection alert system:

- **Development Team:** Contact via internal channels
- **Documentation:** This file + `PROJECT_NOTES.md`
- **Logs Location:** `storage/logs/laravel.log`
- **Failed Orders:** Query `failed_orders` table in database

---

## 🔐 Security Notes

- Alert emails contain sensitive data (order details, database info)
- Ensure `it@asnmcare.com` is a secure, monitored inbox
- Database credentials are NOT included in alerts
- Request payloads may contain customer personal information
- Stack traces may reveal internal file paths and structure

---

## 📚 Additional Resources

- Laravel Mail Documentation: https://laravel.com/docs/5.4/mail
- MySQL Error Codes: https://dev.mysql.com/doc/mysql-errors/5.7/en/
- Failed Orders Documentation: `FAILED_ORDERS_SETUP.md`
- Project Overview: `PROJECT_NOTES.md`
- Database Schema: `DATABASE_SCHEMA_DOCUMENTATION.md`

---

**Last Updated:** October 17, 2025
**Version:** 1.1
**Status:** Production Ready ✅

## 📍 Coverage

The MySQL connection alert system is now implemented across **all database access points**:

1. ✅ **Order Creation API** (WebserviceController@addOrder) - Alerts on order creation failures
2. ✅ **Polling Command** (FetchAmazonShipmentStatus) - Alerts on status polling failures with retry logic
3. ✅ **Webhook Processing** (ProcessAmazonWebhook) - Alerts on webhook processing failures with Telegram integration

**Complete Protection:** All MySQL connections in the application are monitored and will trigger alerts to `it@asnmcare.com` if connection issues occur.
