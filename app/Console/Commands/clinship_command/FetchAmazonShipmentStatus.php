<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate; // Make sure to import the OrderUpdate model
use App\Services\StatusMapper;
use App\Services\ApiErrorAlertService;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use DB;
use Mail;

class FetchAmazonShipmentStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:track-shipments {awb?* : Optional AWB numbers to track (if not provided, tracks all non-terminal orders)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Fetch shipment status updates from the Amazon Tracking API for all in-transit orders.';

    /**
     * The Guzzle HTTP client instance.
     *
     * @var \GuzzleHttp\Client
     */
    protected $client;

    /**
     * The status mapping service.
     *
     * @var \App\Services\StatusMapper
     */
    protected $statusMapper;

    /**
     * Current access token for Amazon API
     *
     * @var string|null
     */
    protected $accessToken = null;

    /**
     * Token expiry timestamp for proactive refresh
     *
     * @var int|null
     */
    protected $tokenExpiresAt = null;

    /**
     * Maximum number of retries for token refresh
     *
     * @var int
     */
    protected $maxTokenRetries = 3;

    /**
     * Token refresh buffer time in minutes (refresh before actual expiry)
     *
     * @var int
     */
    protected $tokenRefreshBuffer = 5;

    /**
     * Maximum number of retries for rate limiting
     *
     * @var int
     */
    protected $maxRateLimitRetries = 5;

    /**
     * Rate limiting: minimum time between API calls (in milliseconds)
     *
     * @var int
     */
    protected $apiCallDelay = 200; // 200ms = 5 requests per second

    /**
     * Last API call timestamp to enforce rate limiting
     *
     * @var float|null
     */
    protected $lastApiCallTime = null;

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
        $this->client = new Client([
            'timeout' => 30,
            'verify' => env('APP_ENV') === 'production' ? true : false
        ]);
        $this->statusMapper = new StatusMapper();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $executionStartTime = microtime(true);
        $syncedCount = 0;
        $awbNumbers = $this->argument('awb');

        // =====================================================================
        // CRITICAL: File-based locking to prevent overlapping executions
        // =====================================================================
        $lockFile = storage_path('app/locks/amazon_tracking.lock');
        $lockDir = dirname($lockFile);
        
        // Create locks directory if it doesn't exist
        if (!is_dir($lockDir)) {
            mkdir($lockDir, 0755, true);
        }
        
        // Check if lock file exists and if the process is still running
        if (file_exists($lockFile)) {
            $lockContent = file_get_contents($lockFile);
            $lockData = json_decode($lockContent, true);
            
            if ($lockData && isset($lockData['pid'], $lockData['started_at'])) {
                $lockPid = $lockData['pid'];
                $lockStartTime = $lockData['started_at'];
                $lockAge = time() - $lockStartTime;
                
                // Check if the process is still running (cross-platform)
                $isRunning = false;
                if (function_exists('posix_kill')) {
                    // Unix/Linux/Mac
                    $isRunning = posix_kill($lockPid, 0);
                } else {
                    // Windows - use tasklist command
                    $output = shell_exec("tasklist /FI \"PID eq $lockPid\" 2>NUL");
                    $isRunning = (strpos($output, (string)$lockPid) !== false);
                }
                
                if ($isRunning && $lockAge < 3600) { // If process is running and lock is less than 1 hour old
                    $this->error('[TRACKING] ❌ OVERLAP PREVENTION: Another instance is already running (PID: ' . $lockPid . ')');
                    $this->error('[TRACKING] ❌ Lock file: ' . $lockFile);
                    $this->error('[TRACKING] ❌ Started at: ' . date('Y-m-d H:i:s', $lockStartTime) . ' (running for ' . round($lockAge/60, 1) . ' minutes)');
                    $this->error('[TRACKING] ❌ Exiting to prevent overlap...');
                    return 1; // Exit with error code
                } else {
                    // Process is not running or lock is too old, remove stale lock
                    if (!$isRunning) {
                        $this->warn('[TRACKING] ⚠ Found stale lock file (process ' . $lockPid . ' not running). Removing...');
                    } else {
                        $this->warn('[TRACKING] ⚠ Found old lock file (age: ' . round($lockAge/60, 1) . ' minutes). Removing...');
                    }
                    unlink($lockFile);
                }
            } else {
                // Invalid lock file, remove it
                $this->warn('[TRACKING] ⚠ Found invalid lock file. Removing...');
                unlink($lockFile);
            }
        }
        
        // Create new lock file
        $currentPid = getmypid();
        $lockData = [
            'pid' => $currentPid,
            'started_at' => time(),
            'command' => 'amazon:track-shipments',
            'awb_filter' => !empty($awbNumbers) ? implode(',', $awbNumbers) : 'all'
        ];
        
        file_put_contents($lockFile, json_encode($lockData, JSON_PRETTY_PRINT));
        $this->info('[TRACKING] ✓ Lock acquired (PID: ' . $currentPid . ', Lock: ' . $lockFile . ')');
        
        // Register shutdown function to clean up lock file
        register_shutdown_function(function() use ($lockFile, $currentPid) {
            if (file_exists($lockFile)) {
                $lockContent = file_get_contents($lockFile);
                $lockData = json_decode($lockContent, true);
                
                // Only remove if this is our lock file
                if ($lockData && isset($lockData['pid']) && $lockData['pid'] == $currentPid) {
                    unlink($lockFile);
                }
            }
        });

        // Log execution start with separator
        $this->info('');
        $this->info('');
        $this->info('################################################################################');
        if (!empty($awbNumbers)) {
            $this->info('[TRACKING] NEW POLLING EXECUTION STARTED - Specific AWBs: ' . implode(', ', $awbNumbers));
            $this->info('[TRACKING] Starting to fetch Amazon shipment statuses for specific AWBs...');
        } else {
            $this->info('[TRACKING] NEW POLLING EXECUTION STARTED');
            $this->info('[TRACKING] Starting to fetch Amazon shipment statuses...');
        }
        $this->info('################################################################################');

        $finalStatuses = ['Delivered', 'RTO Delivered'];

        // Build query based on whether specific AWBs are provided
        if (!empty($awbNumbers)) {
            $ordersToTrack = $this->executeWithDatabaseResilience(function() use ($awbNumbers) {
                return Order::where('delivery_partner', 'Amazon Shipping')
                    ->whereIn('delivery_partner_awb', $awbNumbers)
                    ->whereNotNull('delivery_partner_awb')
                    ->get();
            });
            $this->info("[TRACKING] Filtering by " . count($awbNumbers) . " specific AWB numbers (all time)");
        } else {
            $ordersToTrack = $this->executeWithDatabaseResilience(function() use ($finalStatuses) {
                return Order::where('delivery_partner', 'Amazon Shipping')
                    ->whereNotIn('current_status', $finalStatuses)
                    ->whereNotIn('mapped_status', $finalStatuses) // Double check terminal status
                    ->whereNotNull('delivery_partner_awb')
                    ->get();
            });
            $this->info("[TRACKING] Querying all Amazon orders, excluding terminal statuses");
        }

        if ($ordersToTrack->isEmpty()) {
            $this->info('[TRACKING] No orders to track (excluding terminal statuses).');
            $this->info('[TRACKING] EXECUTION ENDED - No orders found within scope');
            $this->info('[TRACKING] Search criteria: Amazon Shipping orders, non-terminal status');
            $this->info('################################################################################');
            return;
        }

        $totalCount = $ordersToTrack->count();
        $this->info("[TRACKING] Found {$totalCount} orders to track (all time, excluding terminal statuses)");
        
        // Log all delivery_partner_awb numbers for comprehensive tracking
        $this->info("[TRACKING] ========================================");
        $this->info("[TRACKING] ALL DELIVERY PARTNER AWBs TO PROCESS:");
        $this->info("[TRACKING] ========================================");
        foreach ($ordersToTrack as $index => $order) {
            $this->info("[TRACKING] " . ($index + 1) . "/{$totalCount}: AWB={$order->delivery_partner_awb} | Order ID={$order->id} | Status={$order->mapped_status} | Created={$order->created_at}");
        }
        $this->info("[TRACKING] ========================================");
        
        $this->info("[TRACKING] Processing {$totalCount} orders...");

        // Initialize counters for comprehensive tracking
        $processedCount = 0;
        $successfullyUpdatedCount = 0;
        $skippedTerminalCount = 0;
        $skippedNoNewDataCount = 0;
        $apiErrorCount = 0;
        $exceptionCount = 0;

        // Arrays to track AWBs for detailed logging
        $processedAWBs = [];
        $successfullyUpdatedAWBs = [];
        $skippedTerminalAWBs = [];
        $skippedNoNewDataAWBs = [];
        $apiErrorAWBs = [];
        $exceptionAWBs = [];
        $statusChanges = []; // Track status changes for summary

        // Process orders in batches to reduce memory usage and database load
        $batchSize = 50; // Process 50 orders at a time
        $orderBatches = $ordersToTrack->chunk($batchSize);
        $currentBatch = 0;
        
        $this->info("[TRACKING] Processing in batches of {$batchSize} orders. Total batches: " . $orderBatches->count());

        try {
            // Initialize write-through token management
            $this->info("[TRACKING] Initializing write-through token management...");
            $this->logTokenStatus();
            
            $accessToken = $this->ensureValidToken();
            $this->info("[TRACKING] ✓ Write-through token management initialized successfully");
            $this->logTokenStatus();

            foreach ($orderBatches as $batchIndex => $orderBatch) {
                $currentBatch++;
                $this->info("[TRACKING] ═══════════════════════════════════════════════════════════════");
                $this->info("[TRACKING] Processing Batch {$currentBatch}/{$orderBatches->count()} ({$orderBatch->count()} orders)");
                $this->info("[TRACKING] ═══════════════════════════════════════════════════════════════");
                
                // Proactive token health check before each batch
                try {
                    $this->ensureValidToken();
                    $remainingTime = $this->tokenExpiresAt ? round(($this->tokenExpiresAt - time()) / 60, 1) : 'Unknown';
                    $this->info("[TRACKING] ✓ Token health check passed. Remaining validity: {$remainingTime} minutes");
                } catch (\Exception $tokenException) {
                    $this->error("[TRACKING] ✗ Token health check failed for batch {$currentBatch}: " . $tokenException->getMessage());
                    $this->error("[TRACKING] Attempting to continue with emergency token refresh...");
                }
                
                // Add small delay between batches to prevent overwhelming the API
                if ($batchIndex > 0) {
                    $this->info("[TRACKING] Batch delay: 2 seconds before processing next batch...");
                    sleep(2);
                }

                foreach ($orderBatch as $orderIndex => $order) {
                $processedCount++;
                

                $terminalStatuses = ['Delivered', 'RTO Delivered'];
                if (in_array($order->mapped_status, $terminalStatuses) || in_array($order->current_status, $terminalStatuses)) {
                    $skippedTerminalCount++;
                    $skippedTerminalAWBs[] = [
                        'awb' => $order->delivery_partner_awb,
                        'current_status' => $order->current_status,
                        'mapped_status' => $order->mapped_status,
                        'delivered_on' => $order->delivered_on
                    ];
            
                    $this->info("[TRACKING] SKIPPED_TERMINAL - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Status: {$order->mapped_status}"); // Explicit skip logging
                    continue;
                }

            
                $wasOrderUpdated = false;
                try {
                     
                    $apiStartTime = microtime(true);
                    
                    // Use new robust API call method with retry logic
                    $apiResponse = $this->makeRobustApiCall($order->delivery_partner_awb);
                    
                    if (!$apiResponse) {
                        $apiErrorCount++;
                        $apiErrorAWBs[] = [
                            'awb' => $order->delivery_partner_awb,
                            'current_status' => $order->current_status,
                            'mapped_status' => $order->mapped_status,
                            'error' => "API call failed after all retries",
                            'response_snippet' => 'N/A'
                        ];
                        $this->error("[TRACKING] API_ERROR - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - All retry attempts failed");
                        continue;
                    }

                    $apiDuration = round((microtime(true) - $apiStartTime) * 1000, 2);
                    $responseBody = $apiResponse['response_body'];
                    $statusCode = $apiResponse['status_code'];

                    $this->info("[TRACKING] Amazon API Response: DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} | ResponseBody: {$responseBody}");

                    if ($statusCode !== 200) {
                        $apiErrorCount++;
                        $apiErrorAWBs[] = [
                            'awb' => $order->delivery_partner_awb,
                            'current_status' => $order->current_status,
                            'mapped_status' => $order->mapped_status,
                            'error' => "API returned status {$statusCode}",
                            'response_snippet' => substr($responseBody, 0, 200)
                        ];
                        
                        $this->error("[TRACKING] API_ERROR - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - HTTP Status: {$statusCode}"); // Explicit API error logging
                        $this->error("[TRACKING] Response body: " . substr($responseBody, 0, 500));
                        continue;
                    }

                    $data = json_decode($responseBody, true);
                    if (json_last_error() !== JSON_ERROR_NONE) {
                        $apiErrorCount++;
                        $apiErrorAWBs[] = [
                            'awb' => $order->delivery_partner_awb,
                            'current_status' => $order->current_status,
                            'mapped_status' => $order->mapped_status,
                            'error' => "JSON parse error: " . json_last_error_msg(),
                            'response_snippet' => substr($responseBody, 0, 200)
                        ];
                        $this->error("[TRACKING] ✗ Failed to parse Amazon API response as JSON for AWB {$order->delivery_partner_awb}: " . json_last_error_msg());
                        $this->error("[TRACKING] Response body: " . substr($responseBody, 0, 500));
                        continue;
                    }

                    $eventHistory = $data['payload']['eventHistory'] ?? [];

                    if (empty($eventHistory)) {
                        $skippedNoNewDataCount++;
                        $skippedNoNewDataAWBs[] = [
                            'awb' => $order->delivery_partner_awb,
                            'current_status' => $order->current_status,
                            'mapped_status' => $order->mapped_status,
                            'reason' => 'No event history found in API response'
                        ];

                        $this->info("[TRACKING] SKIPPED_NO_DATA - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Reason: No event history"); // Explicit no-data logging
                        continue;
                    }

                    $this->info("[TRACKING] ✓ Found " . count($eventHistory) . " events for AWB: {$order->delivery_partner_awb}");

                    // Log event summary for debugging
                    foreach ($eventHistory as $index => $event) {
                        $eventCode = $event['eventCode'] ?? 'UNKNOWN';
                        $eventTime = $event['eventTime'] ?? 'UNKNOWN';
                        $shipmentType = $event['shipmentType'] ?? 'UNKNOWN';
                        $this->info("[TRACKING]   Event #{$index}: {$eventCode} | {$eventTime} | Type: {$shipmentType}");
                    }

                    // Check if latest event is already in database (no new scans)
                    $latestEvent = end($eventHistory);
                    reset($eventHistory); // Reset array pointer after using end()

                    $latestAmazonStatus = $latestEvent['eventCode'] ?? null;
                    $latestEventTime = null;

                    if ($latestAmazonStatus) {
                        try {
                            $latestEventTime = Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata');
                            $this->info("[TRACKING] Latest event: {$latestAmazonStatus} at {$latestEventTime->format('Y-m-d H:i:s')}");
                        } catch (\Exception $e) {
                            $this->error("[TRACKING] ✗ Invalid eventTime format for latest event of AWB {$order->delivery_partner_awb}: " . ($latestEvent['eventTime'] ?? 'null'));
                            $this->error("[TRACKING] Parse error: " . $e->getMessage());
                        }
                    } else {
                        $this->warn("[TRACKING] ⚠ Latest event missing eventCode for AWB {$order->delivery_partner_awb}");
                    }

                    if ($latestAmazonStatus && $latestEventTime) {
                        // Get mapped status for latest event
                        $latestMappedStatus = $this->statusMapper->getInternalStatus('Amazon', $latestAmazonStatus);
                        $latestInternalStatus = $latestMappedStatus ? $latestMappedStatus->internal_status : null;

                        if (!$latestInternalStatus) {
                            $this->warn("[TRACKING] ⚠ No mapping found for Amazon status '{$latestAmazonStatus}' for AWB {$order->delivery_partner_awb}");
                            $this->warn("[TRACKING]   → This event will be mapped using intelligent fallback");
                            $latestInternalStatus = $this->getIntelligentFallbackStatus($latestAmazonStatus);
                        } else {
                            $this->info("[TRACKING] Latest Amazon status '{$latestAmazonStatus}' maps to internal status: '{$latestInternalStatus}'");
                        }

                        if ($latestInternalStatus) {
                            // Apply RTO prefix if needed for comparison
                            $latestStatusForComparison = $latestInternalStatus;
                            if ($order->rto_initiated == 1 && $latestInternalStatus !== 'RTO Initiated') {
                                $latestStatusForComparison = 'RTO ' . $latestInternalStatus;
                                $this->info("[TRACKING] Applied RTO prefix for comparison: '{$latestStatusForComparison}'");
                            }

                            // CRITICAL: Compare database updated_at with latest API event time
                            // If API event time is newer than database updated_at, we should process it
                            $dbUpdatedAt = Carbon::parse($order->updated_at);
                            $latestEventTimeCarbon = $latestEventTime;


                            // Check if API event is newer than database timestamp
                            if ($latestEventTimeCarbon->greaterThan($dbUpdatedAt)) {
                                $this->info("[TRACKING] ✓ NEW DATA DETECTED: API event is newer than database record");
                                $this->info("[TRACKING]   → API event time ({$latestEventTimeCarbon->format('Y-m-d H:i:s')}) > DB time ({$dbUpdatedAt->format('Y-m-d H:i:s')})");
                    
                            } elseif ($latestEventTimeCarbon->equalTo($dbUpdatedAt)) {
                                // Same timestamp - check status difference
                                if ($order->mapped_status === $latestStatusForComparison) {
                                    $skippedNoNewDataCount++;
                                    $skippedNoNewDataAWBs[] = [
                                        'awb' => $order->delivery_partner_awb,
                                        'current_status' => $order->current_status,
                                        'mapped_status' => $order->mapped_status,
                                        'reason' => 'Same timestamp and status'
                                    ];
                
                                    continue;
                                } else {
                                    $this->info("[TRACKING] ✓ STATUS CHANGE DETECTED: Same timestamp but different status");
                                    $this->info("[TRACKING]   → DB Status: '{$order->mapped_status}' → API Status: '{$latestStatusForComparison}'");
                                    $this->info("[TRACKING]   → Proceeding with event processing...");
                                }
                            } else {
                                $skippedNoNewDataCount++;
                                $skippedNoNewDataAWBs[] = [
                                    'awb' => $order->delivery_partner_awb,
                                    'current_status' => $order->current_status,
                                    'mapped_status' => $order->mapped_status,
                                    'reason' => 'API event older than database record'
                                ];
                                continue;
                            }
                        }
                    }

                    // Process events chronologically to track RTO state changes
                    $previousShipmentType = 'FORWARD'; // Shipments always start as FORWARD
                    $currentRtoState = $order->rto_initiated ?? 0;
                    $ndrAttemptData = ['attempt_count' => 0]; // Initialize counter for tracking all attempts
                    $pickedUpEventDate = null; // Track Picked Up event date


                    // PRE-SCAN: Check if 'Picked Up' exists in eventHistory and capture its date
                    $hasPickedUpInHistory = false;
                    $pickedUpEventTime = null;
                    if (!empty($eventHistory)) {
                        $this->info("[TRACKING] PRE-SCAN: Looking for 'Picked Up' event in history...");
                        foreach ($eventHistory as $event) {
                            $mappedStatus = $this->statusMapper->getInternalStatus('Amazon', $event['eventCode']);
                            if ($mappedStatus && $mappedStatus->internal_status === 'Picked Up') {
                                $hasPickedUpInHistory = true;
                                $pickedUpEventTime = $event['eventTime'];
                                // Also capture the date if not already captured
                                if (empty($pickedUpEventDate) && empty($order->intransit_on)) {
                                    $pickedUpEventDate = Carbon::parse($event['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d');
                                    $this->info("[TRACKING] PRE-SCAN: ✓ Captured Picked Up date for AWB {$order->delivery_partner_awb}: {$pickedUpEventDate}");
                                }
                                break; // Only need to find the first Picked Up
                            }
                        }
                        if (!$hasPickedUpInHistory) {
                            $this->info("[TRACKING] PRE-SCAN: No 'Picked Up' event found in history for AWB {$order->delivery_partner_awb}");
                        }
                    }

                    if (!empty($eventHistory)) {
                        // Process each event in chronological order
                        $this->info("[TRACKING] Processing " . count($eventHistory) . " events chronologically...");
                        
                        foreach ($eventHistory as $eventIndex => $event) {
                            $currentShipmentType = $event['shipmentType'] ?? 'FORWARD';
                            $eventCode = $event['eventCode'] ?? 'UNKNOWN';
                            $eventTime = $event['eventTime'] ?? 'UNKNOWN';

                            $this->info("[TRACKING] Event #{$eventIndex}: {$eventCode} | ShipmentType: {$currentShipmentType} | Time: {$eventTime}");

                            // Debug logging for shipment type tracking
                            if ($currentShipmentType !== $previousShipmentType) {
                                $this->info("[TRACKING] ⚠ SHIPMENT TYPE CHANGE detected for AWB {$order->delivery_partner_awb}:");
                                $this->info("[TRACKING]   → Previous: {$previousShipmentType} | Current: {$currentShipmentType}");
                                $this->info("[TRACKING]   → Event: {$eventCode} | Current RTO State: {$currentRtoState}");

                                // CRITICAL: Skip RTO updates if order has reached terminal status
                                // Use mapped_status (authoritative field) NOT current_status
                                $terminalStatuses = ['Delivered', 'RTO Delivered'];
                                if (!in_array($order->mapped_status, $terminalStatuses)) {
                                    if ($currentShipmentType === 'RETURNS' && $currentRtoState !== 1) {
                                        $currentRtoState = 1;
                                        $rtoInitiatedDate = Carbon::parse($event['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d');
                                        
                                        $this->info("[TRACKING] ► Setting RTO flag for AWB {$order->delivery_partner_awb}:");
                                        $this->info("[TRACKING]   → RTO Initiated: 0 → 1");
                                        $this->info("[TRACKING]   → RTO Date: {$rtoInitiatedDate}");
                                        $this->info("[TRACKING]   → Trigger Event: {$eventCode}");
                                        
                                        try {
                                            $updateResult = $order->update([
                                                'rto_initiated' => 1,
                                                'rto_initiated_on' => $rtoInitiatedDate
                                            ]);
                                            
                                            if ($updateResult) {
                                                $this->info("[TRACKING] ✓ Successfully set RTO flag for AWB {$order->delivery_partner_awb}");
                                                $order->refresh(); // Reload from database
                                            } else {
                                                $this->error("[TRACKING] ✗ Failed to set RTO flag for AWB {$order->delivery_partner_awb} - Database update returned false");
                                            }
                                        } catch (\Exception $e) {
                                            $this->error("[TRACKING] ✗ Exception setting RTO flag for AWB {$order->delivery_partner_awb}: " . $e->getMessage());
                                        }
                                    } elseif ($currentShipmentType === 'RETURNS' && $currentRtoState === 1) {
                                        $this->info("[TRACKING] ○ RTO flag already set for AWB {$order->delivery_partner_awb}, no update needed");
                                    } elseif ($currentShipmentType === 'FORWARD') {
                                        $this->info("[TRACKING] ○ ShipmentType is FORWARD for AWB {$order->delivery_partner_awb}, RTO state unchanged");
                                    }
                                } else {
                                    $this->info("[TRACKING] ⊘ Skipping RTO update for AWB {$order->delivery_partner_awb} - Order has terminal status: {$order->mapped_status}. No further updates allowed.");
                                    $this->info("[TRACKING]   → Terminal statuses should never be modified");
                                }
                            } else {
                                $this->info("[TRACKING] ○ No shipment type change for event #{$eventIndex} (remains {$currentShipmentType})");
                            }

                            // Update previous shipment type for next iteration
                            $previousShipmentType = $currentShipmentType;

                            // Process the event (RTO prefix will be applied based on current rto_initiated state)
                            if (strtolower(trim($event['eventCode'])) != 'readyforreceive') {
                                $this->info("[TRACKING] ► Processing individual event: {$eventCode}");
                                
                                $eventProcessResult = $this->processShipmentEvent($order, $event, $ndrAttemptData, $hasPickedUpInHistory, $pickedUpEventTime, $statusChanges);
                                
                                if ($eventProcessResult) {
                                    $wasOrderUpdated = true;
                                    $this->info("[TRACKING] ✓ Event {$eventCode} processed successfully for AWB {$order->delivery_partner_awb}");
                                } else {
                                    $this->info("[TRACKING] ○ Event {$eventCode} skipped for AWB {$order->delivery_partner_awb} (duplicate, invalid transition, or terminal status)");
                                }
                            } else {
                                $this->info("[TRACKING] ⊘ Skipping 'readyforreceive' event as per business logic");
                            }
                        }

                        $this->info("[TRACKING] Completed processing all events for AWB {$order->delivery_partner_awb}");

                        // After processing all events, update the main order with the latest status
                        $latestEvent = end($eventHistory);
                        $this->info("[TRACKING] ► Updating main order status with latest event data...");
                        
                        $mainOrderUpdateResult = $this->updateMainOrderStatus($order, $latestEvent, $ndrAttemptData, $pickedUpEventDate);
                        
                        if ($mainOrderUpdateResult) {
                            $wasOrderUpdated = true;
                            $this->info("[TRACKING] ✓ Main order status updated successfully for AWB {$order->delivery_partner_awb}");
                        } else {
                            $this->info("[TRACKING] ○ Main order status update skipped for AWB {$order->delivery_partner_awb} (no changes needed or validation failed)");
                        }
                    } else {
                        $this->warn("[TRACKING] ⚠ Event history is empty for AWB {$order->delivery_partner_awb} - this should not happen");
                    }

                } catch (\Exception $e) {
                    $exceptionCount++;
                    $exceptionAWBs[] = [
                        'awb' => $order->delivery_partner_awb,
                        'current_status' => $order->current_status,
                        'mapped_status' => $order->mapped_status,
                        'error' => $e->getMessage(),
                        'type' => get_class($e)
                    ];
                    $this->error("[TRACKING] ✗ EXCEPTION while processing AWB {$order->delivery_partner_awb}: " . $e->getMessage());
                    $this->error("[TRACKING] EXCEPTION - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Error: " . $e->getMessage()); // Explicit error logging
                    $this->error("[TRACKING]   → Exception Type: " . get_class($e));
                    $this->error("[TRACKING]   → File: " . $e->getFile() . " Line: " . $e->getLine());
                    
                    continue;
                }

                if ($wasOrderUpdated) {
                    $successfullyUpdatedCount++;
                    $order->refresh(); // Get updated status from database
                    $successfullyUpdatedAWBs[] = [
                        'awb' => $order->delivery_partner_awb,
                        'previous_status' => $order->current_status, // This is now the new status after update
                        'new_status' => $order->mapped_status,
                        'updated_at' => $order->updated_at
                    ];
                    $this->info("[TRACKING] ✓ AWB {$order->delivery_partner_awb} processed and updated successfully");
                    $this->info("[TRACKING] SUCCESS - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Status updated to: {$order->mapped_status}"); // Explicit success logging
                } else {
                    $this->info("[TRACKING] ○ AWB {$order->delivery_partner_awb} processed but no updates needed");
                    $this->info("[TRACKING] NO_UPDATE - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Status remains: {$order->mapped_status}"); // Explicit no-update logging
                }

                // Add to processed list regardless
                $processedAWBs[] = [
                    'awb' => $order->delivery_partner_awb,
                    'current_status' => $order->current_status,
                    'mapped_status' => $order->mapped_status,
                    'was_updated' => $wasOrderUpdated
                ];
                
                // Log comprehensive AWB processing result
                $this->info("[TRACKING] PROCESSED - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} | Order ID: {$order->id} | Updated: " . ($wasOrderUpdated ? 'YES' : 'NO') . " | Final Status: {$order->mapped_status}");
                }
                
                // Log batch completion with memory usage
                $memoryUsage = round(memory_get_usage(true) / 1024 / 1024, 2);
                $peakMemory = round(memory_get_peak_usage(true) / 1024 / 1024, 2);
                $this->info("[TRACKING] ✓ Batch {$currentBatch} completed. Progress: {$processedCount}/{$totalCount} orders processed");
                $this->info("[TRACKING] Memory Usage: {$memoryUsage}MB | Peak: {$peakMemory}MB");
                
                // Ensure database connection is still alive after batch
                $this->ensureDatabaseConnection();
                
                // Force garbage collection after each batch to prevent memory leaks
                if (function_exists('gc_collect_cycles')) {
                    gc_collect_cycles();
                }
            }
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
            $this->logExecutionSummary($executionStartTime, $totalCount, $processedCount, $successfullyUpdatedCount, $skippedTerminalCount, $skippedNoNewDataCount, $apiErrorCount, $exceptionCount, false, $processedAWBs, $successfullyUpdatedAWBs, $skippedTerminalAWBs, $skippedNoNewDataAWBs, $apiErrorAWBs, $exceptionAWBs, $statusChanges);
            
            // Cleanup lock file on error
            $this->cleanupLockFile();
            
            return 1; // Exit with error code
        }

        // Log successful completion
        $this->logExecutionSummary($executionStartTime, $totalCount, $processedCount, $successfullyUpdatedCount, $skippedTerminalCount, $skippedNoNewDataCount, $apiErrorCount, $exceptionCount, true, $processedAWBs, $successfullyUpdatedAWBs, $skippedTerminalAWBs, $skippedNoNewDataAWBs, $apiErrorAWBs, $exceptionAWBs, $statusChanges);
        
        // Final comprehensive AWB summary
        $this->info('################################################################################');
        $this->info('[TRACKING] FINAL AWB SUMMARY - ALL DELIVERY_PARTNER_AWBs PROCESSED:');
        $this->info('################################################################################');
        if (!empty($processedAWBs)) {
            foreach ($processedAWBs as $index => $awb) {
                $status = $awb['was_updated'] ? 'UPDATED' : 'NO_CHANGE';
                $this->info("[TRACKING] " . ($index + 1) . "/{$totalCount}: AWB={$awb['awb']} | Status={$awb['mapped_status']} | Result={$status}");
            }
        }
        $this->info('################################################################################');
        
        $this->info("✓ Amazon tracking sync completed successfully!");
        $this->info("Total: {$totalCount} | Processed: {$processedCount} | Updated: {$successfullyUpdatedCount}");
        $this->info("Skipped Terminal: {$skippedTerminalCount} | Skipped No New Data: {$skippedNoNewDataCount}");
        $this->info("API Errors: {$apiErrorCount} | Exceptions: {$exceptionCount}");
        
        // Cleanup token resources
        $this->cleanupTokenResources();
        
        // Cleanup lock file on successful completion
        $this->cleanupLockFile();
        
        return 0; // Success
    }

    /**
     * Send comprehensive execution summary via email for monitoring and debugging
     */
    private function logExecutionSummary($startTime, $totalCount, $processedCount, $successfullyUpdatedCount, $skippedTerminalCount, $skippedNoNewDataCount, $apiErrorCount, $exceptionCount, $completedSuccessfully, $processedAWBs = [], $successfullyUpdatedAWBs = [], $skippedTerminalAWBs = [], $skippedNoNewDataAWBs = [], $apiErrorAWBs = [], $exceptionAWBs = [], $statusChanges = [])
    {
        $endTime = microtime(true);
        $executionTime = round($endTime - $startTime, 2);
        $now = Carbon::now();
        
        // Calculate success rates
        $processedRate = $totalCount > 0 ? round(($processedCount / $totalCount) * 100, 1) : 0;
        $updateRate = $processedCount > 0 ? round(($successfullyUpdatedCount / $processedCount) * 100, 1) : 0;
        $errorRate = $processedCount > 0 ? round((($apiErrorCount + $exceptionCount) / $processedCount) * 100, 1) : 0;
        
        // Performance metrics
        $avgTimePerOrder = $processedCount > 0 ? round($executionTime / $processedCount, 3) : 0;
        $ordersPerSecond = $executionTime > 0 ? round($processedCount / $executionTime, 2) : 0;
        
        // Current status distribution
        $statusDistribution = [];
        $statusDistributionPercentages = [];
        if (!empty($processedAWBs)) {
            foreach ($processedAWBs as $awb) {
                $status = $awb['mapped_status'];
                if (!isset($statusDistribution[$status])) {
                    $statusDistribution[$status] = 0;
                }
                $statusDistribution[$status]++;
            }
            
            arsort($statusDistribution); // Sort by count descending
            
            foreach ($statusDistribution as $status => $count) {
                $statusDistributionPercentages[$status] = round(($count / count($processedAWBs)) * 100, 1);
            }
        }
        
        // Calculate comprehensive status change analytics
        $statusChangeAnalytics = $this->calculateStatusChangeAnalytics($statusChanges, $successfullyUpdatedAWBs);
        $totalStatusChanges = $statusChangeAnalytics['total_status_changes'];
        $statusChangeBreakdown = $statusChangeAnalytics['status_change_breakdown'];
        $statusChangeDetails = $statusChangeAnalytics['status_change_details'];
        $mostCommonStatusChanges = $statusChangeAnalytics['most_common_status_changes'];
        $criticalStatusChanges = $statusChangeAnalytics['critical_status_changes'];
        $rtoStatusChanges = $statusChangeAnalytics['rto_status_changes'];
        
        // Calculate comprehensive data breakdown to ensure total count accountability
        $totalFetched = $totalCount; // Total orders fetched from database
        $totalProcessed = $processedCount; // Orders that went through processing logic
        $totalSkipped = $skippedTerminalCount + $skippedNoNewDataCount; // Orders skipped (terminal + no new data)
        $totalFailed = $apiErrorCount + $exceptionCount; // Orders that failed to process
        $totalSuccessful = $successfullyUpdatedCount; // Orders successfully updated
        $totalNoChanges = $totalProcessed - $totalSuccessful - $totalFailed; // Processed but no updates needed
        
        // Validation: Ensure counts add up correctly
        $accountedFor = $totalSkipped + $totalProcessed;
        $processingBreakdown = $totalSuccessful + $totalNoChanges + $totalFailed;
        
        $this->info("[TRACKING] 📊 DATA ACCOUNTABILITY VALIDATION:");
        $this->info("[TRACKING] Total Fetched: {$totalFetched}");
        $this->info("[TRACKING] Accounted For: {$accountedFor} (Skipped: {$totalSkipped} + Processed: {$totalProcessed})");
        $this->info("[TRACKING] Processing Breakdown: {$processingBreakdown} (Success: {$totalSuccessful} + No Changes: {$totalNoChanges} + Failed: {$totalFailed})");
        $this->info("[TRACKING] Balance Check: " . ($totalFetched === $accountedFor ? "✓ BALANCED" : "❌ MISMATCH"));
        
        // Prepare comprehensive email data
        $data = [
            'completed_successfully' => $completedSuccessfully,
            'execution_time' => $executionTime,
            'date' => $now->format('Y-m-d H:i:s'),
            'date_range' => 'All time (no date restrictions)',
            
            // Primary Data Flow Metrics
            'total_orders_fetched' => $totalFetched,
            'total_orders_processed' => $totalProcessed,
            'total_orders_skipped' => $totalSkipped,
            'total_orders_failed' => $totalFailed,
            'total_orders_successful' => $totalSuccessful,
            'total_orders_no_changes' => $totalNoChanges,
            
            // Legacy metrics for backward compatibility
            'total_orders' => $totalCount,
            'processed_orders' => $processedCount,
            'updated_orders' => $successfullyUpdatedCount,
            
            // Individual count variables for email template compatibility
            'skipped_terminal' => $skippedTerminalCount,
            'skipped_no_new_data' => $skippedNoNewDataCount,
            'api_errors' => $apiErrorCount,
            'exceptions' => $exceptionCount,
            
            // Breakdown Details
            'skipped_breakdown' => [
                'terminal_status' => $skippedTerminalCount,
                'no_new_data' => $skippedNoNewDataCount,
                'total_skipped' => $totalSkipped
            ],
            'failed_breakdown' => [
                'api_errors' => $apiErrorCount,
                'exceptions' => $exceptionCount,
                'total_failed' => $totalFailed
            ],
            'success_breakdown' => [
                'status_updated' => $successfullyUpdatedCount,
                'no_changes_needed' => $totalNoChanges,
                'total_processed_successfully' => $totalProcessed - $totalFailed
            ],
            
            // Data Accountability
            'data_accountability' => [
                'fetched_from_database' => $totalFetched,
                'accounted_for' => $accountedFor,
                'balance_check' => $totalFetched === $accountedFor ? 'BALANCED' : 'MISMATCH',
                'processing_efficiency' => $totalProcessed > 0 ? round(($totalSuccessful / $totalProcessed) * 100, 1) : 0
            ],
            
            // Performance metrics
            'processing_rate' => $processedRate,
            'update_rate' => $updateRate,
            'error_rate' => $errorRate,
            'avg_time_per_order' => $avgTimePerOrder,
            'orders_per_second' => $ordersPerSecond,
            
            // Detailed AWB lists
            'successfully_updated_awbs' => $successfullyUpdatedAWBs,
            'skipped_terminal_awbs' => $skippedTerminalAWBs,
            'skipped_no_new_data_awbs' => $skippedNoNewDataAWBs,
            'api_error_awbs' => $apiErrorAWBs,
            'exception_awbs' => $exceptionAWBs,
            'status_changes' => $statusChanges,
            'status_distribution' => $statusDistribution,
            'status_distribution_percentages' => $statusDistributionPercentages,
            'next_execution' => date('Y-m-d H:i:s', strtotime('+5 minutes')),
            
            // Status Change Analytics
            'total_status_changes' => $totalStatusChanges,
            'status_change_breakdown' => $statusChangeBreakdown,
            'status_change_details' => $statusChangeDetails,
            'most_common_status_changes' => $mostCommonStatusChanges,
            'critical_status_changes' => $criticalStatusChanges,
            'rto_status_changes' => $rtoStatusChanges
        ];
        
        // Determine email priority and recipients based on execution status
        $priorityLevel = $completedSuccessfully ? 'Normal' : 'High';
        $statusText = $completedSuccessfully ? 'Success' : 'Failed';
        
        // Send email with comprehensive data breakdown - only send if there were updates, errors, or failures
        $shouldSendEmail = $successfullyUpdatedCount > 0 || $apiErrorCount > 0 || $exceptionCount > 0 || !$completedSuccessfully;
        
        if ($shouldSendEmail) {
            try {
                Mail::send('email_amazon_tracking_summary', $data, function ($message) use ($now, $statusText, $priorityLevel, $totalFetched, $totalProcessed, $totalSuccessful, $totalFailed, $totalSkipped, $successfullyUpdatedCount, $errorRate) {
                    $message->to(['vivek.jadon@asnmcare.com']) // Primary recipients
                        ->cc(['jyotsna.saxena@asnmcare.com', 'it@asnmcare.com', 'piyush@asnmcare.com', 'shivichan95@gmail.com']) // CC team including new recipient
                        // ->bcc(['i.farazkhan@gmail.com']) // BCC admin
                        ->subject("Amazon Tracking ({$statusText}) - {$now->format('Y-m-d H:i:s')} - Fetched:{$totalFetched} | Processed:{$totalProcessed} | Success:{$totalSuccessful} | Failed:{$totalFailed} | Skipped:{$totalSkipped}")
                        ->priority($priorityLevel === 'High' ? 1 : 3); // 1=High, 3=Normal priority
                });
                
                $this->info("✓ Amazon tracking execution summary email sent successfully");
                $this->info("  → Status: {$statusText} | Priority: {$priorityLevel}");
                $this->info("  → Recipients: Primary(1) + CC(4) + BCC(1) = 6 total recipients");
                $this->info("  → Data Summary: Fetched:{$totalFetched} | Processed:{$totalProcessed} | Success:{$totalSuccessful} | Failed:{$totalFailed} | Skipped:{$totalSkipped}");
                $this->info("  → Balance Check: " . ($totalFetched === ($totalProcessed + $totalSkipped) ? "✓ BALANCED" : "❌ MISMATCH"));
                
            } catch (\Exception $e) {
                $this->error("✗ Failed to send Amazon tracking summary email: " . $e->getMessage());
                $this->error("  → Falling back to local logging for this execution");
                
                // Enhanced fallback logging with complete data breakdown
                $completionStatus = $completedSuccessfully ? "✓ COMPLETED SUCCESSFULLY" : "❌ FAILED TO COMPLETE";
                $this->info("================================================================");
                $this->info("[TRACKING] 📊 CRON EXECUTION SUMMARY - " . $now->format('Y-m-d H:i:s'));
                $this->info("================================================================");
                $this->info("[TRACKING] Status: {$completionStatus}");
                $this->info("[TRACKING] Execution Time: {$executionTime} seconds");
                $this->info("[TRACKING] 🎯 DATA FLOW BREAKDOWN:");
                $this->info("[TRACKING]   → Fetched from DB: {$totalFetched}");
                $this->info("[TRACKING]   → Processed: {$totalProcessed}");
                $this->info("[TRACKING]   → Skipped: {$totalSkipped} (Terminal: {$skippedTerminalCount} + No Data: {$skippedNoNewDataCount})");
                $this->info("[TRACKING]   → Successful: {$totalSuccessful}");
                $this->info("[TRACKING]   → Failed: {$totalFailed} (API: {$apiErrorCount} + Exceptions: {$exceptionCount})");
                $this->info("[TRACKING]   → No Changes: {$totalNoChanges}");
                $this->info("[TRACKING] 📈 METRICS:");
                $this->info("[TRACKING]   → Error Rate: {$errorRate}% | Processing Rate: {$processedRate}%");
                $this->info("[TRACKING]   → Status Changes: {$totalStatusChanges}");
                $this->info("[TRACKING]   → Balance: " . ($totalFetched === ($totalProcessed + $totalSkipped) ? "✓ BALANCED" : "❌ MISMATCH"));
                $this->info("================================================================");
            }
        } else {
            $this->info("○ Skipping email notification - no updates, errors, or failures to report");
            $this->info("  → Updates: {$successfullyUpdatedCount} | API Errors: {$apiErrorCount} | Exceptions: {$exceptionCount} | Completed: " . ($completedSuccessfully ? 'Yes' : 'No'));
            $this->info("  → Email will only be sent when there are status updates, errors, or execution failures");
        }
        
        // Enhanced monitoring log with comprehensive data breakdown
        $monitoringData = [
            'timestamp' => $now->format('Y-m-d H:i:s'),
            'completed_successfully' => $completedSuccessfully,
            'execution_time_seconds' => $executionTime,
            
            // Primary Data Flow Metrics
            'total_orders_fetched' => $totalFetched,
            'total_orders_processed' => $totalProcessed,
            'total_orders_skipped' => $totalSkipped,
            'total_orders_successful' => $totalSuccessful,
            'total_orders_failed' => $totalFailed,
            'total_orders_no_changes' => $totalNoChanges,
            
            // Legacy fields for backward compatibility
            'total_orders' => $totalCount,
            'processed_orders' => $processedCount,
            'updated_orders' => $successfullyUpdatedCount,
            'total_status_changes' => $totalStatusChanges,
            
            // Breakdown details
            'skipped_terminal' => $skippedTerminalCount,
            'skipped_no_new_data' => $skippedNoNewDataCount,
            'api_errors' => $apiErrorCount,
            'exceptions' => $exceptionCount,
            
            // Performance metrics
            'processing_rate_percent' => $processedRate,
            'update_rate_percent' => $updateRate,
            'error_rate_percent' => $errorRate,
            'avg_time_per_order' => $avgTimePerOrder,
            'orders_per_second' => $ordersPerSecond,
            
            // Analytics
            'status_change_breakdown' => $statusChangeBreakdown,
            'critical_status_changes_count' => count($criticalStatusChanges),
            'rto_status_changes_count' => count($rtoStatusChanges),
            
            // Data accountability
            'data_balance_check' => $totalFetched === ($totalProcessed + $totalSkipped) ? 'BALANCED' : 'MISMATCH',
            'processing_efficiency_percent' => $totalProcessed > 0 ? round(($totalSuccessful / $totalProcessed) * 100, 1) : 0
        ];
        
        // Write to monitoring log (JSON format for easy parsing)
        file_put_contents(
            storage_path('logs/amazon_tracking_monitoring.log'),
            json_encode($monitoringData) . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
    }

    /**
     * Calculate comprehensive status change analytics for monitoring and reporting
     *
     * @param array $statusChanges
     * @param array $successfullyUpdatedAWBs
     * @return array
     */
    private function calculateStatusChangeAnalytics($statusChanges, $successfullyUpdatedAWBs)
    {
        // Calculate total status changes
        $totalStatusChanges = 0;
        foreach ($statusChanges as $change => $awbs) {
            $totalStatusChanges += count($awbs);
        }
        
        // Status change breakdown by type
        $statusChangeBreakdown = [];
        foreach ($statusChanges as $change => $awbs) {
            $count = count($awbs);
            $statusChangeBreakdown[$change] = [
                'count' => $count,
                'percentage' => $totalStatusChanges > 0 ? round(($count / $totalStatusChanges) * 100, 1) : 0,
                'awbs' => $awbs
            ];
        }
        
        // Sort by count descending
        uasort($statusChangeBreakdown, function($a, $b) {
            return $b['count'] <=> $a['count'];
        });
        
        // Most common status changes (top 5)
        $mostCommonStatusChanges = array_slice($statusChangeBreakdown, 0, 5, true);
        
        // Critical status changes (delivery related)
        $criticalStatusChanges = [];
        $criticalKeywords = ['Delivered', 'Undelivered', 'Out For Delivery', 'RTO'];
        
        foreach ($statusChangeBreakdown as $change => $data) {
            foreach ($criticalKeywords as $keyword) {
                if (stripos($change, $keyword) !== false) {
                    $criticalStatusChanges[$change] = $data;
                    break;
                }
            }
        }
        
        // RTO-specific status changes
        $rtoStatusChanges = [];
        foreach ($statusChangeBreakdown as $change => $data) {
            if (stripos($change, 'RTO') !== false) {
                $rtoStatusChanges[$change] = $data;
            }
        }
        
        // Detailed status change analysis from successfully updated AWBs
        $statusChangeDetails = [];
        $fromToMapping = [];
        
        foreach ($successfullyUpdatedAWBs as $awb) {
            $previousStatus = $awb['previous_status'] ?? 'Unknown';
            $newStatus = $awb['new_status'] ?? 'Unknown';
            
            if ($previousStatus !== $newStatus) {
                $changeKey = "{$previousStatus} → {$newStatus}";
                
                if (!isset($fromToMapping[$changeKey])) {
                    $fromToMapping[$changeKey] = [];
                }
                $fromToMapping[$changeKey][] = $awb['awb'];
                
                // Categorize the change
                $changeCategory = $this->categorizeStatusChange($previousStatus, $newStatus);
                
                if (!isset($statusChangeDetails[$changeCategory])) {
                    $statusChangeDetails[$changeCategory] = [
                        'count' => 0,
                        'changes' => []
                    ];
                }
                
                $statusChangeDetails[$changeCategory]['count']++;
                
                if (!isset($statusChangeDetails[$changeCategory]['changes'][$changeKey])) {
                    $statusChangeDetails[$changeCategory]['changes'][$changeKey] = 0;
                }
                $statusChangeDetails[$changeCategory]['changes'][$changeKey]++;
            }
        }
        
        return [
            'total_status_changes' => $totalStatusChanges,
            'status_change_breakdown' => $statusChangeBreakdown,
            'status_change_details' => $statusChangeDetails,
            'most_common_status_changes' => $mostCommonStatusChanges,
            'critical_status_changes' => $criticalStatusChanges,
            'rto_status_changes' => $rtoStatusChanges,
            'from_to_mapping' => $fromToMapping
        ];
    }

    /**
     * Categorize status changes for analytics
     *
     * @param string $fromStatus
     * @param string $toStatus
     * @return string
     */
    private function categorizeStatusChange($fromStatus, $toStatus)
    {
        // Delivery progression
        if (in_array($toStatus, ['Delivered', 'RTO Delivered'])) {
            return 'Final Delivery';
        }
        
        // RTO transitions
        if (stripos($toStatus, 'RTO') !== false) {
            return 'RTO Transitions';
        }
        
        // Delivery attempts
        if (in_array($toStatus, ['Out For Delivery', 'Undelivered'])) {
            return 'Delivery Attempts';
        }
        
        // Forward progression
        if (in_array($toStatus, ['Picked Up', 'In Transit'])) {
            return 'Forward Movement';
        }
        
        // Initial statuses
        if (in_array($toStatus, ['Booked', 'Manifested'])) {
            return 'Initial Processing';
        }
        
        return 'Other Transitions';
    }

    /**
     * Process a single shipment event from the event history.
     *
     * @param Order $order
     * @param array $event
     * @param array $ndrAttemptData
     * @param bool $hasPickedUpInHistory
     * @param string|null $pickedUpEventTime
     */
    private function processShipmentEvent(Order $order, array $event, &$ndrAttemptData = [], $hasPickedUpInHistory = false, $pickedUpEventTime = null, &$statusChanges = [])
    {
        $amazonStatus = $event['eventCode'] ?? null;
        $eventTimeRaw = $event['eventTime'] ?? null;
        
        $this->info("[TRACKING] ► ProcessShipmentEvent START for AWB {$order->delivery_partner_awb}");
        $this->info("[TRACKING] EVENT_PROCESSING - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb}"); // Explicit AWB logging
        $this->info("[TRACKING]   → Amazon Status: {$amazonStatus}");
        $this->info("[TRACKING]   → Event Time: {$eventTimeRaw}");
        $this->info("[TRACKING]   → Has Picked Up in History: " . ($hasPickedUpInHistory ? 'YES' : 'NO'));
        
        if (!$amazonStatus) {
            $this->error("[TRACKING] ✗ Missing eventCode for AWB {$order->delivery_partner_awb} - skipping event");
            return false;
        }
        
        try {
            $eventTime = Carbon::parse($eventTimeRaw, 'UTC')->setTimezone('Asia/Kolkata');
            $this->info("[TRACKING]   → Parsed Event Time: {$eventTime->format('Y-m-d H:i:s')} Asia/Kolkata");
        } catch (\Exception $e) {
            $this->error("[TRACKING] ✗ Invalid eventTime format for AWB {$order->delivery_partner_awb}: {$eventTimeRaw}");
            $this->error("[TRACKING]   → Parse error: " . $e->getMessage());
            return false;
        }
        
        $locationData = $event['location'] ?? [];
        $locationString = implode(', ', array_filter([
            $locationData['city'] ?? null,
            $locationData['stateOrRegion'] ?? null,
            $locationData['countryCode'] ?? null
        ]));
        $locationString = !empty($locationString) ? $locationString : 'N/A';
        
        $this->info("[TRACKING]   → Location: {$locationString}");

        // Get the mapped status first for duplicate check
        $this->info("[TRACKING] ► Looking up status mapping for Amazon status: {$amazonStatus}");
        $mappedStatus = $this->statusMapper->getInternalStatus('Amazon', $amazonStatus);
        
        if ($mappedStatus) {
            $internalStatus = $mappedStatus->internal_status ?? null;
            $this->info("[TRACKING] ✓ Status mapping found: '{$amazonStatus}' → '{$internalStatus}'");
            $this->info("[TRACKING]   → Mapping ID: {$mappedStatus->id}");
            $this->info("[TRACKING]   → Description: " . ($mappedStatus->description ?? 'N/A'));
        } else {
            $internalStatus = null;
            $this->error("[TRACKING] ❌ CRITICAL: No status mapping found for Amazon status: {$amazonStatus}");
            $this->error("[TRACKING]   → This eventCode is not in status_mappings table!");
            $this->error("[TRACKING]   → Data Loss Risk: This status update will not be processed correctly");
            $this->error("[TRACKING]   → Action Required: Add mapping for '{$amazonStatus}' in status_mappings table");
            $this->error("[TRACKING]   → Run: php artisan amazon:populate-status-mappings --force");
        }

        if (!$internalStatus) {
            // CRITICAL: Provide intelligent fallback based on common Amazon eventCode patterns
            $fallbackStatus = $this->getIntelligentFallbackStatus($amazonStatus);
            $this->error("[TRACKING] ❌ UNMAPPED AMAZON STATUS for AWB {$order->delivery_partner_awb}: '{$amazonStatus}'");
            $this->error("[TRACKING]   → Using intelligent fallback: '{$fallbackStatus}'");
            $this->error("[TRACKING]   → ⚠️  THIS IS A TEMPORARY SOLUTION - ADD PROPER MAPPING URGENTLY!");
            $this->error("[TRACKING]   → Event Details: Time={$eventTimeRaw}, Location={$locationString}");
            
            $internalStatus = $fallbackStatus;
            
            // Track unmapped statuses for monitoring and alerting
            $this->trackUnmappedStatus($amazonStatus, $order->delivery_partner_awb, $eventTimeRaw, $locationString);
        }

        // Store original status before RTO prefix for dialer push decision
        $originalInternalStatus = $internalStatus;
        $this->info("[TRACKING]   → Original Internal Status (before RTO prefix): '{$originalInternalStatus}'");

        // Use database transaction with row locking to prevent race conditions (same as webhook)
        $this->info("[TRACKING] ► Starting database transaction with row lock...");
        
        $transactionResult = $this->executeWithDatabaseResilience(function() use ($order, $event, &$internalStatus, $eventTime, $locationData, $mappedStatus, $amazonStatus, &$ndrAttemptData, $originalInternalStatus, $locationString, $hasPickedUpInHistory, $pickedUpEventTime) {
            return DB::transaction(function () use ($order, $event, &$internalStatus, $eventTime, $locationData, $mappedStatus, $amazonStatus, &$ndrAttemptData, $originalInternalStatus, $locationString, $hasPickedUpInHistory, $pickedUpEventTime) {

            // Lock the order row - other processes (polling/webhook) processing same order must wait
            $this->info("[TRACKING] ► Acquiring row lock for Order ID {$order->id}...");
            $order = Order::where('id', $order->id)->lockForUpdate()->first();
            
            if (!$order) {
                $this->error("[TRACKING] ✗ Order not found after lock for ID {$order->id}");
                return false;
            }
            
            $this->info("[TRACKING] ✓ Row lock acquired successfully");
            $this->info("[TRACKING]   → Current DB Status: '{$order->current_status}' | Mapped Status: '{$order->mapped_status}'");
            $this->info("[TRACKING]   → RTO Flag: {$order->rto_initiated} | No of Attempts: {$order->no_of_attempts}");

            // Apply RTO prefix BEFORE duplicate check to match actual status that will be saved
            $statusForDuplicateCheck = $internalStatus;
            if ($order->rto_initiated == 1 && $internalStatus !== 'RTO Initiated') {
                $statusForDuplicateCheck = 'RTO ' . $internalStatus;
                $this->info("[TRACKING] ► Applied RTO prefix for duplicate check: '{$internalStatus}' → '{$statusForDuplicateCheck}'");
            }

            // Re-check duplicate inside the lock - prevent race condition
            $this->info("[TRACKING] ► Checking for duplicate events...");
            $this->info("[TRACKING]   → Looking for: Order ID {$order->id} | Status '{$statusForDuplicateCheck}' | Time {$eventTime->format('Y-m-d H:i:s')}");
            
            $duplicateExists = OrderUpdate::where('order_id', $order->id)
                ->where('current_status', $statusForDuplicateCheck)
                ->where('created_at', $eventTime->format('Y-m-d H:i:s'))
                ->exists();

            if ($duplicateExists) {
                $this->info("[TRACKING] ⊘ DUPLICATE event detected for AWB {$order->delivery_partner_awb}:");
                $this->info("[TRACKING]   → Status: '{$statusForDuplicateCheck}'");
                $this->info("[TRACKING]   → Timestamp: {$eventTime->format('Y-m-d H:i:s')}");
                $this->info("[TRACKING]   → Reason: Same status and timestamp already exists in order_updates");
                $this->info("[TRACKING]   → Action: Skipping OrderUpdate creation");
                return false;
            }

            $this->info("[TRACKING] ✓ No duplicate found - proceeding with event processing");

            // CRITICAL: Re-check terminal status inside lock
            // Use mapped_status (authoritative field) NOT current_status
            $terminalStatuses = ['Delivered', 'RTO Delivered'];
            $this->info("[TRACKING] ► Re-checking terminal status inside lock...");
            $this->info("[TRACKING]   → Current mapped_status: '{$order->mapped_status}'");
            $this->info("[TRACKING]   → Terminal statuses: " . implode(', ', $terminalStatuses));
            
            if (in_array($order->mapped_status, $terminalStatuses)) {
                $this->info("[TRACKING] ⊘ TERMINAL STATUS detected for AWB {$order->delivery_partner_awb}:");
                $this->info("[TRACKING]   → Current Status: '{$order->mapped_status}'");
                $this->info("[TRACKING]   → Attempted Event: '{$internalStatus}'");
                $this->info("[TRACKING]   → Reason: Orders with terminal status should never be updated");
                $this->info("[TRACKING]   → Action: Skipping OrderUpdate creation");
                return false;
            }

            $this->info("[TRACKING] ✓ Terminal status check passed - order can be updated");

            // Status flow validation rules (same as webhook)
            $currentStatus = $order->current_status;
            $shouldSkip = false;
            $skipReason = '';

            $this->info("[TRACKING] ► Validating status flow transition...");
            $this->info("[TRACKING]   → Current Status: '{$currentStatus}'");
            $this->info("[TRACKING]   → New Status: '{$internalStatus}'");

            // Rule 1: From 'Booked' can only go to 'Booked', 'Picked Up', or 'Pickup Cancelled'
            // Exception: Allow 'In Transit' if 'Picked Up' exists in eventHistory with earlier timestamp
            if ($currentStatus === 'Booked' && $internalStatus !== 'Booked' && $internalStatus !== 'Picked Up' && $internalStatus !== 'Pickup Cancelled') {
                $this->info("[TRACKING] ► Checking Rule 1: Booked transition validation");

                // Check if this is 'In Transit' and 'Picked Up' exists in history with earlier timestamp
                if ($internalStatus === 'In Transit' && $hasPickedUpInHistory && $pickedUpEventTime !== null) {
                    $this->info("[TRACKING]   → Checking In Transit exception...");
                    $this->info("[TRACKING]   → Picked Up Time: {$pickedUpEventTime}");
                    $this->info("[TRACKING]   → In Transit Time: " . ($event['eventTime'] ?? 'N/A'));

                    // Compare timestamps: Picked Up must be before In Transit
                    if ($pickedUpEventTime < $event['eventTime']) {
                        // Allow In Transit - correct chronological order
                        $this->info("[TRACKING] ✓ Rule 1 Exception ALLOWED: 'In Transit' after 'Booked' because 'Picked Up' exists with earlier timestamp");
                        $this->info("[TRACKING]   → Chronological order is correct");
                    } else {
                        $shouldSkip = true;
                        $skipReason = "From 'Booked' can only transition to 'Booked', 'Picked Up', or 'Pickup Cancelled' (In Transit timestamp is not after Picked Up: {$pickedUpEventTime} >= " . ($event['eventTime'] ?? 'N/A') . ")";
                    }
                } else {
                    $shouldSkip = true;
                    $skipReason = "From 'Booked' can only transition to 'Booked', 'Picked Up', or 'Pickup Cancelled' (attempted: '{$internalStatus}')";
                    if ($internalStatus === 'In Transit') {
                        $skipReason .= " - No 'Picked Up' event found in history or invalid timestamp";
                    }
                }
            }
            // Rule 2: From 'Out For Delivery' cannot go to 'In Transit'
            elseif ($currentStatus === 'Out For Delivery' && $internalStatus === 'In Transit') {
                $shouldSkip = true;
                $skipReason = "Cannot transition from 'Out For Delivery' to 'In Transit' - package cannot return to transit after being out for delivery";
            }
            // Rule 3: From 'Delivered' cannot go to 'In Transit'
            elseif ($currentStatus === 'Delivered' && $internalStatus === 'In Transit') {
                $shouldSkip = true;
                $skipReason = "Cannot transition from 'Delivered' to 'In Transit' - package cannot return to transit after delivery";
            }
            // Rule 4: From 'Undelivered' cannot go to 'In Transit'
            // Once delivery is attempted (Undelivered), package should not go back to transit
            elseif ($currentStatus === 'Undelivered' && $internalStatus === 'In Transit') {
                $shouldSkip = true;
                $skipReason = "Cannot transition from 'Undelivered' to 'In Transit' - package cannot return to transit after delivery attempt";
            }

            if ($shouldSkip) {
                $this->info("[TRACKING] ⊘ INVALID STATUS TRANSITION for AWB {$order->delivery_partner_awb}:");
                $this->info("[TRACKING]   → From: '{$currentStatus}'");
                $this->info("[TRACKING]   → To: '{$internalStatus}'");
                $this->info("[TRACKING]   → Reason: {$skipReason}");
                $this->info("[TRACKING]   → Action: Skipping OrderUpdate creation");
                return false;
            }

            $this->info("[TRACKING] ✓ Status flow validation passed");

            // Safety check: If current status in DB starts with "RTO" but rto_initiated flag is 0, set it to 1
            // This handles cases where RTO status was set but flag wasn't updated
            if ($order->rto_initiated != 1 && strpos($currentStatus, 'RTO') === 0) {
                $rtoInitiatedDate = $eventTime->format('Y-m-d');
                $this->info("[TRACKING] ► SAFETY CHECK: Found RTO status '{$currentStatus}' but rto_initiated flag is 0");
                $this->info("[TRACKING]   → Setting rto_initiated = 1 with date: {$rtoInitiatedDate}");
                
                try {
                    $order->update([
                        'rto_initiated' => 1,
                        'rto_initiated_on' => $rtoInitiatedDate
                    ]);
                    $order->refresh();
                    $this->info("[TRACKING] ✓ Safety check completed - RTO flag corrected");
                } catch (\Exception $e) {
                    $this->error("[TRACKING] ✗ Failed to update RTO flag in safety check: " . $e->getMessage());
                }
            }

            // NDR attempt tracking for Undelivered status (only for FORWARD shipments, not RTO)
            $this->info("[TRACKING] ► NDR Attempt Tracking...");
            $this->info("[TRACKING]   → Event Status: '{$internalStatus}'");
            $this->info("[TRACKING]   → RTO Flag: {$order->rto_initiated}");
            $this->info("[TRACKING]   → Current Attempt Count: " . ($ndrAttemptData['attempt_count'] ?? 0));
            
            if ($internalStatus === 'Undelivered' && $order->rto_initiated != 1) {
                // Increment attempt counter for every Undelivered event (excluding RTO Undelivered)
                $ndrAttemptData['attempt_count'] = ($ndrAttemptData['attempt_count'] ?? 0) + 1;
                
                $this->info("[TRACKING] ✓ NDR Attempt detected (FORWARD shipment):");
                $this->info("[TRACKING]   → Total attempts now: {$ndrAttemptData['attempt_count']}");

                // Check $ndrAttemptData array instead of $order object (order may be stale in loop)
                if (empty($ndrAttemptData['first_attempt_date']) && empty($order->first_attempt_date)) {
                    $attemptDate = $eventTime->format('Y-m-d');
                    $attemptRemarks = $mappedStatus ? $mappedStatus->description : 'Undelivered';
                    
                    $ndrAttemptData['first_attempt_date'] = $attemptDate;
                    $ndrAttemptData['first_attempt_remarks'] = $attemptRemarks;
                    
                    $this->info("[TRACKING] ✓ Recording FIRST NDR attempt:");
                    $this->info("[TRACKING]   → Date: {$attemptDate}");
                    $this->info("[TRACKING]   → Remarks: {$attemptRemarks}");
                    
                } elseif (empty($ndrAttemptData['second_attempt_date']) && empty($order->second_attempt_date)) {
                    $attemptDate = $eventTime->format('Y-m-d');
                    $attemptRemarks = $mappedStatus ? $mappedStatus->description : 'Undelivered';
                    
                    $ndrAttemptData['second_attempt_date'] = $attemptDate;
                    $ndrAttemptData['second_attempt_remarks'] = $attemptRemarks;
                    
                    $this->info("[TRACKING] ✓ Recording SECOND NDR attempt:");
                    $this->info("[TRACKING]   → Date: {$attemptDate}");
                    $this->info("[TRACKING]   → Remarks: {$attemptRemarks}");
                    
                } elseif (empty($ndrAttemptData['third_attempt_date']) && empty($order->third_attempt_date)) {
                    $attemptDate = $eventTime->format('Y-m-d');
                    $attemptRemarks = $mappedStatus ? $mappedStatus->description : 'Undelivered';
                    
                    $ndrAttemptData['third_attempt_date'] = $attemptDate;
                    $ndrAttemptData['third_attempt_remarks'] = $attemptRemarks;
                    
                    $this->info("[TRACKING] ✓ Recording THIRD NDR attempt:");
                    $this->info("[TRACKING]   → Date: {$attemptDate}");
                    $this->info("[TRACKING]   → Remarks: {$attemptRemarks}");
                    
                } else {
                    $this->info("[TRACKING] ○ All three NDR attempt fields are filled, but still counting attempt #{$ndrAttemptData['attempt_count']}");
                    $this->info("[TRACKING]   → First: " . ($order->first_attempt_date ?: 'N/A'));
                    $this->info("[TRACKING]   → Second: " . ($order->second_attempt_date ?: 'N/A'));
                    $this->info("[TRACKING]   → Third: " . ($order->third_attempt_date ?: 'N/A'));
                }
                
            } elseif ($internalStatus === 'Undelivered' && $order->rto_initiated == 1) {
                // RTO Undelivered - do not increment counter, just log
                $this->info("[TRACKING] ○ RTO Undelivered event - NOT counting as delivery attempt:");
                $this->info("[TRACKING]   → Reason: This is package return to seller, not customer delivery attempt");
                $this->info("[TRACKING]   → Current attempt count remains: " . ($ndrAttemptData['attempt_count'] ?? 0));
                
            } elseif ($internalStatus === 'Delivered' && $order->rto_initiated != 1) {
                // Increment attempt counter for Delivered status (final successful attempt to customer, not RTO)
                $ndrAttemptData['attempt_count'] = ($ndrAttemptData['attempt_count'] ?? 0) + 1;
                
                $this->info("[TRACKING] ✓ Customer Delivery detected:");
                $this->info("[TRACKING]   → Total attempts now: {$ndrAttemptData['attempt_count']}");
                $this->info("[TRACKING]   → This counts as final successful delivery attempt");

                // NDR attempt tracking for Delivered status - check array first
                if (empty($ndrAttemptData['first_attempt_date']) && empty($order->first_attempt_date)) {
                    $attemptDate = $eventTime->format('Y-m-d');
                    $ndrAttemptData['first_attempt_date'] = $attemptDate;
                    $ndrAttemptData['first_attempt_remarks'] = 'Order Delivered';
                    $this->info("[TRACKING] ✓ Recording FIRST delivery attempt: {$attemptDate}");
                    
                } elseif (empty($ndrAttemptData['second_attempt_date']) && empty($order->second_attempt_date)) {
                    $attemptDate = $eventTime->format('Y-m-d');
                    $ndrAttemptData['second_attempt_date'] = $attemptDate;
                    $ndrAttemptData['second_attempt_remarks'] = 'Order Delivered';
                    $this->info("[TRACKING] ✓ Recording SECOND delivery attempt: {$attemptDate}");
                    
                } elseif (empty($ndrAttemptData['third_attempt_date']) && empty($order->third_attempt_date)) {
                    $attemptDate = $eventTime->format('Y-m-d');
                    $ndrAttemptData['third_attempt_date'] = $attemptDate;
                    $ndrAttemptData['third_attempt_remarks'] = 'Order Delivered';
                    $this->info("[TRACKING] ✓ Recording THIRD delivery attempt: {$attemptDate}");
                    
                } else {
                    $this->info("[TRACKING] ○ All three delivery attempt fields are filled, but still counting attempt #{$ndrAttemptData['attempt_count']}");
                }
                
            } elseif ($internalStatus === 'Delivered' && $order->rto_initiated == 1) {
                // RTO Delivered - do not increment counter, just log
                $this->info("[TRACKING] ○ RTO Delivered event - NOT counting as delivery attempt:");
                $this->info("[TRACKING]   → Reason: Package returned to seller, not delivered to customer");
                $this->info("[TRACKING]   → Current attempt count remains: " . ($ndrAttemptData['attempt_count'] ?? 0));
                
            } else {
                $this->info("[TRACKING] ○ Status '{$internalStatus}' does not affect NDR attempt counting");
            }

            // Get internal remarks
            $mappedRemarks = $this->statusMapper->getInternalRemarks('Amazon', $amazonStatus);
            if ($mappedRemarks) {
                $internalRemarks = $mappedRemarks->description;
                $this->info("[TRACKING] ► Remarks mapping found: '{$internalRemarks}'");
            } else {
                $internalRemarks = null;
                $this->warn("[TRACKING] ⚠ No remarks mapping found for Amazon status: {$amazonStatus}");
            }

            if (!$internalRemarks) {
                $internalRemarks = "Unknown Remarks"; // Fallback to status if no specific remark is found
                $this->info("[TRACKING]   → Using fallback remarks: '{$internalRemarks}'");
            }

            // Add RTO prefix if rto_initiated flag is set to 1
            if ($order->rto_initiated == 1 && $internalStatus !== 'RTO Initiated') {
                $originalStatus = $internalStatus;
                $originalRemarks = $internalRemarks;
                
                $internalStatus = 'RTO ' . $internalStatus;
                $internalRemarks = 'RTO ' . $internalRemarks;
                
                $this->info("[TRACKING] ► Applied RTO prefix:");
                $this->info("[TRACKING]   → Status: '{$originalStatus}' → '{$internalStatus}'");
                $this->info("[TRACKING]   → Remarks: '{$originalRemarks}' → '{$internalRemarks}'");
            }

            // Safely extract and validate location data (same as webhook)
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

            $finalLocationString = !empty($locationParts)
                ? implode(', ', $locationParts)
                : 'Amazon Shipping';
                
            $this->info("[TRACKING] ► Final location string: '{$finalLocationString}'");

            // Create OrderUpdate record (duplicate check done early)
            $this->info("[TRACKING] ► Creating OrderUpdate record...");
            $this->info("[TRACKING]   → Order ID: {$order->id}");
            $this->info("[TRACKING]   → Status: '{$internalStatus}'");
            $this->info("[TRACKING]   → Remarks: '{$internalRemarks}'");
            $this->info("[TRACKING]   → Location: '{$finalLocationString}'");
            $this->info("[TRACKING]   → Timestamp: {$eventTime->format('Y-m-d H:i:s')}");
            
            try {
                $orderUpdate = OrderUpdate::create([
                    'order_id' => $order->id,
                    'location' => $finalLocationString,
                    'last_updated_by' => $order->delivery_partner,
                    'updated_source' => 'TrackingAPI',
                    'current_status' => $internalStatus,
                    'remarks' => $internalRemarks,
                    'created_at' => $eventTime->format('Y-m-d H:i:s'),
                    'updated_at' => $eventTime->format('Y-m-d H:i:s'),
                    'actual_updated_time' => Carbon::now()
                ]);
                
                $this->info("[TRACKING] ✓ OrderUpdate record created successfully:");
                $this->info("[TRACKING]   → OrderUpdate ID: {$orderUpdate->id}");
                $this->info("[TRACKING]   → Status: '{$orderUpdate->current_status}'");
                $this->info("[TRACKING]   → Location: '{$orderUpdate->location}'");
                
            } catch (\Exception $e) {
                $this->error("[TRACKING] ✗ Failed to create OrderUpdate record:");
                $this->error("[TRACKING]   → Error: " . $e->getMessage());
                $this->error("[TRACKING]   → File: " . $e->getFile() . " Line: " . $e->getLine());
                return false;
            }

            // Prepare order update data - include all fields that should be updated when a new event is processed
            $this->info("[TRACKING] ► Preparing main order update...");
            
            $orderUpdateData = [
                'current_status' => $internalStatus,
                'mapped_status' => $internalStatus,
                'remarks' => $internalRemarks,
                'last_updated_by' => 'Amazon Shipping',
                'updated_source' => 'TrackingAPI',
                'last_updated_on' => $eventTime->format('Y-m-d'),
                'updated_at' => $eventTime->format('Y-m-d H:i:s'),
                'actual_updated_time' => Carbon::now()
            ];
            
            $this->info("[TRACKING]   → New Status: '{$internalStatus}'");
            $this->info("[TRACKING]   → New Remarks: '{$internalRemarks}'");
            $this->info("[TRACKING]   → Event Date: " . $eventTime->format('Y-m-d'));
            $this->info("[TRACKING]   → Event Timestamp: " . $eventTime->format('Y-m-d H:i:s'));

            // Update no_of_attempts immediately if this is an Undelivered or Delivered event (FORWARD only)
            if (($originalInternalStatus === 'Undelivered' || $originalInternalStatus === 'Delivered') && $order->rto_initiated != 1) {
                $newAttemptCount = ($order->no_of_attempts ?? 0) + 1;
                $orderUpdateData['no_of_attempts'] = $newAttemptCount;
                
                $this->info("[TRACKING] ► Updating attempt counter:");
                $this->info("[TRACKING]   → Previous count: " . ($order->no_of_attempts ?? 0));
                $this->info("[TRACKING]   → New count: {$newAttemptCount}");
                $this->info("[TRACKING]   → Reason: FORWARD {$originalInternalStatus} event");
                
            } else {
                $this->info("[TRACKING] ○ No attempt counter update needed:");
                if ($order->rto_initiated == 1) {
                    $this->info("[TRACKING]   → Reason: RTO event (not counted)");
                } else {
                    $this->info("[TRACKING]   → Reason: Status '{$originalInternalStatus}' doesn't affect attempt count");
                }
            }

            // Save NDR attempt data to order if any was collected
            // Remove attempt_count from the array as it's not a database column (only for tracking)
            $ndrDataToSave = $ndrAttemptData;
            unset($ndrDataToSave['attempt_count']);

            if (!empty($ndrDataToSave)) {
                $orderUpdateData = array_merge($orderUpdateData, $ndrDataToSave);
                
                $this->info("[TRACKING] ► Adding NDR attempt data to order update:");
                foreach ($ndrDataToSave as $field => $value) {
                    $this->info("[TRACKING]   → {$field}: {$value}");
                }
            } else {
                $this->info("[TRACKING] ○ No NDR attempt data to save");
            }

            // Update order with status, timestamps, and attempt data
            $this->info("[TRACKING] ► Executing main order update...");
            
            $previousStatus = $order->mapped_status; // Store for status change tracking
            
            try {
                $updateResult = $order->update($orderUpdateData);
                
                if ($updateResult) {
                    // Track status change for summary logging
                    $newStatus = $internalStatus;
                    if ($previousStatus !== $newStatus) {
                        $changeKey = "{$previousStatus} → {$newStatus}";
                        if (!isset($statusChanges[$changeKey])) {
                            $statusChanges[$changeKey] = [];
                        }
                        $statusChanges[$changeKey][] = $order->delivery_partner_awb;
                        
                        $this->info("[TRACKING] ► STATUS CHANGE RECORDED for AWB {$order->delivery_partner_awb}: '{$previousStatus}' → '{$newStatus}'");
                    }
                    
                    $this->info("[TRACKING] ✓ Main order updated successfully:");
                    $this->info("[TRACKING]   → Status: '{$previousStatus}' → '{$newStatus}'");
                    $this->info("[TRACKING]   → Mapped Status: '{$order->mapped_status}' → '{$newStatus}'");
                    $this->info("[TRACKING]   → Updated fields: " . implode(', ', array_keys($orderUpdateData)));
                } else {
                    $this->error("[TRACKING] ✗ Main order update failed - update() returned false");
                    return false;
                }
            } catch (\Exception $e) {
                $this->error("[TRACKING] ✗ Exception during main order update:");
                $this->error("[TRACKING]   → Error: " . $e->getMessage());
                $this->error("[TRACKING]   → File: " . $e->getFile() . " Line: " . $e->getLine());
                return false;
            }

            // Store whether we need to push to dialer (will be done after transaction) - same pattern as webhook
            $needsDialerPush = false;
            if ($originalInternalStatus === 'Undelivered' && $order->rto_initiated != 1) {
                $needsDialerPush = true;
                $this->info("[TRACKING] ► Marked for dialer push:");
                $this->info("[TRACKING]   → Reason: Non-RTO Undelivered status");
                $this->info("[TRACKING]   → Will push to dialer after transaction commits");
            } elseif ($originalInternalStatus === 'Undelivered' && $order->rto_initiated == 1) {
                $this->info("[TRACKING] ○ Skipping dialer push:");
                $this->info("[TRACKING]   → Reason: RTO Undelivered (package return, not customer delivery issue)");
            } else {
                $this->info("[TRACKING] ○ No dialer push needed for status: '{$originalInternalStatus}'");
            }

            $this->info("[TRACKING] ✓ Transaction completed successfully for AWB {$order->delivery_partner_awb}");
            return ['success' => true, 'needsDialerPush' => $needsDialerPush];

            }); // End of transaction
        }); // End of database resilience wrapper

        $this->info("[TRACKING] ► Transaction result: " . ($transactionResult['success'] ? 'SUCCESS' : 'FAILED'));

        // Push to dialer AFTER transaction commits (external API call should not be in transaction)
        if ($transactionResult['needsDialerPush'] ?? false) {
            $this->info("[TRACKING] ► Initiating dialer push for AWB {$order->delivery_partner_awb}...");
            $this->info(" -> Undelivered status detected - pushing to dialer for AWB {$order->delivery_partner_awb}...");
            
            $dialerSuccess = $this->pushToDialer($order->refresh(), $originalInternalStatus, $mappedStatus ? $mappedStatus->description : null);

            if ($dialerSuccess) {
                $this->info("[TRACKING] ✓ Dialer push completed successfully for AWB {$order->delivery_partner_awb}");
            } else {
                $this->error("[TRACKING] ✗ CRITICAL: Failed to push AWB {$order->delivery_partner_awb} to dialer. Manual intervention required.");
                $this->error("[TRACKING]   → Customer may not receive NDR verification call");
                $this->error("[TRACKING]   → Action Required: Check dialer system and retry manually");
            }
        }

        $this->info("[TRACKING] ► ProcessShipmentEvent END for AWB {$order->delivery_partner_awb} - Result: " . ($transactionResult['success'] ? 'SUCCESS' : 'FAILED'));
        return $transactionResult['success'] ?? false;
    }

    /**
     * Update the main order record with the latest status.
     *
     * @param Order $order
     * @param array $latestEvent
     * @param array $ndrAttemptData
     * @param string|null $pickedUpEventDate
     */
    private function updateMainOrderStatus(Order $order, array $latestEvent, $ndrAttemptData = [], $pickedUpEventDate = null)
    {
        $amazonStatus = $latestEvent['eventCode'] ?? null;
        if (!$amazonStatus) return;

        // $internalStatus = $this->statusMapper->getInternalStatus('Amazon', $amazonStatus);
        $mappedStatus = $this->statusMapper->getInternalStatus('Amazon', $amazonStatus);

        if ($mappedStatus) {
            $internalStatus = $mappedStatus->internal_status;
        } else {
            $internalStatus = null;
        }

        // Use the attempt count that was tracked during event processing
        // This counter is incremented for every Undelivered/Delivered event, even beyond 3 attempts
        $numberOfAttempts = $ndrAttemptData['attempt_count'] ?? 0;

        $this->info("[TRACKING] Attempt calculation for AWB {$order->delivery_partner_awb}: Current status='{$order->current_status}' | New status='{$internalStatus}' | Total attempts counted during event processing: {$numberOfAttempts}");

        // CRITICAL: Initialize delivery tracking - ALWAYS set delivered_on when status is Delivered
        // This ensures delivered_on is NEVER null for Delivered orders
        if ($internalStatus === 'Delivered' || $internalStatus === 'RTO Delivered') {
            $deliveredOn = Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->toDateString();
            $this->info("[TRACKING] Setting delivered_on for AWB {$order->delivery_partner_awb}: {$deliveredOn} (Status: {$internalStatus})");
        } else {
            $deliveredOn = null;
        }

        // Set intransit_on only once when Picked Up event is found
        // Once set, it should never change
        if (empty($order->intransit_on)) {
            // intransit_on not set yet
            if (!empty($pickedUpEventDate)) {
                // Use the Picked Up date captured during event loop
                $pickedUpDate = $pickedUpEventDate;
                $this->info("[TRACKING] Setting intransit_on for AWB {$order->delivery_partner_awb} from captured Picked Up event: {$pickedUpDate}");
            } else {
                // No Picked Up event found in this run, keep existing value (null)
                $pickedUpDate = $order->intransit_on;
            }
        } else {
            // intransit_on already set, never change it
            $pickedUpDate = $order->intransit_on;
        }

        $mappedRemarks = $this->statusMapper->getInternalRemarks('Amazon', $amazonStatus);
        if ($mappedRemarks) {
            $internalRemarks = $mappedRemarks->description;
        } else {
            $internalRemarks = null;
        }

        if (!$internalRemarks) {
            $internalRemarks = "Unknown Remarks";
        }

        // Add RTO prefix if rto_initiated flag is set to 1
        if ($internalStatus && $order->rto_initiated == 1 && $internalStatus !== 'RTO Initiated') {
            $internalStatus = 'RTO ' . $internalStatus;
            $internalRemarks = 'RTO ' . $internalRemarks;
        }

        // CRITICAL: Check if order has reached terminal status - prevent further updates
        // Use mapped_status (authoritative field) NOT current_status
        $terminalStatuses = ['Delivered', 'RTO Delivered'];
        if (in_array($order->mapped_status, $terminalStatuses)) {
            $this->info("[TRACKING] ⊘ Order AWB {$order->delivery_partner_awb} has terminal status '{$order->mapped_status}'. No further updates allowed. Ignoring status: {$internalStatus}");
            return false;
        }

        // Refresh order to get the latest status (it may have been updated during event processing)
        $order->refresh();

        // Status flow validation - prevent invalid transitions in main order update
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
        // Rule 4: From 'Undelivered' cannot go to 'In Transit'
        elseif ($currentStatus === 'Undelivered' && $internalStatus === 'In Transit') {
            $shouldSkip = true;
            $skipReason = "Cannot transition from 'Undelivered' to 'In Transit' - package cannot return to transit after delivery attempt";
        }

        // Prepare update data - we'll always update non-status fields like intransit_on, attempt count, etc.
        // even if the status transition is invalid
        $updateData = [];

        // If status transition is valid, include status fields
        if (!$shouldSkip && $internalStatus) {
            $updateData = [
                'current_status' => $internalStatus,
                'mapped_status' => $internalStatus,
                'remarks' => $internalRemarks,
                'last_updated_by' => 'Amazon Shipping',
                'updated_source' => 'TrackingAPI',
                'last_updated_on' => Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->toDateString(),
                'updated_at' => Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s'),
                'actual_updated_time' => Carbon::now()
            ];

            // CRITICAL: Handle delivery tracking - ALWAYS set delivered_on date for Delivered/RTO Delivered
            // This ensures delivered_on is NEVER null for terminal delivery statuses
            if ($internalStatus === 'Delivered' || $internalStatus === 'RTO Delivered') {
                $updateData['delivered_on'] = $deliveredOn;
                $this->info("[TRACKING] ✓ Delivery confirmed for AWB {$order->delivery_partner_awb} - setting delivered_on to {$deliveredOn} (Status: {$internalStatus})");
            }
        } else {
            $this->info("[TRACKING] ⊘ Invalid status transition for AWB {$order->delivery_partner_awb}: '{$currentStatus}' -> '{$internalStatus}'. {$skipReason}. Will update non-status fields only.");
        }

        // Always update intransit_on if we have a valid picked up date
        if (!empty($pickedUpDate)) {
            $updateData['intransit_on'] = $pickedUpDate;
        }

        // Note: no_of_attempts is now updated immediately in processShipmentEvent() when OrderUpdate is created
        // This ensures correct counting regardless of whether final status update succeeds or fails

        // Only update if there's data to update
        if (!empty($updateData)) {
            $order->update($updateData);

            // Log whether status changed or just timestamp/NDR data updated
            if ($order->mapped_status !== $internalStatus) {
                $this->info(" -> {$order->delivery_partner_awb} Main order status updated to: {$internalStatus}");
            } else {
                $this->info("[TRACKING] Status unchanged for AWB {$order->delivery_partner_awb}, but updated timestamps and NDR data");
            }

            return true;
        }
        return false;
    }

    /**
     * Push lead to dialer software for NDR verification.
     *
     * @param Order $order
     * @param string $internalStatus
     * @return bool
     */
    private function pushToDialer(Order $order, string $internalStatus, $amazonRemarks = null): bool
    {
        try {
            $this->info("[TRACKING] DIALER_PUSH - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Initiating NDR verification"); // Explicit AWB logging
            
            // Configuration - you can move these to config files later
            $dialerConfig = [
                'url' => 'https://vervencr.contaquecloud.com/admin/leadpush',
                'username' => 'asnmcare.com', // Move to config
                'password' => '8sbY5YGbQ1FauqP36bpToF2j', // Move to config
                'campname' => 'DNR_AMAZE',
                'skillname' => 'OUTBOUND',
                'listname' => 'DNR_AMAZE_LIST'
            ];

            $phoneNumber = $order->mobile ?? '';

            // Handle multiple numbers separated by /
            if (strpos($phoneNumber, '/') !== false) {
                $numbers = explode('/', $phoneNumber);
                // Filter out empty strings and get first valid number
                $numbers = array_filter($numbers, function($num) {
                    return !empty(trim($num));
                });
                $phoneNumber = !empty($numbers) ? array_values($numbers)[0] : '';
            }

            $phoneNumber = trim($phoneNumber);

            // Validate phone number format (Indian phone numbers: 10 digits starting with 6-9)
            if (!preg_match('/^[6-9]\d{9}$/', $phoneNumber)) {
                $this->warn("[TRACKING] Invalid phone number format for AWB {$order->delivery_partner_awb}: '{$phoneNumber}'. Skipping dialer push.");
                return false;
            }

            // Prepare the data payload - standardized to match webhook structure
            $payload = [
                'campname' => $dialerConfig['campname'],
                'skillname' => $dialerConfig['skillname'],
                'listname' => $dialerConfig['listname'],
                'data' => [
                    [
                        'phonenumber' => $phoneNumber,
                        'trackingid' => $order->delivery_partner_awb ?? '',
                        'damobilenumber' => $order->pickup_location_contact_number ?? '',
                        'pincode' => $order->pincode ?? '',
                        'daname' => $order->customer_name ?? '',
                        'customename' => $order->consignee ?? '',
                        'customeraddress' => trim(($order->consignee_address ?? '') . ' ' . ($order->destination_city ?? '') . ' ' . ($order->pincode ?? '')),
                        'status' => 'NEW',
                        'receivableamount' => (float) ($order->collectable_value ?? 0),
                        'paymentmode' => $order->payment_mode ?? '',
                        'itemdescription' => $order->item_description ?? '',
                        'currentstatus' => $order->current_status ?? '',
                        'mappedstatus' => $order->mapped_status ?? $internalStatus,
                        'lastupdatedon' => $order->last_updated_on ?? Carbon::now()->format('Y-m-d H:i:s'),
                        'remarks' => $amazonRemarks ?? $order->remarks ?? '',
                        'calledcount' => true
                    ]
                ]
            ];

            // Retry configuration - same as webhook
            $maxRetries = 3;
            $retryDelay = 2; // seconds

            for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
                try {
                    $this->info("[TRACKING] Dialer push attempt {$attempt}/{$maxRetries} for AWB {$order->delivery_partner_awb}");

                    // Make the API call
                    $response = $this->client->post($dialerConfig['url'], [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Basic ' . base64_encode($dialerConfig['username'] . ':' . $dialerConfig['password'])
                        ],
                        'json' => $payload,
                        'timeout' => 30
                    ]);

                    $statusCode = $response->getStatusCode();
                    $responseBody = $response->getBody()->getContents();

                    if ($statusCode === 200) {
                        $this->info("[TRACKING] Dialer API success for AWB {$order->delivery_partner_awb} on attempt {$attempt}: {$responseBody}");
                        $this->info("[TRACKING] DIALER_SUCCESS - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - NDR verification initiated"); // Explicit success logging

                        // Update sent_to_dialer flag without changing updated_at timestamp
                        DB::table('orders')
                            ->where('id', $order->id)
                            ->update(['sent_to_dialer' => 1]);

                        $this->info("[TRACKING] Updated sent_to_dialer=1 for AWB {$order->delivery_partner_awb}");
                        $this->info(" -> NDR verification initiated for AWB: {$order->delivery_partner_awb}");
                        return true;
                    }

                    // Non-200 status code
                    $this->warn("[TRACKING] Dialer API returned status {$statusCode} for AWB {$order->delivery_partner_awb} on attempt {$attempt}: {$responseBody}");

                    // Retry if not the last attempt
                    if ($attempt < $maxRetries) {
                        $this->info("[TRACKING] Retrying after {$retryDelay} seconds...");
                        sleep($retryDelay);
                    }

                } catch (\Exception $e) {
                    $this->error("[TRACKING] Dialer API exception for AWB {$order->delivery_partner_awb} on attempt {$attempt}: " . $e->getMessage());
                    $this->error("[TRACKING] DIALER_ERROR - DELIVERY_PARTNER_AWB: {$order->delivery_partner_awb} - Error: " . $e->getMessage()); // Explicit error logging

                    // Retry if not the last attempt
                    if ($attempt < $maxRetries) {
                        $this->info("[TRACKING] Retrying after {$retryDelay} seconds...");
                        sleep($retryDelay);
                    } else {
                        // Last attempt failed - log as critical
                        $this->error("[TRACKING] CRITICAL: Dialer API failed for AWB {$order->delivery_partner_awb} after {$maxRetries} attempts: " . $e->getMessage());
                        $this->error("Dialer API failed for AWB {$order->delivery_partner_awb} after {$maxRetries} attempts: " . $e->getMessage());
                    }
                }
            }

            // All retries exhausted - log as critical
            $this->error("[TRACKING] CRITICAL: Failed to push AWB {$order->delivery_partner_awb} to dialer after {$maxRetries} attempts");
            return false;

        } catch (\Exception $e) {
            $this->error("[TRACKING] Unexpected error in pushToDialer for AWB {$order->delivery_partner_awb}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Check if the internal status requires NDR verification.
     *
     * @param string $internalStatus
     * @return bool
     */
    private function requiresNdrVerification($mappedStatus): bool
    {
        // Define which statuses should trigger NDR verification
        $ndrStatuses = [
            'BusinessClosed',
            'CustomerUnavailable',
            'OtpNotAvailable',
            'Damaged',
            'IncorrectItems',
            'NotRequired',
            'Rejected',
            'CancelledByRecipient',
            'AddressNotFound',
            'HazmatShipment',
            'Undeliverable'
        ];

        return $mappedStatus && isset($mappedStatus->partner_status) && in_array($mappedStatus->partner_status, $ndrStatuses, true);
    }

    /**
     * Gets a valid Access Token using write-through cache pattern
     * Automatically refreshes token before expiry to prevent 403 errors
     *
     * @return string
     * @throws \Exception
     */
    private function getAccessToken(): string
    {
        // Check if we have a valid token in memory with expiry check
        if ($this->accessToken && $this->tokenExpiresAt && time() < ($this->tokenExpiresAt - ($this->tokenRefreshBuffer * 60))) {
            $this->info("[TRACKING] Using in-memory token (expires in " . round(($this->tokenExpiresAt - time()) / 60, 1) . " minutes)");
            return $this->accessToken;
        }

        // Check cache for valid token
        $cachedTokenData = Cache::get('amazon_access_token_data');
        if ($cachedTokenData && isset($cachedTokenData['token'], $cachedTokenData['expires_at'])) {
            $bufferTime = ($this->tokenRefreshBuffer * 60);
            
            if (time() < ($cachedTokenData['expires_at'] - $bufferTime)) {
                $this->info("[TRACKING] Using cached token (expires in " . round(($cachedTokenData['expires_at'] - time()) / 60, 1) . " minutes)");
                $this->accessToken = $cachedTokenData['token'];
                $this->tokenExpiresAt = $cachedTokenData['expires_at'];
                return $this->accessToken;
            } else {
                $this->info("[TRACKING] Cached token expires soon, proactively refreshing...");
            }
        }

        // Token is expired or about to expire, refresh using write-through pattern
        return $this->refreshAccessTokenWriteThrough();
    }

    /**
     * Write-through token refresh - immediately updates cache and memory
     *
     * @param bool $forceRefresh Whether to force refresh even if cached token exists
     * @return string
     * @throws \Exception
     */
    private function refreshAccessTokenWriteThrough($forceRefresh = false): string
    {
        if ($forceRefresh) {
            $this->info("[TRACKING] Force refreshing Amazon access token due to API error");
            Cache::forget('amazon_access_token_data');
            $this->accessToken = null;
            $this->tokenExpiresAt = null;
        } else {
            $this->info("[TRACKING] Proactively refreshing Amazon access token (write-through pattern)");
        }

        // Validate required configuration
        $refreshToken = config('amazon.refresh_token');
        $clientId = config('amazon.client_id');
        $clientSecret = config('amazon.client_secret');

        if (empty($refreshToken) || empty($clientId) || empty($clientSecret)) {
            $missingConfigs = [];
            if (empty($refreshToken)) $missingConfigs[] = 'AMAZON_REFRESH_TOKEN';
            if (empty($clientId)) $missingConfigs[] = 'AMAZON_CLIENT_ID';
            if (empty($clientSecret)) $missingConfigs[] = 'AMAZON_CLIENT_SECRET';

            $errorMsg = 'Missing Amazon configuration: ' . implode(', ', $missingConfigs);
            $this->error("[TRACKING] CRITICAL: {$errorMsg}");
            throw new \Exception($errorMsg);
        }

        try {
            $response = $this->client->post('https://api.amazon.co.uk/auth/o2/token', [
                'form_params' => [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ],
                'timeout' => 30
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = $response->getBody()->getContents();
            
            $this->info("[TRACKING] Amazon token API response: Status {$statusCode}");

            if ($statusCode !== 200) {
                $this->error("[TRACKING] Amazon token API returned non-200 status: {$statusCode} - Response: {$responseBody}");
                throw new \Exception("Amazon token API returned status {$statusCode}");
            }

            $data = json_decode($responseBody, true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                $this->error("[TRACKING] Failed to parse Amazon token response as JSON: " . json_last_error_msg());
                throw new \Exception('Invalid JSON response from Amazon token API');
            }

            if (!empty($data['access_token'])) {
                // Calculate expiry time (Amazon tokens typically last 1 hour)
                $expiresIn = $data['expires_in'] ?? 3600; // Default to 1 hour if not provided
                $expiresAt = time() + $expiresIn;
                
                // Write-through: Immediately update both cache and memory
                $tokenData = [
                    'token' => $data['access_token'],
                    'expires_at' => $expiresAt,
                    'refreshed_at' => time()
                ];
                
                // Cache for slightly less than actual expiry to ensure buffer
                $cacheMinutes = floor($expiresIn / 60) - $this->tokenRefreshBuffer;
                Cache::put('amazon_access_token_data', $tokenData, $cacheMinutes);
                
                // Update in-memory variables
                $this->accessToken = $data['access_token'];
                $this->tokenExpiresAt = $expiresAt;
                
                $minutesUntilExpiry = round($expiresIn / 60, 1);
                $minutesUntilRefresh = round(($expiresAt - time() - ($this->tokenRefreshBuffer * 60)) / 60, 1);
                
                $this->info("[TRACKING] ✓ Write-through token refresh successful:");
                $this->info("[TRACKING]   → Token expires in: {$minutesUntilExpiry} minutes");
                $this->info("[TRACKING]   → Will refresh in: {$minutesUntilRefresh} minutes");
                $this->info("[TRACKING]   → Cached until: " . date('Y-m-d H:i:s', $expiresAt - ($this->tokenRefreshBuffer * 60)));
                
                return $this->accessToken;
            }

            $this->error("[TRACKING] Amazon token response missing access_token field: " . $responseBody);
            throw new \Exception('Amazon token response missing access_token field');

        } catch (\GuzzleHttp\Exception\RequestException $e) {
            $this->error("[TRACKING] CRITICAL: Amazon token API request failed: " . $e->getMessage());
            throw new \Exception('Failed to request Amazon access token: ' . $e->getMessage());
        } catch (\Exception $e) {
            $this->error("[TRACKING] CRITICAL: Unexpected error getting Amazon access token: " . $e->getMessage());
            throw $e;
        }
    }

    /**
     * Ensure we have a valid token with proactive refresh
     * This is the main entry point for write-through token management
     *
     * @return string
     * @throws \Exception
     */
    private function ensureValidToken(): string
    {
        try {
            return $this->getAccessToken();
        } catch (\Exception $e) {
            $this->error("[TRACKING] Failed to get valid token: " . $e->getMessage());
            
            // Attempt emergency refresh
            $this->info("[TRACKING] Attempting emergency token refresh...");
            try {
                return $this->refreshAccessTokenWriteThrough(true);
            } catch (\Exception $emergencyException) {
                $this->error("[TRACKING] CRITICAL: Emergency token refresh failed: " . $emergencyException->getMessage());
                throw new \Exception("Token management failed: " . $emergencyException->getMessage());
            }
        }
    }

    /**
     * Make a robust API call with write-through token management and exponential backoff retry
     *
     * @param string $awb
     * @return array|null Returns array with response_body and status_code on success, null on failure
     */
    private function makeRobustApiCall($awb)
    {
        // Enforce rate limiting between API calls
        $this->enforceRateLimit();
        
        $tokenRetryCount = 0;
        
        while ($tokenRetryCount < $this->maxTokenRetries) {
            $rateLimitRetryCount = 0;
            
            // Ensure we have a valid token using write-through pattern
            try {
                $this->accessToken = $this->ensureValidToken();
            } catch (\Exception $tokenException) {
                $this->error("[TRACKING] ✗ Failed to ensure valid token for AWB: {$awb} - " . $tokenException->getMessage());
                return null;
            }
            
            while ($rateLimitRetryCount < $this->maxRateLimitRetries) {
                try {
                    $this->info("[TRACKING] Making API call to Amazon Tracking API for AWB: {$awb} (Token retry: {$tokenRetryCount}, Rate limit retry: {$rateLimitRetryCount})");
                    
                    $response = $this->client->get('https://sellingpartnerapi-eu.amazon.com/shipping/v2/tracking', [
                        'headers' => [
                            'x-amz-access-token' => $this->accessToken,
                            'Accept' => 'application/json',
                        ],
                        'query' => [
                            'carrierId' => 'ATS',
                            'trackingId' => $awb,
                        ],
                        'timeout' => 30
                    ]);

                    // Record the API call time for rate limiting
                    $this->lastApiCallTime = microtime(true);

                    $statusCode = $response->getStatusCode();
                    $responseBody = $response->getBody()->getContents();

                    if ($statusCode === 200) {
                        $this->info("[TRACKING] ✓ Successful API call for AWB: {$awb}");
                        return [
                            'status_code' => $statusCode,
                            'response_body' => $responseBody
                        ];
                    } else {
                        $this->error("[TRACKING] API returned non-200 status {$statusCode} for AWB: {$awb}");
                        return null;
                    }

                } catch (\GuzzleHttp\Exception\ClientException $e) {
                    $response = $e->getResponse();
                    $statusCode = $response ? $response->getStatusCode() : 0;
                    $responseBody = $response ? $response->getBody()->getContents() : '';

                    if ($statusCode === 403) {
                        // Token expired - use write-through refresh
                        $this->error("[TRACKING] 403 Forbidden - Token expired for AWB: {$awb}. Using write-through refresh...");
                        
                        try {
                            // Force refresh using write-through pattern
                            $this->accessToken = $this->refreshAccessTokenWriteThrough(true);
                            $tokenRetryCount++;
                            $this->info("[TRACKING] ✓ Write-through token refresh successful. Retrying API call for AWB: {$awb}");
                            break; // Break out of rate limit retry loop to retry with new token
                        } catch (\Exception $tokenException) {
                            $this->error("[TRACKING] ✗ Write-through token refresh failed: " . $tokenException->getMessage());
                            $tokenRetryCount++;
                            if ($tokenRetryCount >= $this->maxTokenRetries) {
                                $this->error("[TRACKING] ✗ Maximum token refresh attempts reached for AWB: {$awb}");
                                return null;
                            }
                            break;
                        }
                        
                    } elseif ($statusCode === 429) {
                        // Rate limited, implement exponential backoff
                        $rateLimitRetryCount++;
                        
                        if ($rateLimitRetryCount >= $this->maxRateLimitRetries) {
                            $this->error("[TRACKING] ✗ Maximum rate limit retries reached for AWB: {$awb}");
                            return null;
                        }
                        
                        // Check if response contains Retry-After header
                        $retryAfter = $response ? $response->getHeader('Retry-After') : [];
                        $backoffTime = !empty($retryAfter) ? (int)$retryAfter[0] : pow(2, $rateLimitRetryCount);
                        
                        // Add jitter to prevent thundering herd
                        $jitter = (rand(0, 1000) / 1000);
                        $totalWaitTime = $backoffTime + $jitter;
                        
                        $this->error("[TRACKING] 429 Too Many Requests for AWB: {$awb}. Retrying in {$totalWaitTime}s (attempt {$rateLimitRetryCount}/{$this->maxRateLimitRetries})");
                        
                        // Check if we have a specific rate limit message
                        if ($response && strpos($responseBody, 'Request was throttled') !== false) {
                            $this->error("[TRACKING] Amazon API throttling detected - reducing request rate");
                            // Increase delay for future requests
                            $this->apiCallDelay = min($this->apiCallDelay * 1.5, 2000); // Cap at 2 seconds
                        }
                        
                        sleep($totalWaitTime);
                        continue; // Retry the same request
                        
                    } else {
                        // Other client errors (4xx)
                        $this->error("[TRACKING] Client error {$statusCode} for AWB: {$awb}: " . $e->getMessage());
                        $this->error("[TRACKING] Response body: " . substr($responseBody, 0, 500));
                        return null;
                    }

                } catch (\GuzzleHttp\Exception\ServerException $e) {
                    // Server errors (5xx) - retry with exponential backoff
                    $rateLimitRetryCount++;
                    
                    if ($rateLimitRetryCount >= $this->maxRateLimitRetries) {
                        $this->error("[TRACKING] ✗ Maximum server error retries reached for AWB: {$awb}");
                        return null;
                    }
                    
                    $backoffTime = pow(2, $rateLimitRetryCount) + (rand(0, 1000) / 1000);
                    $this->error("[TRACKING] Server error for AWB: {$awb}: " . $e->getMessage() . ". Retrying in {$backoffTime}s");
                    
                    sleep($backoffTime);
                    continue;
                    
                } catch (\GuzzleHttp\Exception\ConnectException $e) {
                    // Connection errors - retry with exponential backoff
                    $rateLimitRetryCount++;
                    
                    if ($rateLimitRetryCount >= $this->maxRateLimitRetries) {
                        $this->error("[TRACKING] ✗ Maximum connection error retries reached for AWB: {$awb}");
                        return null;
                    }
                    
                    $backoffTime = pow(2, $rateLimitRetryCount) + (rand(0, 1000) / 1000);
                    $this->error("[TRACKING] Connection error for AWB: {$awb}: " . $e->getMessage() . ". Retrying in {$backoffTime}s");
                    
                    sleep($backoffTime);
                    continue;
                    
                } catch (\Exception $e) {
                    $this->error("[TRACKING] ✗ Unexpected error for AWB: {$awb}: " . $e->getMessage());
                    return null;
                }
            }
            
            // If we've exhausted rate limit retries, move to next token retry
            if ($rateLimitRetryCount >= $this->maxRateLimitRetries) {
                $tokenRetryCount++;
                $this->error("[TRACKING] ✗ Rate limit retries exhausted for AWB: {$awb}, moving to token retry {$tokenRetryCount}");
            }
        }
        
        $this->error("[TRACKING] ✗ All retry attempts exhausted for AWB: {$awb}");
        return null;
    }

    /**
     * Enforce rate limiting between API calls
     */
    private function enforceRateLimit()
    {
        if ($this->lastApiCallTime === null) {
            return; // First API call, no need to wait
        }
        
        $timeSinceLastCall = (microtime(true) - $this->lastApiCallTime) * 1000; // Convert to milliseconds
        $timeToWait = $this->apiCallDelay - $timeSinceLastCall;
        
        if ($timeToWait > 0) {
            $waitSeconds = $timeToWait / 1000;
            $this->info("[TRACKING] Rate limiting: Waiting {$waitSeconds}s before next API call");
            usleep($timeToWait * 1000); // usleep expects microseconds
        }
    }

    /**
     * Get detailed token status for monitoring and debugging
     *
     * @return array
     */
    private function getTokenStatus(): array
    {
        $status = [
            'has_memory_token' => !empty($this->accessToken),
            'memory_expires_at' => $this->tokenExpiresAt,
            'memory_expires_in_minutes' => null,
            'has_cached_token' => false,
            'cache_expires_at' => null,
            'cache_expires_in_minutes' => null,
            'needs_refresh' => false,
            'is_expired' => false
        ];

        if ($this->tokenExpiresAt) {
            $status['memory_expires_in_minutes'] = round(($this->tokenExpiresAt - time()) / 60, 1);
            $status['is_expired'] = time() >= $this->tokenExpiresAt;
            $status['needs_refresh'] = time() >= ($this->tokenExpiresAt - ($this->tokenRefreshBuffer * 60));
        }

        $cachedTokenData = Cache::get('amazon_access_token_data');
        if ($cachedTokenData && isset($cachedTokenData['expires_at'])) {
            $status['has_cached_token'] = true;
            $status['cache_expires_at'] = $cachedTokenData['expires_at'];
            $status['cache_expires_in_minutes'] = round(($cachedTokenData['expires_at'] - time()) / 60, 1);
        }

        return $status;
    }

    /**
     * Log comprehensive token status for debugging
     */
    private function logTokenStatus()
    {
        $status = $this->getTokenStatus();
        
        $this->info("[TRACKING] 🔐 TOKEN STATUS REPORT:");
        $this->info("[TRACKING]   Memory Token: " . ($status['has_memory_token'] ? 'YES' : 'NO'));
        
        if ($status['has_memory_token']) {
            $memoryStatus = $status['is_expired'] ? 'EXPIRED' : ($status['needs_refresh'] ? 'NEEDS_REFRESH' : 'VALID');
            $this->info("[TRACKING]   Memory Status: {$memoryStatus} (expires in {$status['memory_expires_in_minutes']} min)");
        }
        
        $this->info("[TRACKING]   Cached Token: " . ($status['has_cached_token'] ? 'YES' : 'NO'));
        
        if ($status['has_cached_token']) {
            $this->info("[TRACKING]   Cache Status: expires in {$status['cache_expires_in_minutes']} min");
        }
        
        $this->info("[TRACKING]   Refresh Buffer: {$this->tokenRefreshBuffer} minutes");
        $this->info("[TRACKING]   Next Refresh: " . ($status['needs_refresh'] ? 'NOW' : 'NOT_NEEDED'));
    }

    /**
     * Cleanup token resources and log final status
     */
    private function cleanupTokenResources()
    {
        $this->info("[TRACKING] 🔐 FINAL TOKEN STATUS:");
        $this->logTokenStatus();
        
        // Optional: Could implement token revocation here if needed
        // For Amazon API, tokens auto-expire so cleanup is not strictly necessary
        
        $this->accessToken = null;
        $this->tokenExpiresAt = null;
        
        $this->info("[TRACKING] ✓ Token resources cleaned up");
    }

    /**
     * Ensure database connection is alive and reconnect if necessary
     *
     * @return bool
     */
    private function ensureDatabaseConnection()
    {
        try {
            // Test the connection with a simple query
            DB::connection()->getPdo();
            return true;
        } catch (\Exception $e) {
            $this->error("[TRACKING] Database connection lost: " . $e->getMessage());
            $this->info("[TRACKING] Attempting to reconnect to database...");
            
            try {
                // Force reconnection
                DB::reconnect();
                
                // Test the new connection
                DB::connection()->getPdo();
                $this->info("[TRACKING] ✓ Database reconnection successful");
                return true;
            } catch (\Exception $reconnectException) {
                $this->error("[TRACKING] ✗ Database reconnection failed: " . $reconnectException->getMessage());
                return false;
            }
        }
    }

    /**
     * Execute database operation with automatic reconnection
     *
     * @param callable $operation
     * @param int $maxRetries
     * @return mixed
     * @throws \Exception
     */
    private function executeWithDatabaseResilience(callable $operation, $maxRetries = 3)
    {
        $attempt = 0;
        
        while ($attempt < $maxRetries) {
            try {
                // Ensure connection is alive before operation
                if (!$this->ensureDatabaseConnection()) {
                    throw new \Exception("Database connection unavailable");
                }
                
                return $operation();
                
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
                
            } catch (\Exception $e) {
                // Non-database exceptions, re-throw immediately
                throw $e;
            }
        }
        
        throw new \Exception("Database operation failed after {$maxRetries} attempts");
    }

    /**
     * Provide intelligent fallback mapping for unmapped Amazon status codes
     * Based on common patterns in Amazon eventCode naming conventions
     *
     * @param string $amazonStatus
     * @return string
     */
    private function getIntelligentFallbackStatus($amazonStatus)
    {
        // Convert to uppercase for pattern matching
        $status = strtoupper($amazonStatus);
        
        // Pattern-based intelligent fallback mapping
        if (strpos($status, 'DELIVERED') !== false) {
            return 'Delivered';
        } elseif (strpos($status, 'PICKED') !== false || strpos($status, 'PICKUP') !== false) {
            return 'Picked Up';
        } elseif (strpos($status, 'OUT_FOR_DELIVERY') !== false || strpos($status, 'OFD') !== false) {
            return 'Out for Delivery';
        } elseif (strpos($status, 'IN_TRANSIT') !== false || strpos($status, 'TRANSIT') !== false) {
            return 'In Transit';
        } elseif (strpos($status, 'UNDELIVERED') !== false || strpos($status, 'FAILED') !== false) {
            return 'Undelivered';
        } elseif (strpos($status, 'EXCEPTION') !== false || strpos($status, 'ERROR') !== false) {
            return 'Exception';
        } elseif (strpos($status, 'CANCELLED') !== false || strpos($status, 'CANCEL') !== false) {
            return 'Cancelled';
        } elseif (strpos($status, 'RETURN') !== false || strpos($status, 'RTO') !== false) {
            return 'RTO Initiated';
        } elseif (strpos($status, 'LOST') !== false) {
            return 'Lost';
        } elseif (strpos($status, 'DAMAGED') !== false) {
            return 'Damaged';
        } elseif (strpos($status, 'HELD') !== false || strpos($status, 'HOLD') !== false) {
            return 'Held';
        } elseif (strpos($status, 'READY') !== false || strpos($status, 'SCHEDULED') !== false) {
            return 'Booked';
        } else {
            // Ultimate fallback for completely unknown patterns
            return 'Others';
        }
    }

    /**
     * Track unmapped status codes for monitoring and alerting
     * This helps identify new Amazon status codes that need mapping
     *
     * @param string $amazonStatus
     * @param string $awb
     * @param string $eventTime
     * @param string $location
     */
    private function trackUnmappedStatus($amazonStatus, $awb, $eventTime, $location)
    {
        // Log detailed information for debugging and mapping creation
        $this->error("[UNMAPPED_STATUS] Amazon eventCode requires mapping", [
            'eventCode' => $amazonStatus,
            'awb' => $awb,
            'eventTime' => $eventTime,
            'location' => $location,
            'timestamp' => now()->toDateTimeString(),
            'action_required' => 'Add this eventCode to status_mappings table'
        ]);
        
        $this->error("[TRACKING] UNMAPPED_STATUS - DELIVERY_PARTNER_AWB: {$awb} - Amazon Status: {$amazonStatus} - REQUIRES MAPPING"); // Explicit unmapped status logging
        
        // Could also store in database table for dashboard monitoring
        // Or send alert to monitoring system
        // Example: Slack notification, email alert, etc.
        
        // For now, we'll use Cache to count occurrences for monitoring
        $cacheKey = "unmapped_amazon_status_{$amazonStatus}";
        $count = Cache::get($cacheKey, 0) + 1;
        Cache::put($cacheKey, $count, 60 * 24); // Store for 24 hours
        
        if ($count <= 3) { // Log first 3 occurrences to avoid spam
            $this->error("[UNMAPPED_STATUS] eventCode '{$amazonStatus}' seen {$count} time(s) - ADD MAPPING URGENTLY!");
        }
    }

    /**
     * Cleanup lock file when command execution is finished
     */
    private function cleanupLockFile()
    {
        $lockFile = storage_path('app/locks/amazon_tracking.lock');
        $currentPid = getmypid();
        
        if (file_exists($lockFile)) {
            $lockContent = file_get_contents($lockFile);
            $lockData = json_decode($lockContent, true);
            
            // Only remove if this is our lock file
            if ($lockData && isset($lockData['pid']) && $lockData['pid'] == $currentPid) {
                unlink($lockFile);
                $this->info('[TRACKING] ✓ Lock file cleaned up successfully (PID: ' . $currentPid . ')');
            } else {
                $this->warn('[TRACKING] ⚠ Lock file belongs to another process. Not removing.');
            }
        }
    }
}
