# Amazon Order Resync Command

## Overview

The `amazon:resync-orders` command automatically detects and fixes orders where the `orders` table status doesn't match the latest `order_updates` table status, then resyncs them with Amazon's tracking API.

## Command Details

**File:** `app/Console/Commands/clinship_command/ResyncAmazonOrders.php`

**Command:** `php artisan amazon:resync-orders`

**Schedule:** Runs automatically every 5 minutes via Laravel scheduler

## What It Does

### Step 1: Find Orders to Resync
Finds ALL orders where:
- `delivery_partner = 'Amazon Shipping'`
- `orders.mapped_status` is NOT in `['Delivered', 'RTO Delivered']`
- `delivery_partner_awb` is NOT null

**Note:** This resets ALL non-terminal Amazon orders, not just mismatched ones.

### Step 2: Reset Orders to Booked
For each order:
- Sets `current_status` and `mapped_status` to `'Booked'`
- Resets all tracking fields:
  - `no_of_attempts = 0`
  - All attempt dates/remarks = `null`
  - `delivered_on = null`
  - `rto_initiated = 0`
  - `rto_initiated_on = null`
  - `intransit_on = null`
  - `last_updated_on/by = null`
- Sets `updated_at = created_at` (resets the timestamp)
- Deletes all `order_updates` records after the first "Booked" status

**IMPORTANT:** The `updated_at` column is intentionally set to `created_at` (not preserved) to ensure the tracking API picks up all events from Amazon.

### Step 3: Resync with Amazon
- Automatically calls `php artisan amazon:track-shipments`
- The tracking API fetches latest status from Amazon and rebuilds the tracking history

## Usage

### Manual Execution

```bash
# Run the resync process
php artisan amazon:resync-orders

# Dry run (see what would be reset without making changes)
php artisan amazon:resync-orders --dry-run
```

### Automated Execution

The command is scheduled to run every 5 minutes automatically.

**Cron entry (should already be set up):**
```
* * * * * cd /path/to/aggr && php artisan schedule:run >> /dev/null 2>&1
```

## Output & Logging

### Console Output
```
[RESYNC] Found 3 orders to resync (all non-terminal Amazon orders)
[RESYNC] Step 1: Resetting orders to Booked status...
[RESYNC]   Progress: 3/3 orders reset
[RESYNC] Step 1 Complete: Reset 3 orders (Errors: 0)
[RESYNC] Step 2: Running Amazon tracking API to resync orders...
[RESYNC] Step 2 Complete: Amazon tracking API executed successfully

=== RESYNC SUMMARY ===
Orders found to resync: 3
Orders successfully reset: 3
Reset errors: 0
Execution time: 12.45 seconds
```

### Log File
All execution details are logged to:
```
storage/app/Commands_logs/amazonResync.log
```

View recent logs:
```bash
tail -f storage/app/Commands_logs/amazonResync.log
```

## When This Command Runs

This command is useful when:

1. **Complete resync needed:** Resets ALL non-terminal Amazon orders and fetches fresh data from Amazon API

2. **After bug fixes deployed:** After deploying bug fixes to the tracking logic, this reprocesses all in-transit orders with the corrected logic

3. **Data cleanup:** Ensures all active orders have consistent tracking data

**⚠️ WARNING:** This command resets ALL non-terminal orders (not just mismatched ones), so use with caution in production!

## Safety Features

1. **Dry Run Mode:** Test what would be changed without making actual changes
2. **Transaction Protection:** Each order reset uses database transactions (rollback on error)
3. **Detailed Logging:** Every action is logged for audit trail
4. **Error Handling:** Continues processing other orders even if one fails
5. **Terminal Status Protection:** Never resets orders with final statuses ('Delivered', 'RTO Delivered')

## Examples

### Example 1: Dry Run
```bash
php artisan amazon:resync-orders --dry-run
```

**Output:**
```
[RESYNC] DRY RUN MODE - No changes will be made
[RESYNC] Found 5 orders with status mismatch
[RESYNC] DRY RUN - Would reset and resync 5 orders
[RESYNC] DRY RUN COMPLETED - No changes made
```

### Example 2: Actual Resync
```bash
php artisan amazon:resync-orders
```

**Output:**
```
[RESYNC] Found 5 orders to resync (all non-terminal Amazon orders)
[RESYNC] Step 1: Resetting orders to Booked status...
[RESYNC]   Progress: 5/5 orders reset
[RESYNC] Step 1 Complete: Reset 5 orders (Errors: 0)
[RESYNC] Step 2: Running Amazon tracking API to resync orders...
[RESYNC] Step 2 Complete: Amazon tracking API executed successfully

=== RESYNC SUMMARY ===
Orders found to resync: 5
Orders successfully reset: 5
Reset errors: 0
Execution time: 18.32 seconds
```

## Monitoring

### Check how many orders will be resynced
```bash
# Run dry-run to see how many orders will be reset
php artisan amazon:resync-orders --dry-run
```

### View scheduled tasks
```bash
php artisan schedule:list
```

### Check last execution time
```bash
tail -1 storage/app/Commands_logs/amazonResync.log
```

## Important Notes

1. **updated_at is NOT preserved:** The `updated_at` column is set to `created_at` to ensure full resync from Amazon
2. **Runs every 5 minutes:** The scheduler runs this automatically, so mismatches are fixed quickly
3. **Works with tracking API:** This command relies on `amazon:track-shipments` being functional
4. **Laravel 5.4 compatible:** Uses `timestamps = false` technique for Laravel 5.4

## Troubleshooting

### Command not found
```bash
# Clear cache and re-register commands
php artisan clear-compiled
php artisan cache:clear
php artisan config:clear
```

### No orders being resynced
- Check if there are actual mismatches: `php artisan amazon:resync-orders --dry-run`
- Check if tracking API is working: `php artisan amazon:track-shipments`
- Check logs: `tail -100 storage/app/Commands_logs/amazonResync.log`

### Database errors
- Check MySQL connection
- Check transaction support (InnoDB tables)
- Check user permissions for DELETE and UPDATE

## Related Commands

- `php artisan amazon:track-shipments` - Main tracking API (runs every 5 minutes)
- `php artisan orders:reset-status AWB1 AWB2` - Manually reset specific AWB numbers
- `php artisan orders:populate-intransit-on` - Fix historical intransit_on dates
- `php artisan orders:populate-rto-initiated-on` - Fix historical rto_initiated_on dates
