# Deep Comparison: Webhook vs Polling Logic

## Critical Inconsistencies Found ⚠️

---

## Issue 1: Status Flow Validation ❌ MISSING IN POLLING

### Webhook (ProcessAmazonWebhook.php lines 147-176)
```php
// Status flow validation rules (Laravel 5.4 compatible)
$currentStatus = $order->current_status;
$shouldSkip = false;
$skipReason = '';

// Rule 1: From 'Booked' can only go to 'Booked' or 'Picked Up'
if ($currentStatus === 'Booked' && $internalStatus !== 'Booked' && $internalStatus !== 'Picked Up') {
    $shouldSkip = true;
    $skipReason = "From 'Booked' can only transition to 'Booked' or 'Picked Up'";
}
// Rule 2: From 'Out For Delivery' cannot go to 'In Transit'
elseif ($currentStatus === 'Out For Delivery' && $internalStatus === 'In Transit') {
    $shouldSkip = true;
    $skipReason = "Cannot transition from 'Out For Delivery' to 'In Transit'";
}
// Rule 3: From 'Delivered' cannot go to 'In Transit'
elseif ($currentStatus === 'Delivered' && $internalStatus === 'In Transit') {
    $shouldSkip = true;
    $skipReason = "Cannot transition from 'Delivered' to 'In Transit'";
}
// Rule 4: From 'Undelivered' cannot go to 'In Transit' when attempts exist
elseif ($currentStatus === 'Undelivered' && $internalStatus === 'In Transit' && !empty($order->no_of_attempts) && $order->no_of_attempts > 0) {
    $shouldSkip = true;
    $skipReason = "Cannot transition from 'Undelivered' to 'In Transit' when delivery attempts exist (attempts: {$order->no_of_attempts})";
}

if ($shouldSkip) {
    Log::info("[WEBHOOK] Invalid status transition for AWB {$trackingId}: '{$currentStatus}' -> '{$internalStatus}'. {$skipReason}");
    return;
}
```

### Polling (FetchAmazonShipmentStatus.php)
```php
❌ NO STATUS FLOW VALIDATION
```

**Impact:**
- Polling can create invalid status transitions
- Webhook rejects "Out For Delivery → In Transit"
- Polling allows "Out For Delivery → In Transit"
- **Data inconsistency** depending on which method processes the update first

---

## Issue 2: Attempt Counter Logic ⚠️ DIFFERENT BEHAVIOR

### Webhook (ProcessAmazonWebhook.php lines 181-211)
```php
// Check if this is truly a NEW attempt (status changed to Undelivered/Delivered)
$isNewAttempt = ($order->current_status !== $internalStatus);

if($internalStatus === 'Undelivered') {
    // Only increment attempts if status actually changed to Undelivered
    if ($isNewAttempt) {
        $deliveryAttemptedCount = ($order->no_of_attempts ?? 0) + 1;
    } else {
        $deliveryAttemptedCount = $order->no_of_attempts ?? 0;
        Log::info("[WEBHOOK] Status unchanged (Undelivered), not incrementing attempt count");
    }
}
```

### Polling (FetchAmazonShipmentStatus.php lines 341-349)
```php
// Initialize attempt count and delivery tracking
if ($internalStatus === 'Undelivered') {
    $numberOfAttempts = ($order->no_of_attempts ?? 0) + 1; // ❌ ALWAYS increments
} elseif ($internalStatus === 'Delivered') {
    $numberOfAttempts = ($order->no_of_attempts ?? 0) + 1; // ❌ ALWAYS increments
} else {
    $numberOfAttempts = $order->no_of_attempts ?? 0;
}
```

**Impact:**
- Webhook: Increments ONLY if status changed
- Polling: Increments EVERY TIME it processes the same status
- If polling runs multiple times on same "Undelivered" event → inflated attempt count

---

## Issue 3: Transaction Locking ❌ MISSING IN POLLING

### Webhook (ProcessAmazonWebhook.php lines 117-318)
```php
// Use database transaction with row locking to prevent race conditions
DB::transaction(function () use (...) {
    // Lock the order row - other jobs processing same order must wait
    $order = Order::where('id', $order->id)->lockForUpdate()->first();

    // ... all processing inside transaction ...
});
```

### Polling (FetchAmazonShipmentStatus.php)
```php
❌ NO TRANSACTION
❌ NO ROW LOCKING
```

**Impact:**
- If polling and webhook process same order simultaneously → race condition
- Duplicate OrderUpdate records possible
- Data corruption possible

---

## Issue 4: Dialer Push Logic ⚠️ DIFFERENT TRIGGERS

### Webhook (ProcessAmazonWebhook.php lines 213-214, 305-311)
```php
// Only pushes for "Undelivered" status
if($internalStatus === 'Undelivered') {
    $needsDialerPush = true;
}

// After transaction
if ($needsDialerPush ?? false) {
    $dialerSuccess = $this->pushToDialer($order->refresh(), $internalStatus, ...);
    if (!$dialerSuccess) {
        Log::critical("[WEBHOOK] CRITICAL: Failed to push AWB {$trackingId} to dialer. Manual intervention required.");
    }
}
```

### Polling (FetchAmazonShipmentStatus.php lines 312-315)
```php
// Push to dialer for NDR verification (only for Undelivered status like webhook)
if ($internalStatus === 'Undelivered') {
    $this->info(" -> Undelivered status detected - pushing to dialer for AWB {$order->delivery_partner_awb}...");
    $this->pushToDialer($order, $internalStatus, $mappedStatus ? $mappedStatus->description : null);
    // ❌ Doesn't check return value
    // ❌ No critical error logging if push fails
}
```

**Impact:**
- Polling silently ignores dialer push failures
- Webhook logs CRITICAL error if dialer push fails
- Different failure visibility

---

## Issue 5: Location String Building ⚠️ DIFFERENT VALIDATION

### Webhook (ProcessAmazonWebhook.php lines 261-277)
```php
// Safely extract and validate location data
$city = isset($locationData['city']) && is_string($locationData['city'])
    ? trim($locationData['city'])
    : null;

$state = isset($locationData['stateOrRegion']) && is_string($locationData['stateOrRegion'])
    ? trim($locationData['stateOrRegion'])
    : null;

// Build location string with validation
$locationParts = array_filter([$city, $state], function($value) {
    return !empty($value) && strlen($value) <= 100;
});

$locationString = !empty($locationParts)
    ? implode(', ', $locationParts)
    : 'Amazon Shipping';
```

### Polling (FetchAmazonShipmentStatus.php lines 201-206)
```php
$locationData = $event['location'] ?? [];
$locationString = implode(', ', array_filter([
    $locationData['city'] ?? null,
    $locationData['stateOrRegion'] ?? null,
    $locationData['countryCode'] ?? null // ✓ Has countryCode, webhook doesn't
]));
$locationString = !empty($locationString) ? $locationString : 'N/A';
// ❌ No type validation
// ❌ No length limits
```

**Impact:**
- Webhook validates data types (string check)
- Polling doesn't validate - could store "Array" if bad data
- Webhook enforces 100-char limit
- Polling has no limit

---

## Issue 6: Update Condition ⚠️ DIFFERENT LOGIC

### Webhook (ProcessAmazonWebhook.php)
```php
// Processes EVERY event regardless of current status
// Just checks for duplicates and terminal status
```

### Polling (FetchAmazonShipmentStatus.php lines 381-409)
```php
// Only updates if status CHANGED
if ($internalStatus && $order->mapped_status !== $internalStatus) {
    $order->update($updateData);
    $this->info(" -> Main order status updated to: {$internalStatus}");
    return true;
}
return false;
```

**Impact:**
- Webhook: Updates order even if status same (updates timestamps)
- Polling: Only updates if status changed
- Different behavior for timestamp tracking

---

## Issue 7: Order Refresh After RTO Update ⚠️ DIFFERENT BEHAVIOR

### Webhook (ProcessAmazonWebhook.php lines 141-145)
```php
if ($shipmentType === 'RETURNS' && $order->rto_initiated !== 1) {
    $updateResult = $order->update(['rto_initiated' => 1]);
    Log::info("[WEBHOOK] RTO initiated for AWB {$trackingId}...");
    $order->refresh(); // ✓ Refreshes model
}
```

### Polling (FetchAmazonShipmentStatus.php lines 132-137)
```php
if ($currentShipmentType === 'RETURNS' && $currentRtoState !== 1) {
    $currentRtoState = 1;
    $updateResult = $order->update(['rto_initiated' => 1]);
    Log::info("RTO initiated for AWB {$order->delivery_partner_awb}...");
    $order->refresh(); // ✓ Refreshes model
}
```

**Status:** ✅ Both refresh - CONSISTENT

---

## Issue 8: Terminal Status List ⚠️ INCONSISTENT

### Webhook (ProcessAmazonWebhook.php line 102)
```php
$terminalStatuses = ['Delivered', 'RTO Delivered'];
```

### Polling (FetchAmazonShipmentStatus.php line 71)
```php
$finalStatuses = ['Delivered', 'RTO Delivered', 'Order Cancelled'];
// ↑ Includes 'Order Cancelled'
```

**Impact:**
- Polling won't track orders with 'Order Cancelled' status
- Webhook will still process webhooks for 'Order Cancelled' orders
- Inconsistent behavior

---

## Issue 9: Duplicate Check Scope ⚠️ DIFFERENT

### Webhook (ProcessAmazonWebhook.php lines 130-133)
```php
// Checks for exact duplicate: same status + same timestamp
$duplicateExists = OrderUpdate::where('order_id', $order->id)
    ->where('current_status', $internalStatus)
    ->where('created_at', $eventTime->format('Y-m-d H:i:s'))
    ->exists();
```

### Polling (FetchAmazonShipmentStatus.php lines 226-229)
```php
// Same logic - checks same status + same timestamp
$duplicateExists = OrderUpdate::where('order_id', $order->id)
    ->where('current_status', $internalStatus)
    ->where('created_at', $eventTime->format('Y-m-d H:i:s'))
    ->exists();
```

**Status:** ✅ CONSISTENT

---

## Issue 10: Event Processing Order ⚠️ DIFFERENT APPROACH

### Webhook
- Processes SINGLE event from webhook payload
- One event = one job execution

### Polling
- Processes ALL events in eventHistory chronologically
- Loops through all events (lines 119-156)
- Updates for each event, then updates main order with latest

**Impact:**
- If Amazon sends multiple events in one webhook, webhook processes only one
- Polling processes all historical events
- Polling could create multiple OrderUpdate records in one run
- Webhook creates one OrderUpdate per webhook

---

## Summary of Critical Issues

| Issue | Webhook | Polling | Impact | Severity |
|-------|---------|---------|--------|----------|
| **1. Status Flow Validation** | ✅ Has 4 rules | ❌ Missing | Invalid transitions allowed | **CRITICAL** |
| **2. Attempt Counter** | ✓ Only on change | ✗ Always increments | Inflated counts | **HIGH** |
| **3. Transaction Locking** | ✅ Uses DB::transaction | ❌ No transaction | Race conditions | **CRITICAL** |
| **4. Dialer Failure Handling** | ✓ Logs CRITICAL | ✗ Silent failure | Lost visibility | **MEDIUM** |
| **5. Location Validation** | ✓ Type + length checks | ✗ No validation | Bad data possible | **LOW** |
| **6. Update Condition** | Always updates | Only on change | Timestamp behavior | **LOW** |
| **7. Terminal Status List** | 2 statuses | 3 statuses | Inconsistent filtering | **MEDIUM** |
| **8. Event Processing** | Single event | All events | Different scope | **MEDIUM** |

---

## Recommended Fixes

### Priority 1: Add Status Flow Validation to Polling ⚠️ CRITICAL

### Priority 2: Add Transaction Locking to Polling ⚠️ CRITICAL

### Priority 3: Fix Attempt Counter in Polling ⚠️ HIGH

### Priority 4: Standardize Terminal Status List ⚠️ MEDIUM

### Priority 5: Add Location Validation to Polling ⚠️ LOW

Would you like me to apply these fixes?
