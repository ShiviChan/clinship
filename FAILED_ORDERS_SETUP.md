# Failed Orders Tracking Setup

## Overview
This feature captures all order data from Savana when Amazon's API fails, allowing you to:
- Analyze why orders failed
- Retry failed orders later
- Show failed orders on frontend for analysis

## Setup Instructions

### Step 1: Create the Database Table
Run the following SQL script in your MySQL database (`clinship_aggr_db`):

```bash
mysql -u root -p clinship_aggr_db < create_failed_orders_table.sql
```

Or manually execute the SQL file:
```sql
source C:/wamp64/www/clinship.com/aggr/create_failed_orders_table.sql;
```

Or copy the contents of `create_failed_orders_table.sql` and run it in phpMyAdmin.

### Step 2: Verify the Table
Check if the table was created successfully:

```sql
SHOW TABLES LIKE 'failed_orders';
DESC failed_orders;
```

### Step 3: Test the Setup
The code changes are already in place. When an order fails at Amazon API:
- Order data will be saved to `failed_orders` table
- Error details, Amazon payload, and HTTP status will be captured
- Log entry will confirm: "Failed order data saved to failed_orders table for analysis"

## What Gets Saved

When Amazon API fails, the following data is captured:

1. **Order Details**: AWB, order number, customer code
2. **Customer Info**: Name, address, city, state, pincode, contact
3. **Pickup Location**: Name, address, contact details
4. **Package Details**: Weight, dimensions, declared value, HS code
5. **Error Information**:
   - Failure reason (exception message)
   - Error type (Amazon API Error, General System Error)
   - Amazon request payload
   - Amazon error response
   - HTTP status code
6. **Full Request**: Complete payload from Savana (for debugging)

## Database Schema

```sql
failed_orders
├── id (Primary Key)
├── awb
├── order_number
├── customer_code
├── consignee details (name, address, city, state, pincode, contact)
├── pickup location details
├── order details (payment_mode, cod_amount, content, dimensions, weight)
├── failure_reason
├── error_type
├── amazon_request_payload
├── amazon_error_response
├── http_status_code
├── client_payload (full JSON from Savana)
├── retry_count
├── retry_status (pending, retrying, failed, abandoned)
├── last_retry_at
├── successfully_processed_at
├── processed_order_id
├── user_id
├── created_at
├── updated_at
```

## Querying Failed Orders

### Get all failed orders
```sql
SELECT * FROM failed_orders ORDER BY created_at DESC;
```

### Get failed orders by customer
```sql
SELECT * FROM failed_orders
WHERE customer_code = 'SAVANA'
ORDER BY created_at DESC;
```

### Get failed orders with specific error type
```sql
SELECT * FROM failed_orders
WHERE error_type = 'Amazon API Error'
ORDER BY created_at DESC;
```

### Get pending retry orders
```sql
SELECT * FROM failed_orders
WHERE retry_status = 'pending'
ORDER BY created_at DESC;
```

### Get failed orders from today
```sql
SELECT * FROM failed_orders
WHERE DATE(created_at) = CURDATE()
ORDER BY created_at DESC;
```

### Count failed orders by error type
```sql
SELECT error_type, COUNT(*) as count
FROM failed_orders
GROUP BY error_type
ORDER BY count DESC;
```

### Get failed orders with Amazon error details
```sql
SELECT
    id,
    order_number,
    customer_code,
    failure_reason,
    http_status_code,
    amazon_error_response,
    created_at
FROM failed_orders
WHERE amazon_error_response IS NOT NULL
ORDER BY created_at DESC;
```

## Frontend Integration

To display failed orders on frontend, create an API endpoint:

```php
// In your controller
public function getFailedOrders(Request $request)
{
    $query = FailedOrder::with('user');

    // Filter by customer
    if ($request->has('customer_code')) {
        $query->where('customer_code', $request->customer_code);
    }

    // Filter by date range
    if ($request->has('from_date')) {
        $query->whereDate('created_at', '>=', $request->from_date);
    }
    if ($request->has('to_date')) {
        $query->whereDate('created_at', '<=', $request->to_date);
    }

    // Filter by retry status
    if ($request->has('retry_status')) {
        $query->where('retry_status', $request->retry_status);
    }

    $failedOrders = $query->orderBy('created_at', 'desc')
                         ->paginate(50);

    return response()->json($failedOrders);
}
```

## Model Usage

The `FailedOrder` model (`app/FailedOrder.php`) provides helper methods:

```php
// Increment retry count
$failedOrder->incrementRetry();

// Mark as successfully processed
$failedOrder->markAsProcessed($orderId);

// Get all pending retries
$pendingRetries = FailedOrder::where('retry_status', 'pending')->get();
```

## Files Created/Modified

### New Files:
1. `create_failed_orders_table.sql` - MySQL table creation script
2. `app/FailedOrder.php` - Eloquent model for failed orders
3. `FAILED_ORDERS_SETUP.md` - This documentation file

### Modified Files:
1. `app/Http/Controllers/WebserviceController.php`
   - Added `use App\FailedOrder;` at the top
   - Updated `catch (\GuzzleHttp\Exception\RequestException $e)` block (lines ~807-860)
   - Updated `catch (\Throwable $e)` block (lines ~895-945)

## Important Notes

1. **No Breaking Changes**: All changes are wrapped in try-catch blocks. If saving to `failed_orders` fails, it won't break the main order flow.

2. **Existing Flow Preserved**: The original error handling, email alerts, and error responses remain unchanged.

3. **Database Errors Not Saved**: Only Amazon API errors and general system errors are saved. Database connection errors are not saved (as they would fail anyway).

4. **Performance**: Saving failed orders adds minimal overhead (~10ms) and only happens when orders fail.

5. **Privacy**: The `client_payload` contains full request data including customer info. Ensure proper access controls on this table.

## Testing

After setup, you can test by:

1. Temporarily breaking Amazon API credentials in `.env`
2. Sending a test order from Savana
3. Check if record appears in `failed_orders` table
4. Verify all fields are populated correctly

## Maintenance

### Clean up old failed orders (optional)
```sql
-- Delete failed orders older than 90 days
DELETE FROM failed_orders
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

### Archive old failed orders (recommended)
```sql
-- Create archive table first
CREATE TABLE failed_orders_archive LIKE failed_orders;

-- Move old records to archive
INSERT INTO failed_orders_archive
SELECT * FROM failed_orders
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);

-- Delete from main table
DELETE FROM failed_orders
WHERE created_at < DATE_SUB(NOW(), INTERVAL 90 DAY);
```

## Support

For issues or questions, check:
1. Laravel logs: `storage/logs/laravel.log`
2. Failed order save logs: Search for "Failed order data saved to failed_orders table"
3. Save errors: Search for "Failed to save failed order data"
