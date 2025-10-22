# SAVANA Order Monitoring System - Setup Documentation

## 📋 Overview

This document describes the **SAVANA Order Monitoring System**, an automated alert mechanism that monitors order creation activity from the SAVANA client and sends email alerts when no orders have been created in the last hour.

### Purpose
- **Proactive Monitoring**: Detect when SAVANA client stops creating orders
- **Early Warning System**: Alert IT team immediately when order flow stops
- **Business Continuity**: Minimize downtime by enabling quick response to issues
- **Client Relationship**: Maintain service quality by addressing issues promptly

### Problem Statement
The SAVANA client regularly creates orders through the Clinship aggregator system. If no orders are created for an extended period (1 hour), it could indicate:
- API integration issues
- Client system downtime
- Network connectivity problems
- Database connection errors
- Authentication/credential issues

---

## 🏗️ Architecture & Components

### 1. **Console Command**
- **File**: `app/Console/Commands/clinship_command/MonitorSavanaOrders.php`
- **Command Signature**: `savana:monitor-orders`
- **Purpose**: Checks database for SAVANA orders in the last hour
- **Execution**: Runs automatically every hour via Laravel scheduler

### 2. **Mailable Class**
- **File**: `app/Mail/SavanaNoOrdersAlert.php`
- **Purpose**: Defines the alert email structure and recipients
- **Recipients**:
  - **TO**: it@asnmcare.com
  - **CC**: jyotsna.saxena@asnmcare.com, vivek.jadon@asnmcare.com, piyush@asnmcare.com, riteshsr@asnmcare.com, shivichan95@gmail.com

### 3. **Email Template**
- **File**: `resources/views/emails/savana_no_orders_alert.blade.php`
- **Features**:
  - Warning-themed design (orange alert colors)
  - Comprehensive alert details
  - Last order information
  - Business impact assessment
  - Troubleshooting checklist
  - Action items for IT team
  - SAVANA contact information

### 4. **Task Scheduler**
- **File**: `app/Console/Kernel.php`
- **Schedule**: Runs hourly (on the hour)
- **Log File**: `storage/app/Commands_logs/savana_orders_monitor.log`

---

## 🔍 Detection Logic

### Monitoring Window
- **Duration**: 1 hour (60 minutes)
- **Check From**: Current time - 1 hour
- **Check To**: Current time

### Query Logic
```php
$ordersCount = Order::whereBetween('created_at', [$checkFrom, $checkTo])
                    ->whereIn('customer_name', ['savana', 'SAVANA'])
                    ->count();
```

### Alert Conditions
- **Alert Triggered**: When `$ordersCount === 0`
- **No Alert**: When `$ordersCount > 0`

### Additional Data Retrieved
When alert is triggered, the system also fetches:
- Last order created by SAVANA (any time in history)
- Time elapsed since last order
- Last order details (AWB, status, consignee, etc.)

---

## 📧 Email Alert Contents

### Header Information
- **Subject**: `⚠️ ALERT: No Orders from SAVANA Client in Last Hour - [timestamp]`
- **Alert Icon**: ⚠️ (Warning symbol)
- **Priority**: Warning level (orange theme)

### Alert Details Table
| Field | Description |
|-------|-------------|
| Client Name | SAVANA (highlighted) |
| Alert Type | No Orders Alert (badge) |
| Alert Triggered At | Timestamp when alert was sent |
| Monitoring Period | Last 1 Hour |
| Check Window | Start and end timestamps |
| Orders Found | 0 Orders (highlighted in red) |

### Last Order Information (if available)
- Order Number
- AWB Number
- Created At timestamp
- Time Since Last Order (human-readable)
- Current Status
- Consignee Name

### Potential Business Impact
- Order Processing disruption
- API Integration issues
- Client System downtime
- Revenue Impact assessment

### Immediate Actions Required (Checklist)
1. Contact SAVANA Client to verify system status
2. Check API Logs in WebserviceController
3. Verify API Credentials (API key active)
4. Check Database Connection errors
5. Verify Network connectivity
6. Check Server Health and resources
7. Review Recent code deployments

### Troubleshooting Checklist
- ✅ Check Laravel logs: `storage/logs/laravel.log`
- ✅ Check WebserviceController logs for SAVANA requests
- ✅ Verify SAVANA API credentials in users table
- ✅ Test SAVANA API endpoint manually
- ✅ Check MySQL connection status
- ✅ Review server resource usage
- ✅ Contact SAVANA technical team
- ✅ Check if other clients are affected

### System Information
- Environment (Production/Staging)
- Server Time
- Monitoring Command signature
- Alert Frequency
- Next scheduled check time

### SAVANA Contact Information
- **Email**: lm@urbanic.com, rishi.gaurav@urbanic.com
- **Action**: Immediate notification recommended

---

## 🚀 Implementation

### Files Created

1. **app/Console/Commands/clinship_command/MonitorSavanaOrders.php**
   - Console command that performs the monitoring check
   - Queries database for SAVANA orders in last hour
   - Triggers alert if no orders found
   - Logs monitoring activity
   - Handles exceptions gracefully

2. **app/Mail/SavanaNoOrdersAlert.php**
   - Mailable class for the alert email
   - Defines subject line with timestamp
   - Sets TO and CC recipients
   - Passes alert data to email template

3. **resources/views/emails/savana_no_orders_alert.blade.php**
   - Professional HTML email template
   - Warning-themed design (orange colors)
   - Comprehensive diagnostic information
   - Action items and troubleshooting steps
   - Responsive design for mobile devices

### Files Modified

1. **app/Console/Kernel.php**
   - Added `MonitorSavanaOrders::class` to `$commands` array (line 63)
   - Added hourly schedule at lines 79-82:
   ```php
   $schedule->command('savana:monitor-orders')
           ->hourly()
           ->appendOutputTo(storage_path('app/Commands_logs/savana_orders_monitor.log'));
   ```

---

## 🧪 Testing

### Manual Testing

1. **Test the command manually**:
   ```bash
   php artisan savana:monitor-orders
   ```

2. **Expected Output** (when orders exist):
   ```
   [SAVANA_MONITOR] Starting SAVANA order monitoring check at 2024-01-15 14:30:00
   [SAVANA_MONITOR] Checking for orders from 2024-01-15 13:30:00 to 2024-01-15 14:30:00
   [SAVANA_MONITOR] Found 15 orders in the last hour
   [SAVANA_MONITOR] ✅ SAVANA is active - 15 orders created in the last hour
   [SAVANA_MONITOR] Monitoring check completed in 0.25 seconds
   ```

3. **Expected Output** (when NO orders - alert triggered):
   ```
   [SAVANA_MONITOR] Starting SAVANA order monitoring check at 2024-01-15 14:30:00
   [SAVANA_MONITOR] Checking for orders from 2024-01-15 13:30:00 to 2024-01-15 14:30:00
   [SAVANA_MONITOR] Found 0 orders in the last hour
   [SAVANA_MONITOR] ⚠️  ALERT: No orders found from SAVANA in the last hour!
   [SAVANA_MONITOR] Last order was created at: 2024-01-15 11:45:23
   [SAVANA_MONITOR] Time since last order: 2 hours and 45 minutes ago
   [SAVANA_MONITOR] Alert email sent successfully
   [SAVANA_MONITOR] Alert email sent to it@asnmcare.com with CC to team
   [SAVANA_MONITOR] Monitoring check completed in 0.42 seconds
   ```

### Verify Email Configuration

1. **Check mail configuration**:
   ```bash
   php artisan tinker
   >>> config('mail.driver')
   >>> config('mail.from.address')
   ```

2. **Test email sending** (optional - sends a test to SAVANA monitoring):
   ```bash
   php artisan tinker
   >>> $data = ['alert_time' => now(), 'check_from' => now()->subHour(), 'check_to' => now(), 'environment' => 'test'];
   >>> Mail::to('it@asnmcare.com')->send(new App\Mail\SavanaNoOrdersAlert($data));
   ```

### Simulate No Orders Scenario

To test the alert without waiting for actual no-orders situation:

1. **Temporarily modify the customer name check** in `MonitorSavanaOrders.php`:
   ```php
   // Change this (line ~60):
   ->whereIn('customer_name', ['savana', 'SAVANA'])

   // To this (temporarily):
   ->whereIn('customer_name', ['savana_test_fake', 'SAVANA_TEST_FAKE'])
   ```

2. **Run the command**:
   ```bash
   php artisan savana:monitor-orders
   ```

3. **Verify**:
   - Alert email should be sent
   - Check inbox at it@asnmcare.com
   - Verify CC recipients received the email
   - Check log file: `storage/app/Commands_logs/savana_orders_monitor.log`

4. **Revert the change** after testing!

---

## 📊 Log Entries

### Successful Check (Orders Found)
```
[2024-01-15 14:30:00] local.INFO: [SAVANA_MONITOR] SAVANA activity normal
{"orders_count":15,"check_window":"2024-01-15 13:30:00 to 2024-01-15 14:30:00"}
```

### Alert Triggered (No Orders)
```
[2024-01-15 14:30:00] local.WARNING: [SAVANA_MONITOR] No orders alert sent
{
    "alert_id":"SAVANA_ALERT_20240115143000",
    "check_window":"2024-01-15 13:30:00 to 2024-01-15 14:30:00",
    "last_order_time":"2024-01-15 11:45:23",
    "time_since_last_order":"2 hours and 45 minutes ago"
}
```

### Error During Monitoring
```
[2024-01-15 14:30:00] local.ERROR: [SAVANA_MONITOR] Monitoring failed
{
    "error":"SQLSTATE[HY000] [2002] Connection timed out",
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

To modify recipients, edit `app/Mail/SavanaNoOrdersAlert.php`:
```php
public function build()
{
    return $this->view('emails.savana_no_orders_alert')
                ->subject('⚠️ ALERT: No Orders from SAVANA Client in Last Hour - ' . date('Y-m-d H:i:s'))
                ->cc([
                    // Add or remove email addresses here
                ])
                ->with(['alertData' => $this->alertData]);
}
```

### Monitoring Frequency

Currently set to **hourly**. To change frequency, edit `app/Console/Kernel.php`:

```php
// Current (hourly):
$schedule->command('savana:monitor-orders')->hourly();

// Every 30 minutes:
$schedule->command('savana:monitor-orders')->everyThirtyMinutes();

// Every 2 hours:
$schedule->command('savana:monitor-orders')->cron('0 */2 * * *');

// Twice daily (8 AM and 8 PM):
$schedule->command('savana:monitor-orders')->twiceDaily(8, 20);
```

### Monitoring Window

Currently set to **1 hour**. To change, edit `app/Console/Commands/clinship_command/MonitorSavanaOrders.php`:

```php
// Current (1 hour):
$checkFrom = $now->copy()->subHour();

// 2 hours:
$checkFrom = $now->copy()->subHours(2);

// 30 minutes:
$checkFrom = $now->copy()->subMinutes(30);
```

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
# 0 * * * *  savana:monitor-orders ................... Next Due: 1 hour from now
```

### Manual Execution (for testing)

```bash
# Run the monitoring command manually
php artisan savana:monitor-orders

# View the command output in real-time
php artisan savana:monitor-orders -v
```

---

## 📁 Related Files

| File Path | Purpose | Type |
|-----------|---------|------|
| `app/Console/Commands/clinship_command/MonitorSavanaOrders.php` | Main monitoring command | Command |
| `app/Mail/SavanaNoOrdersAlert.php` | Email alert mailable | Mailable |
| `resources/views/emails/savana_no_orders_alert.blade.php` | Email template | View |
| `app/Console/Kernel.php` | Command registration & scheduling | Configuration |
| `storage/app/Commands_logs/savana_orders_monitor.log` | Monitoring logs | Log File |
| `storage/logs/laravel.log` | Laravel application logs | Log File |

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
   MAIL_FROM_ADDRESS=noreply@clinship.com
   MAIL_FROM_NAME="Clinship Alerts"
   ```

3. **Check Laravel logs**:
   ```bash
   tail -f storage/logs/laravel.log | grep SAVANA_MONITOR
   ```

4. **Check command logs**:
   ```bash
   tail -f storage/app/Commands_logs/savana_orders_monitor.log
   ```

### Command Not Running Automatically

1. **Verify cron job is active**:
   ```bash
   crontab -l | grep artisan
   ```

2. **Check scheduler output**:
   ```bash
   php artisan schedule:list
   ```

3. **Run scheduler manually**:
   ```bash
   php artisan schedule:run
   ```

### False Alerts (Alert sent but orders exist)

1. **Check customer_name values in database**:
   ```sql
   SELECT DISTINCT customer_name FROM orders WHERE customer_name LIKE '%savana%';
   ```

2. **Verify case sensitivity**:
   - Command checks for both 'savana' and 'SAVANA'
   - If customer_name uses different case, update the whereIn clause

3. **Check timezone issues**:
   ```bash
   php artisan tinker
   >>> config('app.timezone')
   >>> now()
   ```

### Database Connection Errors

The monitoring command includes MySQL connection error handling:
- Detects connection errors automatically
- Sends MySQL connection alert via `ApiErrorAlertService`
- Logs the error for debugging
- Does not crash the monitoring system

---

## 🎯 Success Criteria

The SAVANA Order Monitoring System is working correctly when:

1. ✅ **Command executes hourly** via Laravel scheduler
2. ✅ **Logs activity** to `savana_orders_monitor.log`
3. ✅ **Detects no-order situations** within 1 hour window
4. ✅ **Sends alert emails** to IT team with CC to stakeholders
5. ✅ **Includes last order details** in alert (when available)
6. ✅ **Calculates time since last order** accurately
7. ✅ **Handles exceptions gracefully** without crashing
8. ✅ **Integrates with MySQL error alerting** when database errors occur
9. ✅ **Does NOT send alerts** when orders are being created normally
10. ✅ **Provides actionable troubleshooting information** in email

---

## 📈 Monitoring & Maintenance

### Regular Checks

1. **Weekly**: Review monitoring logs for any patterns
   ```bash
   grep "No orders alert" storage/app/Commands_logs/savana_orders_monitor.log
   ```

2. **Monthly**: Verify email recipients are still current
   ```bash
   # Update app/Mail/SavanaNoOrdersAlert.php if team changes
   ```

3. **After SAVANA changes**: Test monitoring if SAVANA updates their integration
   ```bash
   php artisan savana:monitor-orders
   ```

### Performance Considerations

- **Query Performance**: The monitoring query uses `created_at` with `whereBetween` - ensure index exists:
  ```sql
  CREATE INDEX idx_orders_customer_created ON orders(customer_name, created_at);
  ```

- **Memory Usage**: Command uses minimal memory (only counts + 1 order fetch)

- **Execution Time**: Typically < 1 second for the query

---

## 📞 Support & Contacts

### SAVANA Client Contacts
- **Email**: lm@urbanic.com, rishi.gaurav@urbanic.com
- **Purpose**: Contact when alerts are triggered to verify their system status

### Internal Team Contacts
- **Primary**: it@asnmcare.com
- **Team**: jyotsna.saxena@asnmcare.com, vivek.jadon@asnmcare.com, piyush@asnmcare.com, riteshsr@asnmcare.com, shivichan95@gmail.com

---

## 📝 Version History

- **Version 1.0** - Initial implementation (2024-01-15)
  - Hourly monitoring of SAVANA orders
  - Email alerts for no-orders situations
  - Comprehensive email template with troubleshooting
  - Integration with MySQL error alerting
  - Production ready ✅

---

## 🔒 Security Considerations

1. **Email addresses are hardcoded** in Mailable class (not in version control env files)
2. **No sensitive data** exposed in email alerts
3. **Database credentials** shown only as configured values (host/database name)
4. **Order details** limited to non-sensitive fields (order number, AWB, consignee name)
5. **Stack traces** limited to last 50 lines to prevent email bloat

---

## 📚 Additional Notes

### Why 1 Hour Window?
- SAVANA is an active client with regular order flow
- 1 hour is sufficient to detect issues without excessive false alarms
- Can be adjusted based on SAVANA's typical order volume patterns

### Why Hourly Checks?
- Balances timely detection with server resource usage
- Aligns with typical business response times
- Can be increased to 30-minute intervals if needed

### Integration with Existing Systems
- Uses same email infrastructure as MySQL connection alerts
- Follows same logging patterns as other monitoring commands
- Compatible with Laravel 5.4 framework
- Does not interfere with existing SAVANA MIS reports (runs at 6 AM, 12 PM, 6 PM)

---

**Documentation Complete** ✅

For questions or issues, contact the IT team at it@asnmcare.com
