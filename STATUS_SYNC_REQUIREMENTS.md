# Amazon Status Sync Process - Complete Requirements

## 🎯 **PRIMARY GOAL**
Sync order status from Amazon Tracking API to local database while maintaining data integrity and preventing invalid state transitions.

---

## 📊 **WHAT DATA WE ARE SYNCING**

### Input Data (From Amazon API):
```json
{
  "payload": {
    "eventHistory": [
      {
        "eventCode": "PICKED_UP",
        "eventTime": "2025-01-10T09:00:00Z",
        "shipmentType": "FORWARD",
        "location": {
          "city": "Mumbai",
          "stateOrRegion": "Maharashtra",
          "countryCode": "IN"
        }
      }
    ]
  }
}
```

### Output Data (To Local Database):

#### 1. **orders table** (Main record - Updated):
- `current_status` - Current order status
- `mapped_status` - **AUTHORITATIVE** status field
- `no_of_attempts` - NDR attempt counter
- `first_attempt_date` - Date of 1st delivery attempt
- `first_attempt_remarks` - Remarks for 1st attempt
- `second_attempt_date` - Date of 2nd delivery attempt
- `second_attempt_remarks` - Remarks for 2nd attempt
- `third_attempt_date` - Date of 3rd delivery attempt
- `third_attempt_remarks` - Remarks for 3rd attempt
- `rto_initiated` - Flag: 0=FORWARD, 1=RETURNS
- `rto_initiated_on` - Date when RTO started
- `intransit_on` - **Date when Picked Up** (SET ONCE, NEVER CHANGE)
- `delivered_on` - **Date when Delivered** (MUST be set for Delivered/RTO Delivered)
- `last_updated_on` - Date of last status update
- `last_updated_by` - Source of update (Amazon Shipping)
- `updated_at` - **Timestamp of Amazon event** (NOT current time)

#### 2. **order_updates table** (History - Created):
- `order_id` - Foreign key to orders table
- `current_status` - Status at this point in time
- `last_updated_by` - Source (Amazon Shipping)
- `remarks` - Status remarks
- `location` - Event location
- `created_at` - **Timestamp of Amazon event**

---

## 🔄 **COMPLETE SYNC PROCESS - STEP BY STEP**

### **STEP 1: Fetch Orders to Track**
```sql
SELECT * FROM orders
WHERE delivery_partner = 'Amazon Shipping'
AND delivery_partner_awb IS NOT NULL
ORDER BY id ASC
```

**Requirement:** Get all Amazon orders with valid AWB numbers

---

### **STEP 2: Terminal Status Check (CRITICAL)**
```php
if (in_array($order->mapped_status, ['Delivered', 'RTO Delivered'])) {
    // SKIP - No further processing
    Log: "⊘ Skipping AWB {AWB}: Terminal status reached"
    continue;
}
```

**Requirement:**
- ✅ Once order reaches terminal status, **NEVER** update it again
- ✅ Use `mapped_status` NOT `current_status`
- ✅ Terminal statuses: `['Delivered', 'RTO Delivered']`

---

### **STEP 3: Fetch Event History from Amazon API**
```php
GET https://sellingpartnerapi-eu.amazon.com/shipping/v2/tracking
Query: carrierId=ATS, trackingId={AWB}
```

**Requirement:** Get complete event history sorted by `eventTime` (chronological)

---

### **STEP 4: Check for New Events**
```php
$latestEvent = end($eventHistory);
$latestEventTime = parse($latestEvent['eventTime']);

if ($order->mapped_status === $latestStatus
    && $order->updated_at === $latestEventTime) {
    // SKIP - No new events
    Log: "⊘ No new scans for AWB {AWB}"
    continue;
}
```

**Requirement:**
- ✅ Compare latest event with database
- ✅ If status AND timestamp match = no new events
- ✅ Skip processing to save resources

---

### **STEP 5: Pre-Scan Event History**
```php
foreach ($eventHistory as $event) {
    $mappedStatus = statusMapper->getInternalStatus('Amazon', $event['eventCode']);
    if ($mappedStatus->internal_status === 'Picked Up') {
        $hasPickedUpInHistory = true;
        $pickedUpEventTime = $event['eventTime'];
        $pickedUpEventDate = parse_date($event['eventTime']);
        break;
    }
}
```

**Requirement:**
- ✅ Find "Picked Up" event BEFORE processing
- ✅ Capture pickup date immediately
- ✅ Use for Rule 1 exception validation
- ✅ Ensures `intransit_on` is set correctly

---

### **STEP 6: Process Each Event Chronologically**

#### 6A. **Track RTO State Changes**
```php
$previousShipmentType = 'FORWARD';
foreach ($eventHistory as $event) {
    $currentShipmentType = $event['shipmentType'] ?? 'FORWARD';

    if ($currentShipmentType !== $previousShipmentType) {
        if ($currentShipmentType === 'RETURNS' && !in_array($order->mapped_status, ['Delivered', 'RTO Delivered'])) {
            // Set RTO flag
            $order->update([
                'rto_initiated' => 1,
                'rto_initiated_on' => parse_date($event['eventTime'])
            ]);
        }
    }

    $previousShipmentType = $currentShipmentType;
}
```

**Requirements:**
- ✅ Detect when shipmentType changes from FORWARD → RETURNS
- ✅ Set `rto_initiated = 1` flag
- ✅ Set `rto_initiated_on` date
- ✅ **NEVER** set RTO after terminal status
- ✅ Apply "RTO " prefix to all subsequent statuses

#### 6B. **Process Individual Event (processShipmentEvent)**

##### **6B-1: Duplicate Check**
```php
$duplicateExists = OrderUpdate::where('order_id', $order->id)
    ->where('current_status', $internalStatus)
    ->where('created_at', $eventTime)
    ->exists();

if ($duplicateExists) {
    Log: "⊘ Duplicate event detected"
    return false; // Skip
}
```

**Requirement:**
- ✅ Prevent duplicate order_updates
- ✅ Check: same status + same timestamp = duplicate

##### **6B-2: Terminal Status Check (Inside Lock)**
```php
$order = Order::where('id', $order->id)->lockForUpdate()->first();

if (in_array($order->mapped_status, ['Delivered', 'RTO Delivered'])) {
    Log: "⊘ Skipping OrderUpdate creation: Terminal status"
    return false;
}
```

**Requirement:**
- ✅ Lock row to prevent race conditions
- ✅ Re-check terminal status inside lock
- ✅ Use `mapped_status`

##### **6B-3: Status Flow Validation (4 Rules)**

**Rule 1: From 'Booked' → Only 'Booked' or 'Picked Up'**
```php
if ($currentStatus === 'Booked' && $internalStatus !== 'Booked' && $internalStatus !== 'Picked Up') {
    // EXCEPTION: Allow 'In Transit' if 'Picked Up' exists in history with earlier timestamp
    if ($internalStatus === 'In Transit' && $hasPickedUpInHistory && $pickedUpEventTime < $eventTime) {
        // ALLOW - Correct chronological order
    } else {
        SKIP - Invalid transition
    }
}
```

**Requirements:**
- ✅ Block: Booked → In Transit (without Picked Up)
- ✅ Allow: Booked → Picked Up → In Transit (chronologically)
- ✅ Pre-scan enables correct handling

**Rule 2: From 'Out For Delivery' → NOT 'In Transit'**
```php
if ($currentStatus === 'Out For Delivery' && $internalStatus === 'In Transit') {
    SKIP - Package cannot go back to transit after out for delivery
}
```

**Rule 3: From 'Delivered' → NOT 'In Transit'**
```php
if ($currentStatus === 'Delivered' && $internalStatus === 'In Transit') {
    SKIP - Package cannot go back to transit after delivery
}
```

**Rule 4: From 'Undelivered' → NOT 'In Transit'**
```php
if ($currentStatus === 'Undelivered' && $internalStatus === 'In Transit') {
    SKIP - Package cannot return to transit after delivery attempt
}
```

##### **6B-4: NDR Attempt Tracking**
```php
// Increment attempt counter for Undelivered/Delivered events
if ($internalStatus === 'Undelivered' ||
    ($internalStatus === 'Delivered' && $order->no_of_attempts > 0)) {

    $ndrAttemptData['attempt_count']++;

    if ($ndrAttemptData['attempt_count'] === 1) {
        $order->update([
            'no_of_attempts' => 1,
            'first_attempt_date' => parse_date($eventTime),
            'first_attempt_remarks' => $remarks
        ]);
    }
    elseif ($ndrAttemptData['attempt_count'] === 2) {
        $order->update([
            'no_of_attempts' => 2,
            'second_attempt_date' => parse_date($eventTime),
            'second_attempt_remarks' => $remarks
        ]);
    }
    elseif ($ndrAttemptData['attempt_count'] === 3) {
        $order->update([
            'no_of_attempts' => 3,
            'third_attempt_date' => parse_date($eventTime),
            'third_attempt_remarks' => $remarks
        ]);
    }
}
```

**Requirements:**
- ✅ Count ALL Undelivered events
- ✅ Count Delivered ONLY if previous attempts exist (no_of_attempts > 0)
- ✅ Update attempt dates/remarks immediately
- ✅ Support up to 3 attempts (but count all)
- ✅ **Don't count**:
  - RTO Delivered (package returned to seller)
  - First Delivered (no previous attempts)

##### **6B-5: Create OrderUpdate Record**
```php
OrderUpdate::create([
    'order_id' => $order->id,
    'current_status' => $statusWithRtoPrefix,
    'last_updated_by' => 'Amazon Shipping',
    'remarks' => $remarks,
    'location' => $location,
    'created_at' => $eventTime // Amazon event time, NOT now()
]);
```

**Requirements:**
- ✅ Create history record
- ✅ Use Amazon event timestamp for `created_at`
- ✅ Apply RTO prefix if `rto_initiated = 1`
- ✅ Store location and remarks

---

### **STEP 7: Update Main Order Record (updateMainOrderStatus)**

#### 7A. **Terminal Status Check (Again)**
```php
if (in_array($order->mapped_status, ['Delivered', 'RTO Delivered'])) {
    Log: "⊘ Order has terminal status. No further updates allowed."
    return false;
}
```

**Requirement:** Final safety check before updating main record

#### 7B. **Set delivered_on Date**
```php
if ($internalStatus === 'Delivered' || $internalStatus === 'RTO Delivered') {
    $deliveredOn = parse_date($latestEvent['eventTime']);
    Log: "✓ Setting delivered_on to {$deliveredOn}"
}
```

**Requirements:**
- ✅ **ALWAYS** set `delivered_on` for Delivered/RTO Delivered
- ✅ Use Amazon event date (NOT current date)
- ✅ This field is CRITICAL for reporting

#### 7C. **Set intransit_on Date**
```php
if (empty($order->intransit_on)) {
    if (!empty($pickedUpEventDate)) {
        $order->intransit_on = $pickedUpEventDate;
        Log: "Setting intransit_on from captured Picked Up event"
    }
} else {
    // Already set - NEVER change it
    Log: "intransit_on already set, preserving existing value"
}
```

**Requirements:**
- ✅ Set `intransit_on` from Picked Up event date
- ✅ **SET ONCE, NEVER CHANGE**
- ✅ This represents when package first moved

#### 7D. **Apply RTO Prefix**
```php
if ($order->rto_initiated == 1 && $internalStatus !== 'RTO Initiated') {
    $internalStatus = 'RTO ' . $internalStatus;
    $internalRemarks = 'RTO ' . $internalRemarks;
}
```

**Requirements:**
- ✅ If RTO flag set, prefix all statuses with "RTO "
- ✅ Except 'RTO Initiated' itself

#### 7E. **Status Flow Validation (Again)**
```php
// Same 4 rules as in processShipmentEvent
// Prevent invalid transitions in main order update
```

**Requirement:** Double validation for safety

#### 7F. **Update Main Order**
```php
$order->update([
    'current_status' => $internalStatus,
    'mapped_status' => $internalStatus,
    'remarks' => $internalRemarks,
    'last_updated_by' => 'Amazon Shipping',
    'updated_source' => 'TrackingAPI',
    'last_updated_on' => parse_date($latestEvent['eventTime']),
    'updated_at' => $latestEvent['eventTime'], // Amazon time, NOT now()
    'actual_updated_time' => now(), // Our processing time
    'intransit_on' => $pickedUpDate, // If newly captured
    'delivered_on' => $deliveredOn // If Delivered
]);
```

**Requirements:**
- ✅ Update both `current_status` and `mapped_status`
- ✅ Use Amazon event timestamp for `updated_at`
- ✅ Record our processing time in `actual_updated_time`
- ✅ Update auxiliary fields (intransit_on, delivered_on)

---

## 🎯 **KEY REQUIREMENTS SUMMARY**

### 1. **Terminal Status Protection** (MOST CRITICAL)
- ✅ Check at 4 locations: Main loop, RTO logic, processShipmentEvent, updateMainOrderStatus
- ✅ ALWAYS use `mapped_status` NOT `current_status`
- ✅ Terminal statuses: `['Delivered', 'RTO Delivered']`
- ✅ Once terminal, **NEVER** update again

### 2. **Timestamp Accuracy**
- ✅ Use Amazon event time for `created_at` and `updated_at`
- ✅ This maintains correct chronological history
- ✅ `actual_updated_time` stores our processing time

### 3. **NDR Attempt Tracking**
- ✅ Count Undelivered events
- ✅ Count Delivered ONLY if attempts exist
- ✅ Don't count RTO Delivered
- ✅ Update attempt dates/remarks immediately

### 4. **Pickup Date (intransit_on)**
- ✅ Capture in pre-scan
- ✅ Set from Picked Up event date
- ✅ **SET ONCE, NEVER CHANGE**

### 5. **Delivery Date (delivered_on)**
- ✅ **MUST** be set for Delivered/RTO Delivered
- ✅ Use Amazon event date
- ✅ Critical for reporting

### 6. **RTO Handling**
- ✅ Detect shipmentType change: FORWARD → RETURNS
- ✅ Set rto_initiated flag and date
- ✅ Apply "RTO " prefix to all subsequent statuses
- ✅ Don't set RTO after terminal status

### 7. **Status Flow Validation** (4 Rules)
- ✅ Rule 1: Booked → Booked/Picked Up only (with In Transit exception)
- ✅ Rule 2: Out For Delivery ↛ In Transit
- ✅ Rule 3: Delivered ↛ In Transit
- ✅ Rule 4: Undelivered ↛ In Transit

### 8. **Duplicate Prevention**
- ✅ Check same status + same timestamp
- ✅ Use database lock for safety
- ✅ Skip duplicate events

### 9. **Race Condition Protection**
- ✅ Use `lockForUpdate()` when checking/creating OrderUpdate
- ✅ Re-check terminal status inside lock
- ✅ Re-check duplicates inside lock

### 10. **Logging & Debugging**
- ✅ Log every decision
- ✅ Use symbols: ⊘ (skip), ✓ (success), ► (progress)
- ✅ Include AWB, status, timestamps
- ✅ Log why events are skipped

---

## ❌ **WHAT WE MUST NEVER DO**

1. ❌ Update orders with terminal status
2. ❌ Use `current_status` for terminal checks (use `mapped_status`)
3. ❌ Change `intransit_on` after it's set
4. ❌ Leave `delivered_on` null for Delivered orders
5. ❌ Use current time for `created_at`/`updated_at` (use Amazon time)
6. ❌ Set RTO flag after terminal status
7. ❌ Allow invalid status transitions
8. ❌ Create duplicate order_updates
9. ❌ Count RTO Delivered as NDR attempt
10. ❌ Process events without pre-scan (needed for Rule 1 exception)

---

## 🔍 **DATA INTEGRITY CHECKS**

After sync, these MUST be true:

1. ✅ `mapped_status` = 'Delivered' → `delivered_on` IS NOT NULL
2. ✅ `mapped_status` = 'RTO Delivered' → `delivered_on` IS NOT NULL
3. ✅ `mapped_status` = 'RTO Delivered' → `rto_initiated` = 1
4. ✅ `intransit_on` set once, never changes
5. ✅ `no_of_attempts` matches actual Undelivered count
6. ✅ `order_updates` in chronological order by `created_at`
7. ✅ No `order_updates` after terminal status timestamp
8. ✅ `updated_at` matches latest event time from Amazon
9. ✅ All statuses after RTO have "RTO " prefix
10. ✅ Status flow follows all 4 validation rules

---

## 🧪 **VALIDATION QUERIES**

### Query 1: Check Missing delivered_on
```sql
SELECT
    id,
    delivery_partner_awb,
    mapped_status,
    delivered_on,
    updated_at
FROM orders
WHERE delivery_partner = 'Amazon Shipping'
AND mapped_status IN ('Delivered', 'RTO Delivered')
AND delivered_on IS NULL;
```
**Expected:** Zero rows (all Delivered orders should have delivered_on)

---

### Query 2: Check Missing intransit_on
```sql
SELECT
    id,
    delivery_partner_awb,
    mapped_status,
    intransit_on,
    updated_at
FROM orders
WHERE delivery_partner = 'Amazon Shipping'
AND mapped_status NOT IN ('Booked', 'Soft Data Upload')
AND intransit_on IS NULL;
```
**Expected:** Zero rows (all orders beyond Booked should have intransit_on)

---

### Query 3: Check NDR Attempts Count
```sql
SELECT
    o.id,
    o.delivery_partner_awb,
    o.mapped_status,
    o.no_of_attempts as order_attempts,
    (SELECT COUNT(*)
     FROM order_updates ou
     WHERE ou.order_id = o.id
     AND ou.current_status = 'Undelivered') as undelivered_count,
    CASE
        WHEN o.no_of_attempts != (SELECT COUNT(*)
                                   FROM order_updates ou
                                   WHERE ou.order_id = o.id
                                   AND ou.current_status = 'Undelivered')
        THEN 'MISMATCH'
        ELSE 'OK'
    END as status
FROM orders o
WHERE o.delivery_partner = 'Amazon Shipping'
AND o.no_of_attempts > 0
HAVING status = 'MISMATCH';
```
**Expected:** Zero rows (no_of_attempts should match Undelivered count)

---

### Query 4: Check RTO Flag Consistency
```sql
SELECT
    id,
    delivery_partner_awb,
    mapped_status,
    rto_initiated,
    rto_initiated_on
FROM orders
WHERE delivery_partner = 'Amazon Shipping'
AND (
    (mapped_status LIKE 'RTO%' AND rto_initiated = 0)
    OR
    (rto_initiated = 1 AND rto_initiated_on IS NULL)
);
```
**Expected:** Zero rows (RTO status should have rto_initiated=1 and date)

---

### Query 5: Check Updates After Terminal Status
```sql
SELECT
    o.id,
    o.delivery_partner_awb,
    o.mapped_status,
    o.updated_at as order_updated,
    COUNT(ou.id) as updates_after_terminal
FROM orders o
JOIN order_updates ou ON ou.order_id = o.id
WHERE o.delivery_partner = 'Amazon Shipping'
AND o.mapped_status IN ('Delivered', 'RTO Delivered')
AND ou.created_at > o.updated_at
GROUP BY o.id, o.delivery_partner_awb, o.mapped_status, o.updated_at
HAVING updates_after_terminal > 0;
```
**Expected:** Zero rows (no order_updates after terminal status)

---

### Query 6: Check Order History Chronology
```sql
SELECT
    order_id,
    COUNT(*) as duplicate_count
FROM (
    SELECT
        order_id,
        current_status,
        created_at
    FROM order_updates
    GROUP BY order_id, current_status, created_at
    HAVING COUNT(*) > 1
) duplicates
GROUP BY order_id;
```
**Expected:** Zero rows (no duplicate events)

---

### Query 7: Comprehensive Health Check (Simple)
```sql
SELECT
    COUNT(*) as total_orders,
    SUM(CASE WHEN mapped_status IN ('Delivered', 'RTO Delivered') AND delivered_on IS NULL THEN 1 ELSE 0 END) as missing_delivered_on,
    SUM(CASE WHEN mapped_status NOT IN ('Booked', 'Soft Data Upload') AND intransit_on IS NULL THEN 1 ELSE 0 END) as missing_intransit_on,
    SUM(CASE WHEN mapped_status LIKE 'RTO%' AND rto_initiated = 0 THEN 1 ELSE 0 END) as missing_rto_flag
FROM orders
WHERE delivery_partner = 'Amazon Shipping';
```
**Expected:** All count columns should be 0 except total_orders

---

If ANY of these queries return rows, data integrity is compromised.

---

## 📝 **FINAL ANSWER TO YOUR QUESTION**

**Q: Do I have clear understanding?**

**A: YES - Here's what I understand:**

1. **Goal:** Sync Amazon tracking events to local database
2. **Critical Field:** `mapped_status` is authoritative, not `current_status`
3. **Terminal Status:** Once Delivered/RTO Delivered, NEVER update
4. **NDR Attempts:** Count Undelivered, not RTO Delivered
5. **Dates:** `intransit_on` set once, `delivered_on` always for terminal
6. **Timestamps:** Use Amazon event time, not current time
7. **RTO Logic:** Track shipmentType changes, apply prefix
8. **Validation:** 4 rules to prevent invalid state transitions
9. **Duplicates:** Check status + timestamp
10. **Safety:** Lock rows, check terminal status at 4 locations

**The fix I applied addresses all these requirements systematically.**
