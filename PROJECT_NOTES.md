# 📦 Clinship Aggregator - Project Notes & Reference Guide

> **Quick reference for understanding the Clinship Aggregator project structure, conventions, and architecture**

---

## 📌 About This Document

**Purpose:** This file serves as a comprehensive reference guide for developers and AI assistants working on the Clinship Aggregator project.

**For AI Assistants (Claude Code):**
- ✅ **Reference this file in future conversations** to understand project structure, conventions, and architecture
- ✅ **Use `DATABASE_SCHEMA_DOCUMENTATION.md`** for complete database schema details
- ✅ **Check `database_schema.sql`** for exact CREATE TABLE statements
- ✅ **No need to ask** about basic project setup, tech stack, or conventions - it's all documented here

**Maintenance:**
- This is a **static snapshot** - update when significant changes are made
- Last Updated: October 16, 2025
- Database Schema: Exported from production on October 16, 2025

---

## 📋 Table of Contents
1. [Project Overview](#project-overview)
2. [Technology Stack](#technology-stack)
3. [Project Structure](#project-structure)
4. [Database Schema](#database-schema)
5. [API Endpoints](#api-endpoints)
6. [Amazon Integration](#amazon-integration)
7. [Business Logic & Workflows](#business-logic--workflows)
8. [Conventions & Standards](#conventions--standards)
9. [Scheduled Tasks](#scheduled-tasks)
10. [Environment Configuration](#environment-configuration)
11. [Key Services](#key-services)
12. [Important Files](#important-files)

---

## 🎯 Project Overview

**Clinship Aggregator** is a logistics management system that aggregates multiple delivery partners (Amazon Shipping, Delhivery, Ecom Express, etc.) for e-commerce order fulfillment.

### Core Functionality:
- **Order Management**: Receive orders from clients (Savana, etc.) via API
- **Multi-Carrier Integration**: Push orders to various delivery partners
- **Status Tracking**: Real-time shipment tracking via polling and webhooks
- **MIS Reporting**: Automated daily/periodic reports to clients
- **RTO Management**: Track return-to-origin shipments
- **NDR Handling**: Non-delivery report management

---

## 🛠 Technology Stack

### Framework & Language
- **Laravel**: 5.4.* (PHP Framework)
- **PHP**: 7.2.34
- **Database**: MySQL
- **Cache**: Redis (via Predis)
- **Queue**: Laravel Queue (sync driver, can be changed)

### Key Dependencies
| Package | Version | Purpose |
|---------|---------|---------|
| `guzzlehttp/guzzle` | ^6.3 | HTTP client for API calls |
| `predis/predis` | ^2.3 | Redis client |
| `maatwebsite/excel` | ^2.1 | Excel import/export |
| `barryvdh/laravel-dompdf` | ^0.8.2 | PDF generation |
| `endroid/qr-code` | 3.0 | QR code generation |
| `pusher/pusher-php-server` | ~2.6 | Real-time notifications |

### Development Environment
- **Local**: WAMP64 on Windows
- **Cache Driver (Local)**: Redis
- **Cache Driver (Prod)**: Redis
- **Queue Driver**: Sync (no background workers)

---

## 📁 Project Structure

```
aggr/
├── app/
│   ├── Console/
│   │   ├── Commands/
│   │   │   ├── clinship_command/          # Clinship-specific commands
│   │   │   │   ├── FetchAmazonShipmentStatus.php  # Amazon polling API
│   │   │   │   ├── SendMisToSavana.php            # MIS report generation
│   │   │   │   ├── ResyncAmazonOrders.php         # Status resync utility
│   │   │   │   ├── MonitorStaleOrders.php         # Stale order detection
│   │   │   │   └── [15+ utility commands]
│   │   │   ├── [Delivery Partner Sync Commands]
│   │   │   └── Kernel.php                 # Task scheduler registration
│   │   └── ...
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── WebserviceController.php   # Main API controller (addOrder, tracking, etc.)
│   │   │   ├── HomeController.php
│   │   │   └── [40+ controllers]
│   │   └── Middleware/
│   ├── Jobs/
│   │   ├── ProcessAmazonWebhook.php       # Amazon webhook handler
│   │   ├── ProcessAmazonNdrWebhook.php    # Amazon NDR webhook handler
│   │   └── ProcessAndPushOrderToAmazon.php
│   ├── Services/
│   │   ├── AmazonApiService.php           # Amazon API client
│   │   ├── AmazonRateLimiter.php          # Rate limiting for Amazon API
│   │   ├── ApiErrorAlertService.php       # Error notification service
│   │   ├── StatusMapper.php               # Status code mapping
│   │   └── TelegramNotificationService.php
│   ├── Mail/                               # Email templates
│   ├── Models/                             # Eloquent models (45+ models)
│   │   ├── Order.php                      # Main orders table
│   │   ├── OrderUpdate.php                # Order status history
│   │   ├── FailedOrder.php                # Failed order tracking
│   │   ├── User.php                       # Customers/Users
│   │   └── [40+ other models]
│   ├── Transformer/                        # API response transformers
│   └── Helpers/
│       └── SystemFunctions.php            # Global helper functions
├── config/
│   ├── amazon.php                         # Amazon API configuration
│   ├── database.php
│   ├── cache.php
│   └── [other configs]
├── routes/
│   ├── web.php                            # Web routes
│   ├── api.php                            # API routes (client APIs)
│   └── console.php                        # CLI routes
├── database/
│   ├── migrations/
│   └── seeds/
├── storage/
│   ├── app/
│   │   ├── locks/                         # Process lock files
│   │   └── Commands_logs/                 # Scheduled task logs
│   └── logs/
│       └── laravel.log                    # Application logs
├── public/                                # Web root
├── tests/                                 # PHPUnit tests
└── [config files]
```

---

## 🗄 Database Schema

### Core Tables

#### **`orders` Table**
Main order table for tracking shipments.

**Key Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `id` | bigint | Primary key |
| `awb` | varchar(255) | Clinship AWB (auto-generated) |
| `delivery_partner_awb` | varchar(255) | Amazon/DP tracking number |
| `order_id` | varchar(255) | Client's order number |
| `customer_name` | varchar(255) | Client code (SAVANA, etc.) |
| `delivery_partner` | varchar(100) | e.g., "Amazon Shipping" |
| `current_status` | varchar(100) | Latest status (e.g., "Delivered") |
| `mapped_status` | varchar(100) | **Authoritative status field** |
| `mapped_codes` | varchar(50) | Internal status code |
| `payment_mode` | varchar(20) | COD/Prepaid/Reverse |
| `collectable_value` | decimal(10,2) | COD amount |
| `rto_initiated` | tinyint(1) | 0 or 1 (RTO flag) |
| `rto_initiated_on` | date | RTO start date |
| `delivered_on` | date | Delivery date |
| `intransit_on` | date | Pickup date |
| `no_of_attempts` | int | NDR attempt count |
| `push_status` | varchar(50) | Amazon push status |
| `user_id` | bigint | Foreign key to `users` |
| `created_at` | timestamp | Order creation time |
| `updated_at` | timestamp | Last update time |

**Important Notes:**
- `mapped_status` is the **authoritative** status field (used for terminal status checks)
- `current_status` may contain DP-specific statuses
- RTO orders have `rto_initiated = 1` and status prefixed with "RTO"

---

#### **`order_updates` Table**
Status change history for orders.

**Key Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `id` | bigint | Primary key |
| `order_id` | bigint | Foreign key to `orders.id` |
| `current_status` | varchar(100) | Status update |
| `location` | varchar(255) | Event location |
| `remarks` | text | Additional info |
| `last_updated_by` | varchar(100) | Source (Polling, Webhook, Client) |
| `actual_updated_time` | timestamp | Event timestamp |
| `created_at` | timestamp | Record creation time |

**Usage:**
- One record per status change
- Used for duplicate detection
- Displayed in tracking history

---

#### **`failed_orders` Table**
Captures order data when Amazon API fails.

**Key Fields:**
| Field | Type | Description |
|-------|------|-------------|
| `id` | bigint | Primary key |
| `order_number` | varchar(255) | Client order number |
| `customer_code` | varchar(255) | Client code |
| `failure_reason` | text | Error message |
| `error_type` | varchar(100) | API Error, Network, etc. |
| `amazon_request_payload` | longtext | Payload sent to Amazon |
| `amazon_error_response` | text | Amazon error response |
| `http_status_code` | int | HTTP status (429, 500, etc.) |
| `client_payload` | longtext | Full request from client |
| `retry_status` | enum | pending, retrying, failed |
| `retry_count` | int | Number of retries |

**Purpose:** Analysis and retry of failed orders

---

#### **`users` Table**
Customers/Clients who use the platform.

**Key Fields:**
- `id`, `username`, `api_key`, `awb_counter`, `is_active`

---

#### **`status_mappings` Table**
Maps delivery partner status codes to internal statuses.

**Structure:**
| Field | Description |
|-------|-------------|
| `delivery_partner` | "Amazon", "Delhivery", etc. |
| `partner_status_code` | Partner's status code |
| `internal_status` | Clinship internal status |
| `description` | Human-readable description |

**Example:**
```
delivery_partner: "Amazon"
partner_status_code: "PICKEDUP"
internal_status: "Picked Up"
description: "Package picked up from origin"
```

---

### Database Relationships

```
users (1) ──┬──> (N) orders
            │
orders (1) ──┬──> (N) order_updates
            │
            ├──> (1) failed_orders (optional)
            │
            └──> (1) warehouse
```

---

## 🌐 API Endpoints

### Client API Endpoints (routes/api.php)

#### **Order Management**

**1. Create Order**
```http
POST /api/addorder
Content-Type: application/json

{
  "api_key": "client_api_key",
  "order_number": "ORD123456",
  "customer_code": "SAVANA",
  "payment_mode": "COD",
  "cod_amount": 1500,
  "consignee_name": "John Doe",
  "consignee_address_line_1": "123 Street",
  "consignee_city": "Delhi",
  "consignee_state": "Delhi",
  "consignee_pincode": "110001",
  "consignee_contact_number": "9876543210",
  "pickup_location_name": "Warehouse Delhi",
  "pickup_location_address": "456 Industrial Area",
  "pickup_location_city": "Delhi",
  "pickup_location_state": "Delhi",
  "pickup_location_pincode": "110020",
  "pickup_location_contact_number": "9876543211",
  "content_description": "Books",
  "piece": 1,
  "package_weightkgs": 0.5,
  "package_length": 20,
  "package_width": 15,
  "package_height": 5,
  "declared_value": 1500,
  "hs_code": "4901",
  "gst_total_tax": 270,
  "sku": "BOOK123",
  "qr_code_string": "QR123456"
}
```

**Response (Success):**
```json
{
  "data": {
    "awb": "SAC00000123",
    "delivery_partner_awb": "AMZN123456789",
    "status": "Booked"
  }
}
```

**Response (Error):**
```json
{
  "error": "Pincode Not Serviceable"
}
```

---

**2. Track Order**
```http
GET /api/getaorder/{awb}
```

**Response:**
```json
{
  "awb": "SAC00000123",
  "delivery_partner_awb": "AMZN123456789",
  "current_status": "In Transit",
  "mapped_status": "In Transit",
  "delivered_on": null,
  "rto_initiated": 0,
  "order_updates": [
    {
      "status": "Booked",
      "location": "Delhi",
      "timestamp": "2025-01-15 10:00:00"
    },
    {
      "status": "Picked Up",
      "location": "Delhi Hub",
      "timestamp": "2025-01-15 14:30:00"
    }
  ]
}
```

---

**3. Cancel Order**
```http
POST /api/cancelOrder
{
  "api_key": "...",
  "awb": "SAC00000123"
}
```

---

**4. Check Serviceable Pincode**
```http
GET /api/get-serviceable-pincode?pincode=110001
```

---

#### **Amazon Webhooks** (Disabled in production, using Jobs)

**Shipment Status Update**
```http
POST /api/update-shipment-status
```
- Handler: `ProcessAmazonWebhook` (Job)
- Amazon pushes real-time status updates

**NDR Status Update**
```http
POST /api/update-shipment-ndr-status
```
- Handler: `ProcessAmazonNdrWebhook` (Job)

---

## 🚀 Amazon Integration

### Integration Architecture

Clinship uses **dual synchronization** for Amazon orders:

1. **Webhooks (Real-time)** - Amazon pushes status updates
2. **Polling API (Backup)** - Scheduled status fetching every 30 minutes

---

### 1. Order Creation Flow

```
Client API Request
    ↓
WebserviceController::addOrder()
    ↓
DB Transaction START
    ↓
[Save Order to DB]
    ↓
[Create Initial OrderUpdate]
    ↓
[Call Amazon One-Click Shipment API]
    ├─ Success → Update order with tracking ID
    └─ Failure → Rollback transaction + Save to failed_orders
    ↓
DB Transaction COMMIT/ROLLBACK
    ↓
Return Response to Client
```

**Code Location:** `app/Http/Controllers/WebserviceController.php:447-973`

---

### 2. Amazon API Calls

**Service:** `AmazonApiService.php`

**Methods:**
- `getAccessToken()` - Refresh Amazon access token
- `createShipment()` - Create shipment (One-Click API)

**Configuration:** `config/amazon.php`

```php
'rate_limiting' => [
    'max_requests_per_second' => 50,  // Max TPS
    'safety_margin' => 2,              // Buffer
    'base_sleep_time_ms' => 100,
],
```

**Current TPS:** 48 effective (50 - 2 safety margin)

---

### 3. Status Tracking: Polling API

**Command:** `php artisan amazon:track-shipments`

**Schedule:** Every 30 minutes (cron)

**Flow:**
```
START
  ↓
[Check Lock File] → Exit if running
  ↓
[Query Non-Terminal Orders]
  ↓
[Batch Processing (50 orders/batch)]
  ↓
FOR EACH ORDER:
  ↓
  [Call Amazon Tracking API]
  ↓
  [Get Event History]
  ↓
  [Check Timestamp vs Database]
    ├─ API Newer → Process Events
    └─ DB Newer → Skip (no new data)
  ↓
  [Detect RTO (FORWARD → RETURNS)]
    └─ Set rto_initiated = 1
  ↓
  [Process Each Event]
    ↓
    [DB Transaction + Row Lock]
    ↓
    [Duplicate Check]
    ↓
    [Terminal Status Check]
    ↓
    [Status Flow Validation]
    ↓
    [Create OrderUpdate]
    ↓
    [Update Order]
    ↓
    [Commit Transaction]
  ↓
[Log Summary]
↓
END
```

**Code Location:** `app/Console/Commands/clinship_command/FetchAmazonShipmentStatus.php`

**Key Features:**
- ✅ File-based locking (prevents overlaps)
- ✅ Batch processing (50 orders/batch)
- ✅ Rate limiting (200ms between calls)
- ✅ Database row locking (prevents race conditions)
- ✅ Duplicate detection
- ✅ Terminal status protection
- ✅ RTO detection and date capture

---

### 4. Status Tracking: Webhooks

**Job:** `ProcessAmazonWebhook`

**Trigger:** Amazon pushes updates (real-time)

**Flow:**
```
Amazon Webhook Request
  ↓
Queue Job: ProcessAmazonWebhook
  ↓
[Parse Event Data]
  ↓
[Find Order by delivery_partner_awb]
  ↓
[DB Transaction + Row Lock]
  ↓
[Duplicate Check]
  ↓
[Terminal Status Check]
  ↓
[Detect RTO (shipmentType = RETURNS)]
  ↓
[Apply Status Mapping]
  ↓
[Create OrderUpdate]
  ↓
[Update Order]
  ↓
[Commit Transaction]
```

**Code Location:** `app/Jobs/ProcessAmazonWebhook.php`

**Differences from Polling:**
- Processes **single event** per call
- No batch processing
- Instant (real-time)
- Same duplicate prevention logic

---

### 5. RTO (Return to Origin) Detection

**Trigger Conditions:**

**Polling API:**
```php
if ($event['shipmentType'] === 'RETURNS' && $order->rto_initiated !== 1) {
    $order->update([
        'rto_initiated' => 1,
        'rto_initiated_on' => Carbon::parse($event['eventTime'])->format('Y-m-d')
    ]);
}
```

**Webhook:**
```php
if ($event['shipmentType'] === 'RETURNS' && $order->rto_initiated !== 1) {
    $order->update([
        'rto_initiated' => 1,
        'rto_initiated_on' => $eventTime->format('Y-m-d')
    ]);
}
```

**RTO Status Prefix:**
- When `rto_initiated = 1`, all subsequent statuses get "RTO" prefix
- Example: "In Transit" → "RTO In Transit"
- Exception: "RTO Initiated" status itself (no double prefix)

---

### 6. Rate Limiting

**Service:** `AmazonRateLimiter.php`

**Implementation:**
```php
public function canMakeRequest($clientId)
{
    $currentRequests = Cache::get('amazon_api_' . $clientId, 0);
    $effectiveLimit = $this->maxRequests - $this->safetyMargin; // 48

    if ($currentRequests < $effectiveLimit) {
        Cache::put('amazon_api_' . $clientId, $currentRequests + 1, 1/60); // 1 second TTL
        return true;
    }

    return false;
}
```

**Features:**
- ✅ Per-second request counting
- ✅ Safety margin (prevents hitting exact limit)
- ✅ Exponential backoff on rate limit errors
- ✅ Automatic retry with jitter

**Current Limits:**
- Max TPS: 50
- Safety Margin: 2
- Effective TPS: **48 requests/second**

---

## 📊 Business Logic & Workflows

### Order Lifecycle

```
1. Soft Data Upload (Initial)
   ↓
2. Booked (Amazon accepted)
   ↓
3. Picked Up (Collected from pickup location)
   ↓
4. In Transit (Moving through network)
   ↓
5a. Out For Delivery → Delivered ✓
   ↓
5b. NDR (Attempt 1, 2, 3...) ⟳
   ↓
5c. RTO Initiated → RTO In Transit → RTO Delivered ✓
```

---

### Status Flow Validation Rules

**Rule 1: Booked → Picked Up**
- From "Booked", can only transition to:
  - "Booked" (same status)
  - "Picked Up"
  - **Exception:** "In Transit" (if "Picked Up" exists in event history with earlier timestamp)

**Rule 2: Terminal Status Protection**
- Once order reaches **"Delivered"** or **"RTO Delivered"**:
  - ❌ No further status updates allowed
  - ❌ Both polling and webhook skip these orders

**Rule 3: RTO Prefix**
- When `rto_initiated = 1`:
  - All statuses automatically prefixed with "RTO"
  - Example: "In Transit" → "RTO In Transit"

**Rule 4: NDR Attempt Tracking**
- Each NDR event increments `no_of_attempts`
- Multiple NDR events on same day = single attempt

---

### Duplicate Prevention

**Method:**
```php
OrderUpdate::where('order_id', $orderId)
    ->where('current_status', $status)
    ->where('created_at', $eventTime)
    ->exists();
```

**Prevents:**
- ❌ Same status + timestamp appearing twice
- ❌ Duplicate OrderUpdate records
- ❌ Race conditions between polling and webhook

---

### Race Condition Prevention

**Database Row Locking:**
```php
DB::transaction(function() {
    $order = Order::where('id', $orderId)->lockForUpdate()->first();

    // Critical section - only one process can be here at a time
    // Check duplicates, update status, create OrderUpdate

    $order->update([...]);
});
```

**Why Important:**
- Prevents polling and webhook from processing same event simultaneously
- Ensures data consistency

---

## 📏 Conventions & Standards

### Code Conventions

**1. Naming Conventions**

| Type | Convention | Example |
|------|------------|---------|
| **Classes** | PascalCase | `AmazonApiService`, `OrderController` |
| **Methods** | camelCase | `addOrder()`, `getAccessToken()` |
| **Variables** | camelCase | `$orderId`, `$deliveryPartnerAwb` |
| **Constants** | UPPER_SNAKE_CASE | `MAX_RETRIES`, `API_URL` |
| **Database Tables** | snake_case | `orders`, `order_updates`, `failed_orders` |
| **Database Columns** | snake_case | `delivery_partner_awb`, `rto_initiated_on` |

---

**2. Logging Standards**

**Format:**
```php
Log::info("[MODULE] ACTION: description", ['context' => $data]);
```

**Examples:**
```php
Log::info("[TRACKING] ✓ Found 150 orders to track");
Log::error("[TRACKING] ✗ Amazon API error for AWB {$awb}: {$error}");
Log::info("[WEBHOOK] RTO_FLAG_UPDATE: Setting rto_initiated = 1");
```

**Log Prefixes:**
- `[TRACKING]` - Polling API
- `[WEBHOOK]` - Webhook processing
- `[API]` - Client API calls
- `[ORDER_CREATION]` - Order creation flow

---

**3. Status Field Usage**

**IMPORTANT:** Always use `mapped_status` for authoritative checks!

```php
// ✅ CORRECT - Use mapped_status for terminal check
$terminalStatuses = ['Delivered', 'RTO Delivered'];
if (in_array($order->mapped_status, $terminalStatuses)) {
    // Skip update
}

// ❌ WRONG - Don't use current_status
if (in_array($order->current_status, $terminalStatuses)) {
    // Unreliable!
}
```

**Why:**
- `mapped_status` is the single source of truth
- `current_status` may contain delivery partner-specific statuses
- Terminal status checks must use `mapped_status`

---

**4. Error Handling**

**Try-Catch Pattern:**
```php
try {
    // Main logic
    $result = $apiService->call();

} catch (\GuzzleHttp\Exception\RequestException $e) {
    // HTTP/API errors
    Log::error("API Error: " . $e->getMessage());

    // Save to failed_orders for analysis
    FailedOrder::create([...]);

} catch (\Exception $e) {
    // General errors
    Log::error("General Error: " . $e->getMessage());
}
```

**Email Alerts:**
```php
ApiErrorAlertService::sendErrorAlert([
    'api_name' => 'Amazon Shipping API',
    'error_type' => 'External API Error',
    'error_message' => $e->getMessage(),
    ...
]);
```

---

**5. Database Transaction Pattern**

```php
DB::transaction(function() use ($data) {
    // Step 1: Lock row
    $order = Order::where('id', $id)->lockForUpdate()->first();

    // Step 2: Perform checks inside lock
    if (duplicate_check) return false;
    if (terminal_status_check) return false;

    // Step 3: Update
    $order->update([...]);
    OrderUpdate::create([...]);

    return true;
});
```

---

### API Response Standards

**Success Response:**
```json
{
  "data": {
    "awb": "SAC00000123",
    "status": "Booked"
  }
}
```

**Error Response:**
```json
{
  "error": "Error message here"
}
```

**Using Transformers:**
```php
return $this->response->withItem($order, new OrderTransformer());
```

---

## ⏰ Scheduled Tasks

**Scheduler:** `app/Console/Kernel.php`

### Active Scheduled Tasks

| Command | Schedule | Purpose | Log File |
|---------|----------|---------|----------|
| `amazon:track-shipments` | Every 30 minutes | Poll Amazon for status updates | `amazonStatusSync.log` |
| `command:sendMisToSavana` | 6 AM, 12 PM, 6 PM | Send MIS reports to Savana | `savanaMisReport.log` |
| `orders:monitor-stale` | Every hour | Detect stale orders | `stale_orders_monitor.log` |

### Commented/Disabled Tasks

```php
// $schedule->command('webhook:monitor-failures')
//         ->everyTenMinutes()
//         ->appendOutputTo(storage_path('app/Commands_logs/webhookMonitoring.log'));

// $schedule->command('amazon:resync-orders')
//         ->everyFiveMinutes()
//         ->appendOutputTo(storage_path('app/Commands_logs/amazonResync.log'));
```

---

### Running Scheduled Tasks

**Local Development (Windows):**
```bash
php artisan schedule:run
```

**Production (Linux with Cron):**
```bash
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

---

## ⚙️ Environment Configuration

### Key Environment Variables

**File:** `.env`

```ini
# Application
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

# Database
DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=clinship_aggr_db
DB_USERNAME=root
DB_PASSWORD=

# Cache
CACHE_DRIVER=redis
REDIS_HOST=127.0.0.1
REDIS_PORT=6379

# Queue
QUEUE_DRIVER=sync

# Amazon API
AMAZON_REFRESH_TOKEN="Atzr|..."
AMAZON_CLIENT_ID="amzn1.application..."
AMAZON_CLIENT_SECRET="amzn1.oa2-cs..."

# Amazon Rate Limiting
AMAZON_MAX_TPS=50
AMAZON_SAFETY_MARGIN=2
AMAZON_BASE_SLEEP_MS=100

# Amazon Retry Settings
AMAZON_MAX_RETRIES=3
AMAZON_MAX_RATE_LIMIT_RETRIES=5
AMAZON_BACKOFF_MULTIPLIER=2
AMAZON_MAX_BACKOFF_SECONDS=5

# Mail
MAIL_DRIVER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=admin@jangoes.com
MAIL_PASSWORD="..."
MAIL_FROM_ADDRESS=admin@jangoes.com
```

---

### Configuration Files

**Amazon Config:** `config/amazon.php`
```php
return [
    'refresh_token' => env('AMAZON_REFRESH_TOKEN'),
    'client_id' => env('AMAZON_CLIENT_ID'),
    'client_secret' => env('AMAZON_CLIENT_SECRET'),

    'rate_limiting' => [
        'max_requests_per_second' => env('AMAZON_MAX_TPS', 50),
        'safety_margin' => env('AMAZON_SAFETY_MARGIN', 2),
        'base_sleep_time_ms' => env('AMAZON_BASE_SLEEP_MS', 100),
    ],

    'retry_settings' => [
        'max_retries' => env('AMAZON_MAX_RETRIES', 3),
        // ...
    ],
];
```

---

## 🔧 Key Services

### 1. AmazonApiService

**Location:** `app/Services/AmazonApiService.php`

**Purpose:** Amazon API client

**Methods:**
- `getAccessToken()` - Get/refresh access token
- `createShipment()` - Create Amazon shipment
- `getTrackingDetails()` - Get tracking info

**Token Caching:**
- Cached for 55 minutes (Amazon tokens last 1 hour)
- Auto-refresh 5 minutes before expiry
- Uses Redis cache

---

### 2. AmazonRateLimiter

**Location:** `app/Services/AmazonRateLimiter.php`

**Purpose:** Rate limit Amazon API calls

**Methods:**
- `canMakeRequest($clientId)` - Check if request allowed
- `waitAndRetry($clientId)` - Wait with exponential backoff
- `executeWithRetry($clientId, $callable)` - Execute with auto-retry
- `reset($clientId)` - Reset counter

**Algorithm:**
```
1. Increment counter in Redis (1-second TTL)
2. If counter < (max - safety_margin): Allow
3. If counter >= limit: Block + Exponential backoff
```

---

### 3. ApiErrorAlertService

**Location:** `app/Services/ApiErrorAlertService.php`

**Purpose:** Send email alerts for API errors

**Usage:**
```php
ApiErrorAlertService::sendErrorAlert([
    'api_name' => 'Amazon Shipping API',
    'customer_code' => 'SAVANA',
    'order_number' => 'ORD123',
    'error_type' => 'External API Error',
    'error_message' => $e->getMessage(),
    'amazon_request_payload' => $payload,
]);
```

**Recipients:** Configured in service class

---

### 4. StatusMapper

**Location:** `app/Services/StatusMapper.php`

**Purpose:** Map delivery partner status codes to internal statuses

**Usage:**
```php
$mapper = new StatusMapper();
$mapped = $mapper->getInternalStatus('Amazon', 'PICKEDUP');

// Returns:
// {
//   "internal_status": "Picked Up",
//   "description": "Package picked up from origin"
// }
```

**Database:** `status_mappings` table

---

## 📝 Important Files

### Documentation Files

| File | Purpose |
|------|---------|
| `PROJECT_NOTES.md` | **This file** - Complete project reference |
| `FAILED_ORDERS_SETUP.md` | Failed orders tracking setup guide |
| `WEBHOOK_VS_POLLING_COMPARISON.md` | Webhook vs Polling analysis |
| `AMAZON_RETRY_IMPLEMENTATION.md` | Retry logic documentation |
| `PRODUCTION_CRON_SETUP.md` | Cron job setup guide |
| `TESTING_INSTRUCTIONS.md` | Testing guidelines |
| `RESYNC_COMMAND_README.md` | Order resync utility docs |
| `STATUS_SYNC_REQUIREMENTS.md` | Status sync requirements |

---

### Test Files

| File | Purpose |
|------|---------|
| `test_rate_limiter.php` | Test rate limiting logic |
| `test_config.php` | Test Amazon config |
| `test_addorder.php` | Test order creation API |
| `test_api_error_alerts.php` | Test error alerting |
| `test_email.php` | Test email sending |

---

### SQL Scripts

| File | Purpose |
|------|---------|
| `create_failed_orders_table.sql` | Create `failed_orders` table |

---

## 🎓 Quick Reference

### Common Tasks

**1. Track Specific Order:**
```bash
php artisan amazon:track-shipments AMZN123456789
```

**2. Track All Orders:**
```bash
php artisan amazon:track-shipments
```

**3. Resync Orders:**
```bash
php artisan amazon:resync-orders
```

**4. Check Rate Limiter Config:**
```bash
php test_config.php
```

**5. Send MIS Report:**
```bash
php artisan command:sendMisToSavana
```

**6. Check Database:**
```sql
-- Get order details
SELECT * FROM orders WHERE delivery_partner_awb = 'AMZN123456789';

-- Get order history
SELECT * FROM order_updates WHERE order_id = 123 ORDER BY created_at DESC;

-- Get failed orders
SELECT * FROM failed_orders WHERE customer_code = 'SAVANA' ORDER BY created_at DESC;

-- Check RTO orders
SELECT * FROM orders WHERE rto_initiated = 1 AND created_at >= CURDATE();
```

---

### Debugging Tips

**1. Check Logs:**
```bash
# Main application log
tail -f storage/logs/laravel.log

# Scheduler logs
tail -f storage/app/Commands_logs/amazonStatusSync.log
tail -f storage/app/Commands_logs/savanaMisReport.log
```

**2. Check Lock Files:**
```bash
ls -la storage/app/locks/
cat storage/app/locks/amazon_tracking.lock
```

**3. Check Redis Cache:**
```bash
redis-cli
> KEYS amazon_*
> TTL amazon_api_amazon_global
> GET amazon_access_token_data_direct
```

**4. Check Queue Jobs:**
```bash
# If using database queue driver
SELECT * FROM jobs ORDER BY created_at DESC;
SELECT * FROM failed_jobs ORDER BY failed_at DESC;
```

---

### Status Reference

**Terminal Statuses:**
- `Delivered`
- `RTO Delivered`

**Common Statuses:**
- `Soft Data Upload` - Initial state
- `Booked` - Amazon accepted
- `Picked Up` - Collected
- `In Transit` - Moving
- `Out For Delivery` - Final mile
- `Delivered` - Completed ✓
- `NDR` - Non-delivery report
- `RTO Initiated` - Return started
- `RTO In Transit` - Returning
- `RTO Delivered` - Returned ✓

---

### Client Codes

| Code | Client Name |
|------|-------------|
| `SAVANA` | Savana (main client) |
| `HSSAPL-MUMBAI` | HSSAPL Mumbai |
| `HSSAPL-BANGALORE` | HSSAPL Bangalore |
| `CMPIND` | CMP India |
| `HSSREV` | HSS Reverse |

---

## 🚨 Critical Notes

### ⚠️ Always Remember:

1. **Use `mapped_status` for terminal checks**, NOT `current_status`
2. **Database transactions + Row locking** prevent race conditions
3. **Duplicate detection** uses status + timestamp (not just status)
4. **RTO detection** happens when `shipmentType` changes from `FORWARD` to `RETURNS`
5. **Terminal statuses** cannot be updated (both polling and webhook enforce this)
6. **Failed orders** are saved to `failed_orders` table when Amazon API fails
7. **Rate limiter** uses Redis with 1-second TTL counters
8. **Token caching** prevents excessive token refresh calls

---

## 📞 Support & References

### Key People/Teams
- **Development Team:** Internal team managing Clinship
- **Clients:** Savana, HSSAPL, etc.
- **Delivery Partners:** Amazon Shipping, Delhivery, etc.

### External Documentation
- [Laravel 5.4 Docs](https://laravel.com/docs/5.4)
- [Amazon Selling Partner API](https://developer-docs.amazon.com/sp-api/)
- [Guzzle HTTP Client](http://docs.guzzlephp.org/en/stable/)
- [Redis Documentation](https://redis.io/documentation)

---

## 📅 Version History

| Date | Version | Changes |
|------|---------|---------|
| 2025-01-15 | 1.0 | Initial comprehensive project notes |

---

**Last Updated:** January 15, 2025
**Maintained By:** Development Team
**Project:** Clinship Aggregator Platform
