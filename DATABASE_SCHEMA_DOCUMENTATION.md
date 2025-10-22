# 🗄️ Clinship Database Schema Documentation

> **Complete database structure with actual field definitions from production database**

**Database Name:** `clinshipdb`
**Server:** MariaDB 10.11.9
**Total Tables:** 100+
**Schema Export Date:** October 16, 2025

---

## 📊 Core Tables (Primary Business Logic)

### 1. `orders` Table
**Purpose:** Main table for tracking Amazon/delivery partner orders

```sql
CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,

  -- AWB & Identifiers
  `awb` varchar(191) DEFAULT NULL,  -- Clinship AWB (unique, indexed)
  `delivery_partner_awb` varchar(191) DEFAULT NULL,  -- Amazon tracking ID (indexed)
  `order_id` varchar(191) DEFAULT NULL,  -- Client's order number

  -- Delivery Partner Info
  `delivery_partner` varchar(191) DEFAULT NULL,  -- 'Amazon Shipping', 'Delhivery', etc.

  -- Pickup Location
  `pickup_location_name` varchar(191) DEFAULT NULL,
  `pickup_location_contact_number` varchar(191) DEFAULT NULL,
  `pickup_location_address` text DEFAULT NULL,
  `pickup_location_city` varchar(50) DEFAULT NULL,
  `pickup_location_state` varchar(100) DEFAULT NULL,
  `pickup_location_pincode` varchar(50) DEFAULT NULL,

  -- Sender Info (optional)
  `sender_name` varchar(191) DEFAULT NULL,
  `sender_address` text DEFAULT NULL,
  `sender_city` varchar(191) DEFAULT NULL,
  `sender_state` varchar(191) DEFAULT NULL,
  `sender_mobile` varchar(191) DEFAULT NULL,
  `sender_pincode` varchar(191) DEFAULT NULL,

  -- Order Details
  `pcs` varchar(191) DEFAULT NULL,  -- Pieces/quantity
  `outlet_name` varchar(100) DEFAULT NULL,
  `customer_name` varchar(191) DEFAULT NULL,  -- Client code (SAVANA, etc.)
  `collectable_value` varchar(191) DEFAULT NULL,  -- COD amount
  `payment_mode` varchar(191) DEFAULT NULL,  -- COD/Prepaid/Reverse
  `item_description` text DEFAULT NULL,

  -- Consignee/Recipient Info
  `consignee` varchar(191) DEFAULT NULL,  -- Recipient name
  `consignee_address` text DEFAULT NULL,
  `destination_city` varchar(191) DEFAULT NULL,
  `pincode` varchar(191) DEFAULT NULL,
  `shipment_type` varchar(25) DEFAULT NULL,
  `state` varchar(191) DEFAULT NULL,
  `mobile` varchar(191) DEFAULT NULL,

  -- Status Fields (CRITICAL)
  `current_status` varchar(191) DEFAULT NULL,  -- Latest status
  `mapped_status` varchar(250) DEFAULT NULL,   -- **AUTHORITATIVE STATUS** (indexed)
  `mapped_codes` varchar(50) DEFAULT NULL,     -- Internal status code
  `remarks` text DEFAULT NULL,
  `prev_status` varchar(191) DEFAULT NULL,

  -- NDR Attempt Tracking
  `first_attempt_date` date DEFAULT NULL,
  `first_attempt_remarks` varchar(500) DEFAULT NULL,
  `second_attempt_date` date DEFAULT NULL,
  `second_attempt_remarks` varchar(500) DEFAULT NULL,
  `third_attempt_date` date DEFAULT NULL,
  `third_attempt_remarks` varchar(500) DEFAULT NULL,
  `last_attempt_date` date DEFAULT NULL,
  `last_attempt_remarks` varchar(500) DEFAULT NULL,
  `no_of_attempts` varchar(191) DEFAULT '0',

  -- Timestamps
  `last_updated_on` date DEFAULT NULL,
  `last_updated_by` varchar(191) DEFAULT NULL,

  -- Dimensions & Weight
  `client_vol_weight` varchar(20) DEFAULT NULL,
  `length` varchar(50) DEFAULT NULL,
  `width` varchar(50) DEFAULT NULL,
  `height` varchar(50) DEFAULT NULL,
  `vol_weight` varchar(20) DEFAULT NULL,
  `weight` varchar(191) DEFAULT NULL,

  -- Updated Dimensions (if corrected)
  `updated_weight` varchar(50) DEFAULT NULL,
  `updated_length` varchar(50) DEFAULT NULL,
  `updated_width` varchar(50) DEFAULT NULL,
  `updated_height` varchar(50) DEFAULT NULL,
  `updated_item_description` text DEFAULT NULL,

  -- Pricing
  `price` varchar(191) DEFAULT NULL,  -- Declared value

  -- Location
  `branch` varchar(191) DEFAULT NULL,
  `warehouse_id` varchar(11) DEFAULT NULL,

  -- Delivery Info
  `undelivered_reason` text DEFAULT NULL,
  `intransit_on` date DEFAULT NULL,      -- Pickup date (when Picked Up)
  `delivered_on` date DEFAULT NULL,       -- Delivery date

  -- Amazon Specific
  `label` text DEFAULT NULL,              -- Shipping label from Amazon
  `custom_label` text DEFAULT NULL,
  `amazon_raw_response` text DEFAULT NULL,
  `qr_code_string` text DEFAULT NULL,
  `sku` varchar(191) DEFAULT NULL,
  `hs_code` varchar(191) DEFAULT NULL,    -- Harmonized System code
  `gst_total_tax` decimal(10,2) DEFAULT NULL,
  `manifest` varchar(500) DEFAULT NULL,

  -- RTO Tracking (CRITICAL)
  `rto_initiated` tinyint(4) NOT NULL DEFAULT 0,  -- 0 or 1
  `sent_to_dialer` tinyint(4) NOT NULL DEFAULT 0,
  `rto_initiated_on` date DEFAULT NULL,            -- RTO start date

  -- COD Remittance
  `cod_remittance_id` bigint(20) DEFAULT NULL,

  -- User/Client
  `user_id` varchar(11) DEFAULT NULL,
  `is_walk_in` tinyint(4) NOT NULL DEFAULT 0,

  -- Timestamps
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `actual_updated_time` timestamp NULL DEFAULT NULL,

  -- Amazon Push Status
  `push_status` enum('pending_submission','submitted_to_amazon','failed') DEFAULT 'pending_submission',
  `payload` text DEFAULT NULL,  -- Original API request payload
  `updated_source` varchar(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Indexes:**
```sql
UNIQUE KEY `awb_index` (`awb`)
KEY `current_status_index` (`current_status`)
KEY `updated_at_index` (`updated_at`)
KEY `mapped_status_index` (`mapped_status`)  -- CRITICAL for terminal status checks
KEY `delivery_partner_awb_index` (`delivery_partner_awb`)
```

**Key Points:**
- ⚠️ **Always use `mapped_status` for terminal status checks**, NOT `current_status`
- `rto_initiated` = 1 means order is in RTO process
- `intransit_on` = Picked Up date
- `delivered_on` = Final delivery date
- `push_status` = Amazon submission status

---

### 2. `order_updates` Table
**Purpose:** Status change history for orders

```sql
CREATE TABLE `order_updates` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `order_id` int(11) NOT NULL,  -- Foreign key to orders.id
  `location` varchar(500) DEFAULT NULL,
  `last_updated_by` varchar(191) DEFAULT NULL,  -- 'Polling', 'Webhook', 'Client'
  `current_status` varchar(191) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `actual_updated_time` timestamp NULL DEFAULT NULL,  -- Event timestamp
  `updated_source` varchar(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Indexes:**
```sql
KEY `consignment_id` (`order_id`)
KEY `updated_at` (`updated_at`)
KEY `current_status` (`current_status`)
```

**Usage:**
- One record per status change
- Used for duplicate detection: `(order_id, current_status, created_at)` must be unique
- `actual_updated_time` = Amazon event timestamp (not DB insert time)

---

### 3. `failed_orders` Table
**Purpose:** Capture failed order attempts when Amazon API fails

```sql
CREATE TABLE `failed_orders` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,

  -- Order Identification
  `awb` varchar(255) DEFAULT NULL COMMENT 'Auto-generated AWB number',
  `order_number` varchar(255) NOT NULL COMMENT 'Order number from Savana',
  `customer_code` varchar(255) NOT NULL COMMENT 'Customer code from Savana',

  -- Customer/Consignee Information
  `consignee_name` varchar(255) DEFAULT NULL,
  `consignee_address` text DEFAULT NULL,
  `consignee_city` varchar(255) DEFAULT NULL,
  `consignee_state` varchar(255) DEFAULT NULL,
  `consignee_pincode` varchar(10) DEFAULT NULL,
  `consignee_contact_number` varchar(20) DEFAULT NULL,
  `consignee_mobile` varchar(20) DEFAULT NULL,

  -- Pickup Location Information
  `pickup_location_name` varchar(255) DEFAULT NULL,
  `pickup_location_contact_number` varchar(20) DEFAULT NULL,
  `pickup_location_address` text DEFAULT NULL,
  `pickup_location_city` varchar(255) DEFAULT NULL,
  `pickup_location_state` varchar(255) DEFAULT NULL,
  `pickup_location_pincode` varchar(10) DEFAULT NULL,

  -- Order Details
  `payment_mode` varchar(50) DEFAULT NULL,
  `cod_amount` decimal(10,2) DEFAULT 0.00,
  `content_description` text DEFAULT NULL,
  `piece` int(11) DEFAULT 1,
  `package_weightkgs` decimal(10,3) DEFAULT NULL,
  `package_length` decimal(10,2) DEFAULT NULL,
  `package_width` decimal(10,2) DEFAULT NULL,
  `package_height` decimal(10,2) DEFAULT NULL,
  `declared_value` decimal(10,2) DEFAULT NULL,
  `hs_code` varchar(255) DEFAULT NULL,
  `gst_total_tax` decimal(10,2) DEFAULT NULL,
  `sku` varchar(255) DEFAULT NULL,
  `qr_code_string` text DEFAULT NULL,

  -- Error Information (CRITICAL)
  `failure_reason` text DEFAULT NULL COMMENT 'Amazon API error message',
  `error_type` varchar(100) DEFAULT NULL COMMENT 'Type of error: API, Database, Network, etc',
  `amazon_request_payload` longtext DEFAULT NULL COMMENT 'Payload sent to Amazon API',
  `amazon_error_response` text DEFAULT NULL COMMENT 'Error response from Amazon API',
  `http_status_code` int(11) DEFAULT NULL COMMENT 'HTTP status code from Amazon API',

  -- Full Request Data
  `client_payload` longtext DEFAULT NULL COMMENT 'Complete payload received from Savana',

  -- Retry Information
  `retry_count` int(11) DEFAULT 0 COMMENT 'Number of retry attempts',
  `last_retry_at` timestamp NULL DEFAULT NULL COMMENT 'Last retry attempt timestamp',
  `retry_status` enum('pending','retrying','failed','abandoned') DEFAULT 'pending',
  `successfully_processed_at` timestamp NULL DEFAULT NULL COMMENT 'When order was successfully processed after retry',
  `processed_order_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'ID from orders table if successfully processed later',

  -- Metadata
  `user_id` bigint(20) UNSIGNED DEFAULT NULL COMMENT 'Customer user ID',
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
COMMENT='Stores failed order attempts for analysis and retry';
```

**Indexes:**
```sql
KEY `idx_order_number` (`order_number`)
KEY `idx_customer_code` (`customer_code`)
KEY `idx_awb` (`awb`)
KEY `idx_retry_status` (`retry_status`)
KEY `idx_created_at` (`created_at`)
KEY `idx_user_id` (`user_id`)
```

---

### 4. `users` Table
**Purpose:** Customers/Clients who use the platform

```sql
CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `name` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL UNIQUE,
  `username` varchar(191) NOT NULL UNIQUE,  -- Client code (SAVANA, HSSAPL, etc.)
  `password` varchar(191) NOT NULL,
  `user_type` int(11) NOT NULL COMMENT '1-Hub, 2-Manager, 3-Supervisor, 4-Branch, 5-Customer, 6-Reverse Customer, 7-Account, 8-HR, 9-Delivery Partner',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `remember_token` varchar(100) DEFAULT NULL,
  `api_key` varchar(50) DEFAULT NULL,  -- API authentication key
  `deleted_at` timestamp NULL DEFAULT NULL,
  `branch` varchar(191) DEFAULT NULL,
  `location` varchar(55) NOT NULL,
  `hub` varchar(191) DEFAULT NULL,
  `parent_hub` text DEFAULT NULL COMMENT 'Separated with |*|',
  `is_pickup_client` tinyint(1) NOT NULL DEFAULT 0,
  `is_aggr` tinyint(1) NOT NULL DEFAULT 0,
  `is_searchable` tinyint(1) NOT NULL DEFAULT 1,
  `app_token` varchar(100) DEFAULT NULL,
  `sup_app_token` varchar(200) DEFAULT NULL,
  `two_factor_code` varchar(255) DEFAULT NULL,
  `two_factor_expires_at` datetime DEFAULT NULL,
  `awb_counter` varchar(11) NOT NULL DEFAULT '0',  -- Auto-increment for AWB generation
  `bank` varchar(191) DEFAULT NULL,
  `ifsc` varchar(191) DEFAULT NULL,
  `account` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Key Fields:**
- `username` = Client code (e.g., "SAVANA", "HSSAPL-MUMBAI")
- `api_key` = Used for API authentication
- `awb_counter` = Counter for auto-generating AWB numbers
- `user_type = 5` = Customer/Client

---

### 5. `status_mappings` Table
**Purpose:** Map delivery partner status codes to internal statuses

```sql
CREATE TABLE `status_mappings` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `partner_name` varchar(191) NOT NULL,      -- 'Amazon', 'Delhivery', etc.
  `partner_status` varchar(191) NOT NULL,    -- Partner's status code
  `internal_status` varchar(191) NOT NULL,   -- Clinship internal status
  `description` varchar(191) DEFAULT NULL,
  `type` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

**Example Data:**
```
partner_name: "Amazon"
partner_status: "PICKEDUP"
internal_status: "Picked Up"
description: "Package picked up from origin"
```

---

### 6. `serviceable_pincodes` Table
**Purpose:** Pincodes where service is available

```sql
CREATE TABLE `serviceable_pincodes` (
  `id` int(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `pincode` varchar(50) DEFAULT NULL,
  `branch` varchar(100) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
```

---

### 7. `webhook_failures` Table
**Purpose:** Track webhook processing failures for monitoring

```sql
CREATE TABLE `webhook_failures` (
  `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `tracking_id` varchar(50) NOT NULL,
  `carrier` varchar(50) NOT NULL,
  `payload` text NOT NULL,
  `error_message` text NOT NULL,
  `error_class` varchar(255) DEFAULT NULL,
  `error_file` varchar(500) DEFAULT NULL,
  `error_line` int(11) DEFAULT NULL,
  `attempts` int(11) NOT NULL DEFAULT 0,
  `retried_at` timestamp NULL DEFAULT NULL,
  `resolved_at` timestamp NULL DEFAULT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

**Indexes:**
```sql
KEY `idx_tracking_id` (`tracking_id`)
KEY `idx_carrier` (`carrier`)
KEY `idx_failed_at` (`failed_at`)
KEY `idx_resolved_at` (`resolved_at`)
```

---

## 📦 Secondary Tables (Supporting Business Logic)

### Legacy/Old System Tables

#### `consignments` Table
**Purpose:** Old forward shipment table (pre-Amazon integration)
- Similar structure to `orders` but for non-Amazon shipments
- Contains fields for bags, DRS, POD codes
- Has `transit_to_hub`, `co_loader_bag_id` fields

#### `consignment_updates` Table
**Purpose:** Status history for consignments table

---

### Reverse Logistics Tables

#### `reverse_consignments` Table
**Purpose:** Return/reverse pickup orders
- Contains merchant details, return reasons
- SKU, brand, category, size, color
- Image uploads support
- Pickup failure tracking

#### `reverse_consignment_updates` Table
**Purpose:** Status history for reverse shipments

---

### Pickup & Delivery Management

#### `pickup_orders` Table
**Purpose:** Pickup requests from clients
- Client and seller details
- Pickup quantity, time
- Manifest and bag tracking
- Check list support

#### `pickup_order_details` Table
**Purpose:** Item-level details for pickup orders

#### `drs` (Delivery Run Sheet) Table
**Purpose:** Delivery boy assignments
- Route planning
- Vehicle details
- Closure tracking

#### `pod` (Proof of Delivery) Table
**Purpose:** Delivery confirmation tracking

#### `prs` (Pickup Run Sheet) Table
**Purpose:** Pickup assignments

#### `forward_prs` Table
**Purpose:** Forward pickup run sheets

---

### Bag & Bag Management

#### `bags` Table
**Purpose:** Bag/shipment batch tracking
- Seal numbers
- Transit status
- Verification status

#### `reverse_bags` Table
**Purpose:** Return shipment bags

#### `rto_bags` Table
**Purpose:** RTO (Return to Origin) bags
- Co-loader tracking
- CD slip management
- AWB list (JSON)

#### `co_loader_bags` Table
**Purpose:** Third-party logistics bags

---

### COD & Remittance

#### `cod_remittances` Table
**Purpose:** COD payment remittance tracking
- Transaction IDs
- Amounts
- Deposit slips
- Remittance dates

#### `dp_cod_remittances` Table
**Purpose:** Delivery partner COD remittances

---

### Pincode & Location Management

#### `branch_pincodes` Table
**Purpose:** Pincode to branch mapping
- State, district info
- Branch codes

#### `dp_pincodes` Table
**Purpose:** Delivery partner pincode coverage

#### `serviceable_pincode_lists` Table
**Purpose:** Extended serviceable pincode list with buckets

#### `state_pincodes` Table
**Purpose:** Pincode to state mapping

#### `city_codes` Table
**Purpose:** Pincode to city code mapping

---

### NDR (Non-Delivery Report) Management

#### `consignment_ndr` Table
**Purpose:** NDR tracking and customer interaction
- NDR instructions
- Next attempt dates
- Customer contact info
- Delivery attempts tracking

#### `ndr_client_updates` Table
**Purpose:** Client-provided NDR updates

---

### Warehouse & Client Management

#### `warehouses` Table
**Purpose:** Client warehouse locations
```sql
CREATE TABLE `warehouses` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `user_id` int(10) UNSIGNED DEFAULT NULL,
  `warehouse_name` varchar(50) DEFAULT NULL,
  `warehouse_address` varchar(500) DEFAULT NULL,
  `warehouse_state` varchar(20) DEFAULT NULL,
  `warehouse_city` varchar(20) DEFAULT NULL,
  `warehouse_pincode` varchar(10) DEFAULT NULL,
  `warehouse_contact` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
```

#### `user_addresses` Table
**Purpose:** Multiple addresses per user
- Mobile, GST info

#### `hk_outlets` Table
**Purpose:** Client outlet locations

---

### Billing & Pricing

#### `client_billing_area` Table
**Purpose:** Client billing zones

#### `client_billing_area_pincodes` Table
**Purpose:** Pincodes in each billing area

#### `client_billing_delivery_charges` Table
**Purpose:** Rate cards per client and area
- Flat rates, weight slabs
- COD remittance charges
- RTO charges
- FSC (Fuel Surcharge)

---

### Driver & Rider Management

#### `drivers` Table
**Purpose:** Delivery personnel
- Mobile, device IDs
- Firebase tokens
- Branch assignment
- Vendor details
- Payout info

#### `riders` Table
**Purpose:** Rider accounts (login credentials)

#### `rider_attendence` Table
**Purpose:** Attendance tracking with GPS

---

### Monitoring & Reporting

#### `stale_order_reports` Table
**Purpose:** Auto-generated stale order reports

#### `inventory_scan` Table
**Purpose:** Inventory scanning records

#### `last_scans` Table
**Purpose:** Last scan location per AWB

#### `audit` Table
**Purpose:** Audit trail

---

### Delivery Partner Integration

#### `delivery_partners` Table
**Purpose:** External delivery partners
- Name, API tokens
- Active status

#### `aggr_delivery_partners` Table
**Purpose:** Aggregator delivery partner list

#### `dp_status_codes` Table
**Purpose:** Delivery partner status code reference

---

### Supporting Tables

#### `client_api_scheduler` Table
**Purpose:** Scheduled API calls queue

#### `client_login_token` Table
**Purpose:** Client authentication tokens

#### `ready_to_pickup` Table
**Purpose:** Orders ready for pickup notification

#### `label_client_infos` Table
**Purpose:** Shipping label metadata

#### `tat` (Turn Around Time) Table
**Purpose:** Delivery TAT by route

#### `pincode_tats` Table
**Purpose:** TAT by pincode

---

## 🔑 Critical Database Conventions

### 1. Status Fields
```
mapped_status    → AUTHORITATIVE (use for terminal checks)
current_status   → Display/DP-specific
mapped_codes     → Internal code
```

### 2. Timestamps
```
created_at            → Record creation
updated_at            → Last DB update
actual_updated_time   → Event timestamp (from API)
```

### 3. RTO Fields
```
rto_initiated = 1     → RTO in progress
rto_initiated_on      → RTO start date
```

### 4. Terminal Statuses
```sql
WHERE mapped_status IN ('Delivered', 'RTO Delivered')
```

### 5. Foreign Keys (No FK Constraints)
```
orders.user_id          → users.id
order_updates.order_id  → orders.id
failed_orders.user_id   → users.id
warehouses.user_id      → users.id
```

⚠️ **Note:** Foreign keys are **NOT enforced** at database level. Managed in application code.

---

## 📊 Table Count Summary

| Category | Count | Tables |
|----------|-------|--------|
| **Core Orders** | 4 | orders, order_updates, failed_orders, status_mappings |
| **Legacy Consignments** | 2 | consignments, consignment_updates |
| **Reverse Logistics** | 3 | reverse_consignments, reverse_consignment_updates, reverse_drs, reverse_por |
| **Pickup Management** | 4 | pickup_orders, pickup_order_details, pickup_order_updates, pickup_pod |
| **Delivery Management** | 4 | drs, pod, prs, forward_prs |
| **Bags** | 4 | bags, reverse_bags, rto_bags, co_loader_bags |
| **Users & Auth** | 5 | users, user_addresses, user_preferences, riders, employees |
| **Pincode/Location** | 8 | serviceable_pincodes, branch_pincodes, dp_pincodes, state_pincodes, city_codes, etc. |
| **Billing** | 3 | client_billing_area, client_billing_area_pincodes, client_billing_delivery_charges |
| **COD** | 3 | cod_remittances, dp_cod_remittances, cod_trackings |
| **NDR** | 2 | consignment_ndr, ndr_client_updates |
| **Monitoring** | 5 | webhook_failures, stale_order_reports, inventory_scan, last_scans, audit |
| **Delivery Partners** | 4 | delivery_partners, aggr_delivery_partners, dp_status_codes, drivers |
| **Supporting** | 20+ | warehouses, client_api_scheduler, ready_to_pickup, tat, branches, etc. |
| **OAuth** | 5 | oauth_* tables |
| **Misc** | 10+ | sessions, migrations, password_resets, comments, locations, etc. |
| **TOTAL** | **~100** | Complete database |

---

## 🎯 Key Insights

### Database Design Characteristics:

1. **No Foreign Key Constraints** - All relationships managed in application code
2. **Mixed Engines** - InnoDB (transactional) and MyISAM (legacy)
3. **Minimal Migrations** - Only 3 migration records, rest created via SQL
4. **Timestamp Patterns** - Mix of `created_at`/`updated_at` and custom timestamp fields
5. **String-based IDs** - Many tables use varchar for IDs/codes instead of integers
6. **Indexing** - Good indexes on frequently queried fields (awb, status, updated_at)
7. **Text Fields** - Liberal use of `text`/`longtext` for JSON/flexible data
8. **Enum Usage** - Limited (push_status, retry_status)

### Performance Considerations:

✅ **Well-Indexed:**
- `orders.awb` (unique)
- `orders.delivery_partner_awb`
- `orders.mapped_status`
- `order_updates.order_id`

⚠️ **Potential Improvements:**
- Consider composite indexes for common query patterns
- Normalize some varchar fields to foreign keys
- Add timestamps to legacy tables

---

## 📝 Usage Notes

### Querying Orders:
```sql
-- Get active orders
SELECT * FROM orders
WHERE mapped_status NOT IN ('Delivered', 'RTO Delivered')
  AND delivery_partner = 'Amazon Shipping';

-- Get order history
SELECT * FROM order_updates
WHERE order_id = 12345
ORDER BY actual_updated_time DESC;

-- Get failed orders
SELECT * FROM failed_orders
WHERE retry_status = 'pending'
  AND customer_code = 'SAVANA';
```

### User Lookup:
```sql
-- Find customer by code
SELECT * FROM users
WHERE username = 'SAVANA'
  AND user_type = 5
  AND is_active = 1;
```

### Status Mapping:
```sql
-- Get internal status
SELECT internal_status FROM status_mappings
WHERE partner_name = 'Amazon'
  AND partner_status = 'PICKEDUP';
```

---

**Generated:** October 16, 2025
**Source:** Production database export
**Maintainer:** Development Team
