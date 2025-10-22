<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use App\Order;
use App\OrderUpdate;
use App\Services\StatusMapper;
use App\Services\TelegramNotificationService;
use App\Services\ApiErrorAlertService;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use GuzzleHttp\Client;
use DB;
use Illuminate\Support\Facades\Cache;

class ProcessAmazonWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $payload;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public $tries = 3;

    /**
     * The maximum number of seconds the job can run before timing out.
     *
     * @var int
     */
    public $timeout = 120;

    /**
     * The number of seconds to wait before retrying the job.
     * Array values: [first retry delay, second retry delay, third retry delay]
     *
     * @var array
     */
    public $backoff = [10, 30, 60];

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct(array $payload)
    {
        $this->payload = $payload;
    }
    
    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle(StatusMapper $statusMapper)
    {
        $jobStartTime = microtime(true);
        Log::info('[WEBHOOK] ================ WEBHOOK PROCESSING START ================');
        Log::info('[WEBHOOK] Job ID: ' . ($this->job->getJobId() ?? 'unknown'));
        Log::info('[WEBHOOK] Attempt: ' . $this->attempts() . '/' . $this->tries);
        Log::info('[WEBHOOK] Processing Amazon webhook');

        // Log the complete incoming payload for debugging
        Log::info('[WEBHOOK] INCOMING_PAYLOAD: ' . json_encode($this->payload, JSON_PRETTY_PRINT));

        // 1. Extract the nested 'detail' object from the payload.
        $detail = $this->payload['detail'] ?? null;
        if (!$detail) {
            Log::info('[WEBHOOK] ERROR: Payload missing "detail" object');
            Log::info('[WEBHOOK] AVAILABLE_KEYS: ' . implode(', ', array_keys($this->payload)));
            return;
        }

        Log::info('[WEBHOOK] DETAIL_OBJECT: ' . json_encode($detail, JSON_PRETTY_PRINT));

        // 2. Extract the tracking ID from webhook (webhook serves as notification trigger)
        $trackingId = $detail['trackingId'] ?? null;
        $webhookStatus = $detail['eventCode'] ?? null;
        $shipmentType = $detail['shipmentType'] ?? null;
        $webhookEventTime = $detail['eventTime'] ?? null;
        $webhookLocation = $detail['location'] ?? null;
        
        Log::info("[WEBHOOK] EXTRACTED_DATA:");
        Log::info("[WEBHOOK]   → Tracking ID: {$trackingId}");
        Log::info("[WEBHOOK]   → Webhook Status: {$webhookStatus}");
        Log::info("[WEBHOOK]   → Shipment Type: {$shipmentType}");
        Log::info("[WEBHOOK]   → Event Time: {$webhookEventTime}");
        Log::info("[WEBHOOK]   → Location: " . json_encode($webhookLocation));
        Log::info("[WEBHOOK] Webhook notification - AWB: {$trackingId} | Status: {$webhookStatus}");

        if (!$trackingId) {
            Log::info('[WEBHOOK] ERROR: Missing trackingId in payload');
            return;
        }

        // 3. Find the corresponding order in your database.
        Log::info("[WEBHOOK] SEARCHING_ORDER: Looking up order with AWB: {$trackingId}");
        $order = Order::where('delivery_partner_awb', $trackingId)->first();
        if (!$order) {
            Log::info("[WEBHOOK] ERROR: Order not found for AWB: {$trackingId}");
            Log::info("[WEBHOOK] SEARCH_DETAILS: Searched 'delivery_partner_awb' field in orders table");
            return;
        }

        Log::info("[WEBHOOK] ORDER_FOUND:");
        Log::info("[WEBHOOK]   → Order ID: {$order->id}");
        Log::info("[WEBHOOK]   → Current Status: {$order->current_status}");
        Log::info("[WEBHOOK]   → Mapped Status: {$order->mapped_status}");
        Log::info("[WEBHOOK]   → RTO Initiated: " . ($order->rto_initiated ? 'YES' : 'NO'));
        Log::info("[WEBHOOK]   → Consignee: {$order->consignee}");
        Log::info("[WEBHOOK]   → Mobile: {$order->mobile}");
        Log::info("[WEBHOOK]   → Payment Mode: {$order->payment_mode}");
        Log::info("[WEBHOOK]   → Created At: {$order->created_at}");
        Log::info("[WEBHOOK]   → Last Updated On: {$order->last_updated_on}");

        // Check if order has reached terminal status FIRST - prevent further updates (cheap check)
        $terminalStatuses = ['Delivered', 'RTO Delivered'];
        if (in_array($order->current_status, $terminalStatuses)) {
            Log::info("[WEBHOOK] TERMINAL_STATUS_CHECK: Order AWB {$trackingId} has terminal status '{$order->current_status}'. Ignoring webhook.");
            return;
        }

        Log::info("[WEBHOOK] TERMINAL_STATUS_CHECK: Order status '{$order->current_status}' is not terminal. Proceeding with processing.");

        // 4. Call Amazon API to get complete and authoritative shipment data
        Log::info("[WEBHOOK] API_CALL_INIT: Fetching data from Amazon API for AWB: {$trackingId}");
        $apiCallStartTime = microtime(true);
        $apiResult = $this->fetchShipmentDataFromAPI($order);
        $apiCallDuration = round((microtime(true) - $apiCallStartTime) * 1000, 2);
        
        Log::info("[WEBHOOK] API_CALL_RESULT:");
        Log::info("[WEBHOOK]   → Success: " . ($apiResult['success'] ? 'YES' : 'NO'));
        Log::info("[WEBHOOK]   → Duration: {$apiCallDuration} ms");
        
        if (!$apiResult['success']) {
            Log::info("[WEBHOOK] API_CALL_FAILED: Failed to fetch data from Amazon API for AWB: {$trackingId}");
            Log::info("[WEBHOOK]   → Error: " . $apiResult['error']);
            return;
        }

        Log::info("[WEBHOOK] API_CALL_SUCCESS: Successfully fetched data from Amazon API");
        Log::info("[WEBHOOK] API_RESPONSE_SIZE: " . strlen(json_encode($apiResult['data'])) . " bytes");
        Log::info("[WEBHOOK] API_RESPONSE_STRUCTURE: " . json_encode(array_keys($apiResult['data']), JSON_PRETTY_PRINT));

        // 5. Process the authoritative API data using the same logic as polling
        Log::info("[WEBHOOK] PROCESSING_INIT: Starting to process API response data");
        $processingStartTime = microtime(true);
        $processResult = $this->processApiResponse($order, $apiResult['data'], $statusMapper);
        $processingDuration = round((microtime(true) - $processingStartTime) * 1000, 2);
        
        Log::info("[WEBHOOK] PROCESSING_RESULT:");
        Log::info("[WEBHOOK]   → Success: " . ($processResult['success'] ? 'YES' : 'NO'));
        Log::info("[WEBHOOK]   → Order Updated: " . ($processResult['order_updated'] ? 'YES' : 'NO'));
        Log::info("[WEBHOOK]   → Events Processed: " . ($processResult['events_processed'] ?? 0));
        Log::info("[WEBHOOK]   → Location: " . ($processResult['location'] ?? 'N/A'));
        Log::info("[WEBHOOK]   → Duration: {$processingDuration} ms");
        
        if (isset($processResult['reason'])) {
            Log::info("[WEBHOOK]   → Reason: " . $processResult['reason']);
        }
        
        if ($processResult['success']) {
            Log::info("[WEBHOOK] PROCESSING_SUCCESS: Processing completed successfully for AWB: {$trackingId}");

            // Send Telegram notification if order was updated
            if ($processResult['order_updated']) {
                Log::info("[WEBHOOK] TELEGRAM_NOTIFICATION: Sending notification for updated order");
                try {
                    $telegramService = new TelegramNotificationService();
                    $telegramService->sendWebhookNotification(
                        'Amazon Webhook',
                        $trackingId,
                        $order->refresh()->current_status,
                        [
                            'consignee' => $order->consignee,
                            'mobile' => $order->mobile,
                            'location' => $processResult['location'] ?? 'Amazon Shipping'
                        ]
                    );
                    Log::info("[WEBHOOK] TELEGRAM_SUCCESS: Notification sent successfully");
                } catch (\Exception $e) {
                    Log::info("[WEBHOOK] TELEGRAM_FAILED: Failed to send Telegram notification for AWB {$trackingId}: " . $e->getMessage());
                }
            } else {
                Log::info("[WEBHOOK] TELEGRAM_SKIPPED: No notification sent - order not updated");
            }
        } else {
            Log::info("[WEBHOOK] PROCESSING_FAILED: Processing failed for AWB: {$trackingId}");
        }

        // Calculate and log total execution time
        $totalExecutionTime = round((microtime(true) - $jobStartTime) * 1000, 2);
        Log::info("[WEBHOOK] EXECUTION_SUMMARY:");
        Log::info("[WEBHOOK]   → Total Duration: {$totalExecutionTime} ms");
        Log::info("[WEBHOOK]   → API Call: {$apiCallDuration} ms");
        Log::info("[WEBHOOK]   → Processing: {$processingDuration} ms");
        Log::info("[WEBHOOK]   → Final Status: " . ($processResult['success'] ? 'SUCCESS' : 'FAILED'));
        Log::info('[WEBHOOK] ================ WEBHOOK PROCESSING END ================');
    }

    /**
     * Fetch shipment data from Amazon API for authoritative information
     *
     * @param Order $order
     * @return array
     */
    private function fetchShipmentDataFromAPI(Order $order)
    {
        Log::info("[WEBHOOK] API_FETCH_START: Starting Amazon API call for AWB: {$order->delivery_partner_awb}");
        
        try {
            // Get Amazon API access token
            Log::info("[WEBHOOK] TOKEN_REQUEST: Getting access token");
            $tokenStartTime = microtime(true);
            $accessToken = $this->getAccessToken();
            $tokenDuration = round((microtime(true) - $tokenStartTime) * 1000, 2);
            Log::info("[WEBHOOK] TOKEN_SUCCESS: Token obtained in {$tokenDuration} ms");

            // Initialize HTTP client with same configuration as polling
            $client = new Client([
                'timeout' => 30,
                'verify' => env('APP_ENV') === 'production' ? true : false
            ]);

            // Prepare API request details
            $apiUrl = 'https://sellingpartnerapi-eu.amazon.com/shipping/v2/tracking';
            $queryParams = [
                'carrierId' => 'ATS',
                'trackingId' => $order->delivery_partner_awb,
            ];

            Log::info("[WEBHOOK] API_REQUEST_DETAILS:");
            Log::info("[WEBHOOK]   → URL: {$apiUrl}");
            Log::info("[WEBHOOK]   → Carrier ID: ATS");
            Log::info("[WEBHOOK]   → Tracking ID: {$order->delivery_partner_awb}");
            Log::info("[WEBHOOK]   → Timeout: 30 seconds");

            // Call Amazon API to get complete shipment data
            Log::info("[WEBHOOK] HTTP_REQUEST: Making GET request to Amazon API");
            $httpStartTime = microtime(true);
            $response = $client->get($apiUrl, [
                'headers' => [
                    'x-amz-access-token' => $accessToken,
                    'Accept' => 'application/json',
                ],
                'query' => $queryParams,
                'timeout' => 30
            ]);
            $httpDuration = round((microtime(true) - $httpStartTime) * 1000, 2);

            $statusCode = $response->getStatusCode();
            $responseBody = $response->getBody()->getContents();
            $responseSize = strlen($responseBody);

            Log::info("[WEBHOOK] HTTP_RESPONSE:");
            Log::info("[WEBHOOK]   → Status Code: {$statusCode}");
            Log::info("[WEBHOOK]   → Response Size: {$responseSize} bytes");
            Log::info("[WEBHOOK]   → HTTP Duration: {$httpDuration} ms");

            if ($statusCode !== 200) {
                Log::info("[WEBHOOK] API_ERROR: Non-200 status code received");
                Log::info("[WEBHOOK]   → Response Body (first 500 chars): " . substr($responseBody, 0, 500));
                return [
                    'success' => false,
                    'error' => "API returned status {$statusCode}: " . substr($responseBody, 0, 200)
                ];
            }

            Log::info("[WEBHOOK] JSON_PARSE: Parsing response JSON");
            $data = json_decode($responseBody, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                Log::info("[WEBHOOK] JSON_ERROR: Failed to parse response JSON");
                Log::info("[WEBHOOK]   → JSON Error: " . json_last_error_msg());
                Log::info("[WEBHOOK]   → Raw Response (first 1000 chars): " . substr($responseBody, 0, 1000));
                return [
                    'success' => false,
                    'error' => "JSON parse error: " . json_last_error_msg()
                ];
            }

            Log::info("[WEBHOOK] API_RESPONSE_PARSED: Successfully parsed JSON response");
            Log::info("[WEBHOOK] RESPONSE_STRUCTURE: " . json_encode(array_keys($data), JSON_PRETTY_PRINT));
            
            // Log payload structure if it exists
            if (isset($data['payload'])) {
                Log::info("[WEBHOOK] PAYLOAD_STRUCTURE: " . json_encode(array_keys($data['payload']), JSON_PRETTY_PRINT));
                
                if (isset($data['payload']['eventHistory'])) {
                    $eventCount = count($data['payload']['eventHistory']);
                    Log::info("[WEBHOOK] EVENT_HISTORY_COUNT: {$eventCount} events found");
                    
                    // Log first and last event details for quick overview
                    if ($eventCount > 0) {
                        $firstEvent = $data['payload']['eventHistory'][0];
                        $lastEvent = end($data['payload']['eventHistory']);
                        
                        Log::info("[WEBHOOK] FIRST_EVENT: " . json_encode($firstEvent, JSON_PRETTY_PRINT));
                        Log::info("[WEBHOOK] LAST_EVENT: " . json_encode($lastEvent, JSON_PRETTY_PRINT));
                    }
                }
            }

            return [
                'success' => true,
                'data' => $data
            ];

        } catch (\Exception $e) {
            Log::info("[WEBHOOK] API_EXCEPTION: Exception during API call for AWB {$order->delivery_partner_awb}");
            Log::info("[WEBHOOK]   → Exception Class: " . get_class($e));
            Log::info("[WEBHOOK]   → Exception Message: " . $e->getMessage());
            Log::info("[WEBHOOK]   → Exception File: " . $e->getFile() . ":" . $e->getLine());
            
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Process API response data using the same logic as polling command
     *
     * @param Order $order
     * @param array $apiData
     * @param StatusMapper $statusMapper
     * @return array
     */
    private function processApiResponse(Order $order, array $apiData, StatusMapper $statusMapper)
    {
        $trackingId = $order->delivery_partner_awb;

        Log::info("[WEBHOOK] RESPONSE_PROCESSING_START: Processing API response for AWB: {$trackingId}");
        Log::info("[WEBHOOK] API_DATA_OVERVIEW: " . json_encode(array_keys($apiData), JSON_PRETTY_PRINT));

        $eventHistory = $apiData['payload']['eventHistory'] ?? [];

        if (empty($eventHistory)) {
            Log::info("[WEBHOOK] NO_EVENT_HISTORY: No event history found for AWB: {$trackingId}");
            Log::info("[WEBHOOK] PAYLOAD_STRUCTURE: " . json_encode($apiData['payload'] ?? [], JSON_PRETTY_PRINT));
            return [
                'success' => false,
                'order_updated' => false,
                'reason' => 'No event history found'
            ];
        }

        $eventCount = count($eventHistory);
        Log::info("[WEBHOOK] EVENT_HISTORY_FOUND: Found {$eventCount} events for AWB: {$trackingId}");

        // Log all events for comprehensive tracking
        Log::info("[WEBHOOK] ALL_EVENTS_OVERVIEW:");
        foreach ($eventHistory as $index => $event) {
            $eventCode = $event['eventCode'] ?? 'UNKNOWN';
            $eventTime = $event['eventTime'] ?? 'UNKNOWN';
            $eventLocation = $event['location'] ?? [];
            $locationStr = implode(', ', array_filter([
                $eventLocation['city'] ?? null,
                $eventLocation['stateOrRegion'] ?? null,
                $eventLocation['countryCode'] ?? null
            ])) ?: 'N/A';
            
            Log::info("[WEBHOOK]   Event " . ($index + 1) . "/{$eventCount}: {$eventCode} | {$eventTime} | {$locationStr}");
        }

        // Check terminal status before processing
        $terminalStatuses = ['Delivered', 'RTO Delivered'];
        if (in_array($order->current_status, $terminalStatuses)) {
            Log::info("[WEBHOOK] TERMINAL_STATUS_DETECTED: Order AWB {$trackingId} has terminal status. Skipping processing.");
            return [
                'success' => true,
                'order_updated' => false,
                'reason' => 'Terminal status reached'
            ];
        }

        Log::info("[WEBHOOK] STATUS_CHECK_PASSED: Order status '{$order->current_status}' allows processing");

        // Initialize tracking variables
        $ndrAttemptData = [];
        $hasPickedUpInHistory = false;
        $pickedUpEventTime = null;
        $statusChanges = [];
        $orderWasUpdated = false;
        $locationString = 'Amazon Shipping';
        $processedEvents = 0;
        $skippedEvents = 0;

        // Check for Picked Up event in history
        Log::info("[WEBHOOK] PICKUP_SCAN: Scanning for 'Picked Up' events in history");
        foreach ($eventHistory as $event) {
            $amazonStatus = $event['eventCode'] ?? null;
            $mappedStatus = $statusMapper->getInternalStatus('Amazon', $amazonStatus);
            $internalStatus = $mappedStatus ? $mappedStatus->internal_status : null;

            if ($internalStatus === 'Picked Up') {
                $hasPickedUpInHistory = true;
                $pickedUpEventTime = $event['eventTime'] ?? null;
                Log::info("[WEBHOOK] PICKUP_FOUND: Found 'Picked Up' event at {$pickedUpEventTime}");
                break;
            }
        }

        if (!$hasPickedUpInHistory) {
            Log::info("[WEBHOOK] PICKUP_NOT_FOUND: No 'Picked Up' event found in history");
        }

        // Process each event using the same logic as polling
        Log::info("[WEBHOOK] EVENT_PROCESSING_START: Processing {$eventCount} events");
        foreach ($eventHistory as $index => $event) {
            $eventNumber = $index + 1;
            Log::info("[WEBHOOK] PROCESSING_EVENT_{$eventNumber}: Starting event {$eventNumber}/{$eventCount}");
            Log::info("[WEBHOOK] EVENT_DATA_{$eventNumber}: " . json_encode($event, JSON_PRETTY_PRINT));
            
            $eventProcessResult = $this->processShipmentEvent($order, $event, $ndrAttemptData, $hasPickedUpInHistory, $pickedUpEventTime, $statusChanges);
            
            if ($eventProcessResult) {
                $orderWasUpdated = true;
                $processedEvents++;
                Log::info("[WEBHOOK] EVENT_{$eventNumber}_SUCCESS: Event processed successfully");
                
                // Extract location from the last processed event
                $locationData = $event['location'] ?? [];
                $locationParts = array_filter([
                    $locationData['city'] ?? null,
                    $locationData['stateOrRegion'] ?? null,
                    $locationData['countryCode'] ?? null
                ]);
                if (!empty($locationParts)) {
                    $locationString = implode(', ', $locationParts);
                    Log::info("[WEBHOOK] LOCATION_UPDATED: New location - {$locationString}");
                }
            } else {
                $skippedEvents++;
                Log::info("[WEBHOOK] EVENT_{$eventNumber}_SKIPPED: Event was not processed (duplicate/invalid/etc)");
            }
        }

        Log::info("[WEBHOOK] EVENT_PROCESSING_COMPLETE:");
        Log::info("[WEBHOOK]   → Total Events: {$eventCount}");
        Log::info("[WEBHOOK]   → Processed: {$processedEvents}");
        Log::info("[WEBHOOK]   → Skipped: {$skippedEvents}");
        Log::info("[WEBHOOK]   → Order Updated: " . ($orderWasUpdated ? 'YES' : 'NO'));

        // Update main order status with the latest event data if needed
        if (!empty($eventHistory) && $orderWasUpdated) {
            $latestEvent = end($eventHistory);
            Log::info("[WEBHOOK] MAIN_ORDER_UPDATE: Updating main order status with latest event");
            Log::info("[WEBHOOK] LATEST_EVENT: " . json_encode($latestEvent, JSON_PRETTY_PRINT));
            $mainUpdateResult = $this->updateMainOrderStatus($order, $latestEvent, $ndrAttemptData, $pickedUpEventTime);
            Log::info("[WEBHOOK] MAIN_ORDER_RESULT: " . ($mainUpdateResult ? 'SUCCESS' : 'FAILED'));
        } else {
            Log::info("[WEBHOOK] MAIN_ORDER_SKIPPED: No main order update needed");
        }

        Log::info("[WEBHOOK] RESPONSE_PROCESSING_COMPLETE: Finished processing API response");

        return [
            'success' => true,
            'order_updated' => $orderWasUpdated,
            'location' => $locationString,
            'events_processed' => $processedEvents
        ];
    }

    /**
     * Push lead to dialer software for NDR verification.
     *
     * @param Order $order
     * @param string $internalStatus
     * @param string|null $amazonRemarks
     * @return bool
     */
    private function pushToDialer($order, $internalStatus, $amazonRemarks = null)
    {
        // Validate phone number first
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
            Log::info("[WEBHOOK] Invalid phone number for AWB {$order->delivery_partner_awb}. Skipping dialer push.");
            return false;
        }

        // Configuration - you can move these to config files later
        $dialerConfig = [
            'url' => 'https://vervencr.contaquecloud.com/admin/leadpush',
            'username' => 'asnmcare.com', // Move to config
            'password' => '8sbY5YGbQ1FauqP36bpToF2j', // Move to config
            'campname' => 'DNR_AMAZE',
            'skillname' => 'OUTBOUND',
            'listname' => 'DNR_AMAZE_LIST'
        ];

        // Prepare the data payload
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

        // Retry configuration
        $maxRetries = 3;
        $retryDelay = 2; // seconds

        for ($attempt = 1; $attempt <= $maxRetries; $attempt++) {
            try {
                // Environment-aware HTTP client configuration
                $clientConfig = [
                    'timeout' => 30,
                    'verify' => env('APP_ENV') === 'production' ? true : false
                ];

                $client = new Client($clientConfig);

                // Make the API call
                $response = $client->post($dialerConfig['url'], [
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
                    // Update sent_to_dialer flag without changing updated_at timestamp
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update(['sent_to_dialer' => 1]);

                    return true;
                }

                // Non-200 status code
                Log::info("Dialer API unexpected status {$statusCode} for AWB {$order->delivery_partner_awb}");

                if ($attempt < $maxRetries) {
                    sleep($retryDelay);
                }

            } catch (\Exception $e) {
                Log::info("Dialer API exception for AWB {$order->delivery_partner_awb}: {$e->getMessage()}");

                if ($attempt < $maxRetries) {
                    sleep($retryDelay);
                }
            }
        }

        // All retries exhausted
        Log::info("[WEBHOOK] Failed to push AWB {$order->delivery_partner_awb} to dialer after {$maxRetries} attempts");
        return false;
    }

    /**
     * Copy of getAccessToken from FetchAmazonShipmentStatus.php
     * Gets a new Access Token from the Amazon Auth API.
     *
     * @return string
     * @throws \Exception
     */
    private function getAccessToken(): string
    {
        // Check if token exists in cache
        if (Cache::has('amazon_access_token_data')) {
            $cachedTokenData = Cache::get('amazon_access_token_data');
            if (isset($cachedTokenData['token'], $cachedTokenData['expires_at'])) {
                // Refresh 5 minutes before expiry to prevent 403 errors
                if (time() < ($cachedTokenData['expires_at'] - 300)) {
                    return $cachedTokenData['token'];
                }
            }
        }

        // Validate required configuration
        $refreshToken = config('amazon.refresh_token');
        $clientId = config('amazon.client_id');
        $clientSecret = config('amazon.client_secret');

        if (empty($refreshToken) || empty($clientId) || empty($clientSecret)) {
            Log::info("[WEBHOOK] Missing Amazon API configuration");
            throw new \Exception('Missing Amazon API configuration (refresh_token, client_id, or client_secret)');
        }

        try {
            $client = new Client(['timeout' => 30]);

            $response = $client->post('https://api.amazon.co.uk/auth/o2/token', [
                'form_params' => [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $refreshToken,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                ],
                'headers' => [
                    'Content-Type' => 'application/x-www-form-urlencoded',
                    'Accept' => 'application/json',
                ],
                'timeout' => 30,
            ]);

            $statusCode = $response->getStatusCode();
            $responseBody = $response->getBody()->getContents();
            
            if ($statusCode !== 200) {
                throw new \Exception("Token API returned status {$statusCode}: " . $responseBody);
            }

            $data = json_decode($responseBody, true);

            if (!isset($data['access_token'])) {
                Log::info("[WEBHOOK] Invalid token response format: " . json_encode($data));
                throw new \Exception('Invalid token response: missing access_token');
            }

            $accessToken = $data['access_token'];
            $expiresIn = $data['expires_in'] ?? 3600;
            $expiresAt = time() + $expiresIn;

            // Store token with expiry information for better cache management
            $tokenData = [
                'token' => $accessToken,
                'expires_at' => $expiresAt,
                'refreshed_at' => time()
            ];

            // Cache for 90% of its lifetime to ensure we refresh before expiry
            $cacheTime = max(1, floor($expiresIn * 0.9 / 60));
            Cache::put('amazon_access_token_data', $tokenData, $cacheTime);

            return $accessToken;

        } catch (\GuzzleHttp\Exception\RequestException $e) {
            Log::info("[WEBHOOK] Amazon token request failed: " . $e->getMessage());
            throw new \Exception('Failed to request Amazon access token: ' . $e->getMessage());
        } catch (\Exception $e) {
            Log::info("[WEBHOOK] Unexpected error during token request: " . $e->getMessage());
            throw new \Exception('Unexpected error during token request: ' . $e->getMessage());
        }
    }

    /**
     * Copy of processShipmentEvent from FetchAmazonShipmentStatus.php
     * Process a single shipment event from the event history.
     *
     * @param Order $order
     * @param array $event
     * @param array $ndrAttemptData
     * @param bool $hasPickedUpInHistory
     * @param string|null $pickedUpEventTime
     * @param array $statusChanges
     */
    private function processShipmentEvent(Order $order, array $event, &$ndrAttemptData = [], $hasPickedUpInHistory = false, $pickedUpEventTime = null, &$statusChanges = [])
    {
        $amazonStatus = $event['eventCode'] ?? null;
        $eventTimeRaw = $event['eventTime'] ?? null;
        
        Log::info("[WEBHOOK] EVENT_PROCESSING_START: Processing event for AWB {$order->delivery_partner_awb}");
        Log::info("[WEBHOOK] EVENT_DETAILS:");
        Log::info("[WEBHOOK]   → Amazon Status: {$amazonStatus}");
        Log::info("[WEBHOOK]   → Event Time: {$eventTimeRaw}");
        Log::info("[WEBHOOK]   → Has Picked Up in History: " . ($hasPickedUpInHistory ? 'YES' : 'NO'));
        
        if (!$amazonStatus) {
            Log::info("[WEBHOOK] EVENT_ERROR: Missing eventCode for AWB {$order->delivery_partner_awb} - skipping event");
            return false;
        }
        
        try {
            $eventTime = Carbon::parse($eventTimeRaw, 'UTC')->setTimezone('Asia/Kolkata');
            Log::info("[WEBHOOK]   → Parsed Event Time: " . $eventTime->format('Y-m-d H:i:s') . " Asia/Kolkata");
        } catch (\Exception $e) {
            Log::info("[WEBHOOK] TIME_PARSE_ERROR: Invalid eventTime format for AWB {$order->delivery_partner_awb}: {$eventTimeRaw}");
            Log::info("[WEBHOOK]   → Parse Error: " . $e->getMessage());
            return false;
        }
        
        $locationData = $event['location'] ?? [];
        $locationString = implode(', ', array_filter([
            $locationData['city'] ?? null,
            $locationData['stateOrRegion'] ?? null,
            $locationData['countryCode'] ?? null
        ]));
        $locationString = !empty($locationString) ? $locationString : 'N/A';
        Log::info("[WEBHOOK]   → Location: {$locationString}");

        // Get the mapped status first for duplicate check
        Log::info("[WEBHOOK] STATUS_MAPPING: Looking up status mapping for Amazon status: {$amazonStatus}");
        $mappedStatus = app(StatusMapper::class)->getInternalStatus('Amazon', $amazonStatus);
        
        if ($mappedStatus) {
            $internalStatus = $mappedStatus->internal_status ?? null;
            Log::info("[WEBHOOK]   → Mapped Successfully: '{$amazonStatus}' → '{$internalStatus}'");
            Log::info("[WEBHOOK]   → Description: " . ($mappedStatus->description ?? 'N/A'));
        } else {
            $internalStatus = null;
            Log::info("[WEBHOOK] STATUS_MAPPING_FAILED: No status mapping found for Amazon status: {$amazonStatus}");
        }

        if (!$internalStatus) {
            // CRITICAL: Provide intelligent fallback based on common Amazon eventCode patterns
            $internalStatus = $this->getIntelligentFallbackStatus($amazonStatus);
            Log::info("[WEBHOOK] FALLBACK_STATUS: UNMAPPED AMAZON STATUS for AWB {$order->delivery_partner_awb}: '{$amazonStatus}' - using fallback: '{$internalStatus}'");
            
            // Track unmapped statuses for monitoring
            $this->trackUnmappedStatus($amazonStatus, $order->delivery_partner_awb, $event['eventTime'] ?? 'unknown');
        }

        // Store original status before RTO prefix for dialer push decision
        $originalInternalStatus = $internalStatus;
        Log::info("[WEBHOOK]   → Original Internal Status (before RTO prefix): '{$originalInternalStatus}'");

        // Use database transaction with row locking to prevent race conditions (same as webhook)
        Log::info("[WEBHOOK] TRANSACTION_START: Starting database transaction with row lock");
        $transactionStartTime = microtime(true);
        
        $transactionResult = DB::transaction(function () use ($order, $event, &$internalStatus, $eventTime, $locationData, $mappedStatus, $amazonStatus, &$ndrAttemptData, $originalInternalStatus, $locationString) {

            Log::info("[WEBHOOK] ROW_LOCK: Acquiring lock on order record");
            // Lock the order row - other jobs processing same order must wait
            $order = Order::where('id', $order->id)->lockForUpdate()->first();

            // Re-check terminal status inside lock
            $terminalStatuses = ['Delivered', 'RTO Delivered'];
            if (in_array($order->current_status, $terminalStatuses)) {
                Log::info("[WEBHOOK] TERMINAL_CHECK_IN_LOCK: Order has terminal status '{$order->current_status}' - aborting");
                return ['success' => false, 'reason' => 'terminal_status'];
            }

            // Re-check duplicate inside the lock - prevent race condition
            Log::info("[WEBHOOK] DUPLICATE_CHECK: Checking for duplicate OrderUpdate records");
            $duplicateExists = OrderUpdate::where('order_id', $order->id)
                ->where('current_status', $internalStatus)
                ->where('created_at', $eventTime->format('Y-m-d H:i:s'))
                ->exists();

            if ($duplicateExists) {
                Log::info("[WEBHOOK] DUPLICATE_FOUND: Duplicate OrderUpdate exists - skipping");
                return ['success' => false, 'reason' => 'duplicate'];
            }

            Log::info("[WEBHOOK] DUPLICATE_CHECK_PASSED: No duplicate found, proceeding");

            // Handle shipmentType changes and update rto_initiated flag accordingly
            $shipmentType = $event['shipmentType'] ?? null;
            Log::info("[WEBHOOK] SHIPMENT_TYPE: {$shipmentType}");

            if ($shipmentType === 'RETURNS' && $order->rto_initiated !== 1) {
                $rtoInitiatedDate = $eventTime->format('Y-m-d');

                Log::info("[WEBHOOK] RTO_FLAG_UPDATE: Setting rto_initiated = 1 for shipmentType: {$shipmentType}");
                Log::info("[WEBHOOK]   → RTO Initiated Date: {$rtoInitiatedDate}");
                Log::info("[WEBHOOK]   → Event Time: " . $eventTime->format('Y-m-d H:i:s'));

                $updateResult = $order->update([
                    'rto_initiated' => 1,
                    'rto_initiated_on' => $rtoInitiatedDate
                ]);

                Log::info("[WEBHOOK] RTO_FLAG_RESULT: " . ($updateResult ? 'SUCCESS' : 'FAILED'));
                if ($updateResult) {
                    Log::info("[WEBHOOK] ✓ Successfully set RTO flag and date for AWB {$order->delivery_partner_awb}");
                } else {
                    Log::info("[WEBHOOK] ✗ Failed to set RTO flag and date for AWB {$order->delivery_partner_awb}");
                }
                $order->refresh();
            }

            // Status flow validation rules (Laravel 5.4 compatible)
            $currentStatus = $order->current_status;
            $shouldSkip = false;
            $skipReason = '';

            Log::info("[WEBHOOK] STATUS_VALIDATION: Checking transition '{$currentStatus}' → '{$internalStatus}'");

            // Rule 1: From 'Booked' can only go to 'Booked', 'Picked Up', or 'Pickup Cancelled'
            if ($currentStatus === 'Booked' && $internalStatus !== 'Booked' && $internalStatus !== 'Picked Up' && $internalStatus !== 'Pickup Cancelled') {
                $shouldSkip = true;
                $skipReason = "From 'Booked' can only transition to 'Booked', 'Picked Up', or 'Pickup Cancelled'";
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

            if ($shouldSkip) {
                Log::info("[WEBHOOK] INVALID_TRANSITION: {$skipReason}");
                return ['success' => false, 'reason' => 'invalid_transition'];
            }

            Log::info("[WEBHOOK] STATUS_VALIDATION_PASSED: Transition is valid");

            // Safety check: If current status in DB starts with "RTO" but rto_initiated flag is 0, set it to 1
            if ($order->rto_initiated != 1 && strpos($currentStatus, 'RTO') === 0) {
                Log::info("[WEBHOOK] SAFETY_CHECK: Found RTO status '{$currentStatus}' but rto_initiated was 0. Setting to 1");
                $order->update(['rto_initiated' => 1]);
                $order->refresh();
            }

            // Initialize NDR attempt data array
            $ndrAttemptData = [];

            // Check if this is truly a NEW attempt (status changed to Undelivered/Delivered)
            $isNewAttempt = ($order->current_status !== $internalStatus);
            Log::info("[WEBHOOK] ATTEMPT_CHECK: Is new attempt? " . ($isNewAttempt ? 'YES' : 'NO') . " ('{$order->current_status}' vs '{$internalStatus}')");

            // Store whether we need to push to dialer (will be done after transaction)
            $needsDialerPush = false;

            if($internalStatus === 'Undelivered') {
                Log::info("[WEBHOOK] NDR_PROCESSING: Processing Undelivered status");
                // Only count attempts and record dates for FORWARD shipments (not RTO)
                if ($order->rto_initiated != 1) {
                    Log::info("[WEBHOOK]   → Forward shipment - processing NDR attempt");
                    // Record NDR attempt dates (only for forward shipments)
                    if (empty($order->first_attempt_date)) {
                        $ndrAttemptData['first_attempt_date'] = $eventTime->format('Y-m-d');
                        $ndrAttemptData['first_attempt_remarks'] = $mappedStatus ? $mappedStatus->description : null;
                        Log::info("[WEBHOOK]   → Recording first attempt: " . $ndrAttemptData['first_attempt_date']);
                    } elseif (empty($order->second_attempt_date)) {
                        $ndrAttemptData['second_attempt_date'] = $eventTime->format('Y-m-d');
                        $ndrAttemptData['second_attempt_remarks'] = $mappedStatus ? $mappedStatus->description : null;
                        Log::info("[WEBHOOK]   → Recording second attempt: " . $ndrAttemptData['second_attempt_date']);
                    } elseif (empty($order->third_attempt_date)) {
                        $ndrAttemptData['third_attempt_date'] = $eventTime->format('Y-m-d') ;
                        $ndrAttemptData['third_attempt_remarks'] = $mappedStatus ? $mappedStatus->description : null;
                        Log::info("[WEBHOOK]   → Recording third attempt: " . $ndrAttemptData['third_attempt_date']);
                    }

                    // Only increment attempts if status actually changed to Undelivered (and not RTO)
                    if ($isNewAttempt) {
                        $deliveryAttemptedCount = ($order->no_of_attempts ?? 0) + 1;
                        Log::info("[WEBHOOK]   → Incrementing attempt count: " . ($order->no_of_attempts ?? 0) . " → {$deliveryAttemptedCount}");
                    } else {
                        $deliveryAttemptedCount = $order->no_of_attempts ?? 0;
                        Log::info("[WEBHOOK]   → Keeping attempt count: {$deliveryAttemptedCount}");
                    }

                    // Mark for dialer push (will be done after transaction commits)
                    $needsDialerPush = true;
                    Log::info("[WEBHOOK]   → Marked for dialer push");
                } else {
                    Log::info("[WEBHOOK]   → RTO shipment - not counting as delivery attempt");
                    // RTO Undelivered - do not count as delivery attempt
                    $deliveryAttemptedCount = $order->no_of_attempts ?? 0;
                }

            } elseif ($internalStatus === 'Delivered') {
                Log::info("[WEBHOOK] DELIVERY_PROCESSING: Processing Delivered status");
                // Only count attempts and record dates for FORWARD shipments (not RTO)
                if ($order->rto_initiated != 1) {
                    Log::info("[WEBHOOK]   → Forward shipment - processing delivery attempt");
                    // Record delivery attempt dates (only for forward shipments)
                    if (empty($order->first_attempt_date)) {
                        $ndrAttemptData['first_attempt_date'] = $eventTime->format('Y-m-d');
                        $ndrAttemptData['first_attempt_remarks'] = 'Order Delivered';
                        Log::info("[WEBHOOK]   → Recording first delivery attempt: " . $ndrAttemptData['first_attempt_date']);
                    } elseif (empty($order->second_attempt_date)) {
                        $ndrAttemptData['second_attempt_date'] = $eventTime->format('Y-m-d');
                        $ndrAttemptData['second_attempt_remarks'] = 'Order Delivered';
                        Log::info("[WEBHOOK]   → Recording second delivery attempt: " . $ndrAttemptData['second_attempt_date']);
                    } elseif (empty($order->third_attempt_date)) {
                        $ndrAttemptData['third_attempt_date'] = $eventTime->format('Y-m-d');
                        $ndrAttemptData['third_attempt_remarks'] = 'Order Delivered';
                        Log::info("[WEBHOOK]   → Recording third delivery attempt: " . $ndrAttemptData['third_attempt_date']);
                    }

                    // Only increment attempts if status actually changed to Delivered (and not RTO)
                    if ($isNewAttempt) {
                        $deliveryAttemptedCount = ($order->no_of_attempts ?? 0) + 1;
                        Log::info("[WEBHOOK]   → Incrementing attempt count for delivery: " . ($order->no_of_attempts ?? 0) . " → {$deliveryAttemptedCount}");
                    } else {
                        $deliveryAttemptedCount = $order->no_of_attempts ?? 0;
                        Log::info("[WEBHOOK]   → Keeping delivery attempt count: {$deliveryAttemptedCount}");
                    }
                } else {
                    Log::info("[WEBHOOK]   → RTO delivery - not counting as delivery attempt");
                    // RTO Delivered - do not count as delivery attempt
                    $deliveryAttemptedCount = $order->no_of_attempts ?? 0;
                }
            } else {
                Log::info("[WEBHOOK] OTHER_STATUS: Processing other status - keeping existing attempts");
                // For other statuses, keep existing attempts
                $deliveryAttemptedCount = $order->no_of_attempts ?? 0;
            }

            if($internalStatus === 'Picked Up'){
                $pickedUpDate = $eventTime->format('Y-m-d');
                Log::info("[WEBHOOK] PICKUP_DATE: Setting picked up date to {$pickedUpDate}");
            } else {
                $pickedUpDate = $order->intransit_on;
            }

            // Prepare remarks
            $remarks = ($mappedStatus ? ($mappedStatus->description ?? $internalStatus) : $internalStatus);
            Log::info("[WEBHOOK] REMARKS: '{$remarks}'");

            // Add RTO prefix if rto_initiated flag is set to 1
            if ($order->rto_initiated == 1 && $internalStatus !== 'RTO Initiated') {
                $internalStatus = 'RTO ' . $internalStatus;
                $remarks = 'RTO ' . $remarks;
                Log::info("[WEBHOOK] RTO_PREFIX: Applied RTO prefix - Status: '{$internalStatus}' | Remarks: '{$remarks}'");
            }

            // Create OrderUpdate record (duplicate check done early)
            Log::info("[WEBHOOK] ORDER_UPDATE_CREATE: Creating OrderUpdate record");
            $orderUpdateData = [
                'order_id' => $order->id,
                'location' => $locationString,
                'last_updated_by' => 'Amazon Shipping',
                'updated_source' => 'WebhookAPI', // Changed to indicate webhook triggered API call
                'current_status' => $internalStatus,
                'remarks' => $remarks,
                'created_at' => $eventTime->format('Y-m-d H:i:s'),
                'updated_at' => $eventTime->format('Y-m-d H:i:s'),
                'actual_updated_time' => Carbon::now()
            ];
            
            Log::info("[WEBHOOK] ORDER_UPDATE_DATA: " . json_encode($orderUpdateData, JSON_PRETTY_PRINT));
            
            $orderUpdateResult = OrderUpdate::create($orderUpdateData);
            Log::info("[WEBHOOK] ORDER_UPDATE_RESULT: " . ($orderUpdateResult ? 'SUCCESS' : 'FAILED') . " | ID: " . ($orderUpdateResult->id ?? 'N/A'));

            // Update the main order's current_status.
            Log::info("[WEBHOOK] MAIN_ORDER_UPDATE: Updating main order record");
            $updateData = [
                'current_status' => $internalStatus,
                'mapped_status' => $internalStatus,
                'remarks' => $remarks,
                'last_updated_by' => 'Amazon Shipping',
                'updated_source' => 'WebhookAPI', // Changed to indicate webhook triggered API call
                'last_updated_on' => $eventTime->toDateString(),
                'intransit_on' => $pickedUpDate,
                'no_of_attempts' => $deliveryAttemptedCount ?? $order->no_of_attempts,
                'updated_at' => $eventTime->format('Y-m-d H:i:s'),
                'actual_updated_time' => Carbon::now(),
            ];

            // Merge NDR attempt data if any exists
            if (!empty($ndrAttemptData)) {
                Log::info("[WEBHOOK] NDR_DATA_MERGE: Merging NDR attempt data");
                $updateData = array_merge($updateData, $ndrAttemptData);
            }

            // Handle delivery tracking - set delivered_on date
            if ($internalStatus === 'Delivered') {
                $updateData['delivered_on'] = $eventTime->format('Y-m-d');
                Log::info("[WEBHOOK] DELIVERY_DATE: Setting delivered_on to " . $updateData['delivered_on']);
            }

            Log::info("[WEBHOOK] MAIN_ORDER_DATA: " . json_encode($updateData, JSON_PRETTY_PRINT));
            $mainOrderResult = $order->update($updateData);
            Log::info("[WEBHOOK] MAIN_ORDER_RESULT: " . ($mainOrderResult ? 'SUCCESS' : 'FAILED'));

            return [
                'success' => true,
                'needsDialerPush' => $needsDialerPush,
                'originalInternalStatus' => $originalInternalStatus,
                'mappedStatus' => $mappedStatus
            ];

        }); // End of transaction
        
        $transactionDuration = round((microtime(true) - $transactionStartTime) * 1000, 2);
        Log::info("[WEBHOOK] TRANSACTION_COMPLETE: Duration {$transactionDuration} ms | Result: " . ($transactionResult['success'] ? 'SUCCESS' : 'FAILED'));

        // Push to dialer AFTER transaction commits (external API call should not be in transaction)
        if ($transactionResult['needsDialerPush'] ?? false) {
            Log::info("[WEBHOOK] DIALER_PUSH: Initiating dialer push");
            // Use original status before RTO prefix was applied (same pattern as polling)
            $dialerSuccess = $this->pushToDialer($order->refresh(), $transactionResult['originalInternalStatus'], $transactionResult['mappedStatus'] ? $transactionResult['mappedStatus']->description : null);

            if ($dialerSuccess) {
                Log::info("[WEBHOOK] DIALER_SUCCESS: Successfully pushed to dialer");
            } else {
                Log::info("[WEBHOOK] DIALER_FAILED: Failed to push AWB {$order->delivery_partner_awb} to dialer");
            }
        }

        Log::info("[WEBHOOK] EVENT_PROCESSING_END: " . ($transactionResult['success'] ? 'SUCCESS' : 'FAILED'));
        return $transactionResult['success'] ?? false;
    }

    /**
     * Copy of updateMainOrderStatus from FetchAmazonShipmentStatus.php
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

        $mappedStatus = app(StatusMapper::class)->getInternalStatus('Amazon', $amazonStatus);

        if ($mappedStatus) {
            $internalStatus = $mappedStatus->internal_status;
        } else {
            $internalStatus = $this->getIntelligentFallbackStatus($amazonStatus);
        }

        // Use the attempt count that was tracked during event processing
        $numberOfAttempts = $ndrAttemptData['attempt_count'] ?? 0;

        Log::info("[WEBHOOK] Attempt calculation for AWB {$order->delivery_partner_awb}: Current status='{$order->current_status}' | New status='{$internalStatus}' | Total attempts: {$numberOfAttempts}");

        // CRITICAL: Initialize delivery tracking - ALWAYS set delivered_on when status is Delivered
        if ($internalStatus === 'Delivered' || $internalStatus === 'RTO Delivered') {
            $deliveredOn = Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d');
            Log::info("[WEBHOOK] Setting delivered_on for AWB {$order->delivery_partner_awb}: {$deliveredOn} (Status: {$internalStatus})");
        } else {
            $deliveredOn = $order->delivered_on;
        }

        // Set intransit_on only once when Picked Up event is found
        if (empty($order->intransit_on)) {
            if (!empty($pickedUpEventDate)) {
                $pickedUpDate = Carbon::parse($pickedUpEventDate, 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d');
                Log::info("[WEBHOOK] Setting intransit_on for AWB {$order->delivery_partner_awb}: {$pickedUpDate}");
            } else {
                $pickedUpDate = $order->intransit_on;
            }
        } else {
            $pickedUpDate = $order->intransit_on;
            Log::info("[WEBHOOK] intransit_on already set for AWB {$order->delivery_partner_awb}: {$pickedUpDate}");
        }

        $mappedRemarks = app(StatusMapper::class)->getInternalRemarks('Amazon', $amazonStatus);
        if ($mappedRemarks) {
            $internalRemarks = $mappedRemarks->description;
        } else {
            $internalRemarks = $internalStatus;
        }

        if (!$internalRemarks) {
            $internalRemarks = $internalStatus;
        }

        // Add RTO prefix if rto_initiated flag is set to 1
        if ($internalStatus && $order->rto_initiated == 1 && $internalStatus !== 'RTO Initiated') {
            $internalStatus = 'RTO ' . $internalStatus;
            $internalRemarks = 'RTO ' . $internalRemarks;
        }

        // CRITICAL: Check if order has reached terminal status - prevent further updates
        $terminalStatuses = ['Delivered', 'RTO Delivered'];
        if (in_array($order->mapped_status, $terminalStatuses)) {
            Log::info("[WEBHOOK] Order AWB {$order->delivery_partner_awb} has terminal status '{$order->mapped_status}'. Skipping main order status update.");
            return false;
        }

        // Refresh order to get the latest status
        $order->refresh();

        // Status flow validation - prevent invalid transitions in main order update
        $currentStatus = $order->current_status;
        $shouldSkip = false;
        $skipReason = '';

        // Rule 1: From 'Booked' can only go to 'Booked', 'Picked Up', or 'Pickup Cancelled'
        if ($currentStatus === 'Booked' && $internalStatus !== 'Booked' && $internalStatus !== 'Picked Up' && $internalStatus !== 'Pickup Cancelled') {
            $shouldSkip = true;
            $skipReason = "From 'Booked' can only transition to 'Booked', 'Picked Up', or 'Pickup Cancelled'";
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
        $updateData = [];

        // If status transition is valid, include status fields
        if (!$shouldSkip && $internalStatus) {
            $updateData = [
                'current_status' => $internalStatus,
                'mapped_status' => $internalStatus,
                'remarks' => $internalRemarks,
                'last_updated_by' => 'Amazon Shipping',
                'updated_source' => 'WebhookAPI',
                'last_updated_on' => Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->toDateString(),
                'delivered_on' => $deliveredOn,
                'updated_at' => Carbon::parse($latestEvent['eventTime'], 'UTC')->setTimezone('Asia/Kolkata')->format('Y-m-d H:i:s'),
                'actual_updated_time' => Carbon::now()
            ];
        } else {
            Log::info("[WEBHOOK] Invalid status transition for AWB {$order->delivery_partner_awb}: '{$currentStatus}' -> '{$internalStatus}'. {$skipReason}");
        }

        // Always update intransit_on if we have a valid picked up date
        if (!empty($pickedUpDate)) {
            $updateData['intransit_on'] = $pickedUpDate;
        }

        // Only update if there's data to update
        if (!empty($updateData)) {
            $updateResult = $order->update($updateData);
            Log::info("[WEBHOOK] Main order status update for AWB {$order->delivery_partner_awb}: " . ($updateResult ? 'SUCCESS' : 'FAILED'));
            return $updateResult;
        }
        return false;
    }

    /**
     * Get intelligent fallback status for unmapped Amazon statuses
     */
    private function getIntelligentFallbackStatus($amazonStatus)
    {
        // Amazon eventCode patterns to intelligent fallbacks
        $fallbackMap = [
            // Pickup patterns
            'PickedUp' => 'Picked Up',
            'PICKED_UP' => 'Picked Up',
            'OriginScanned' => 'Picked Up',
            'ORIGIN_SCANNED' => 'Picked Up',
            
            // Transit patterns
            'InTransit' => 'In Transit',
            'IN_TRANSIT' => 'In Transit',
            'InTransitAtPickupFacility' => 'In Transit',
            'InTransitAtDeliveryFacility' => 'In Transit',
            'ArrivedAtFacility' => 'In Transit',
            'DepartedFromFacility' => 'In Transit',
            
            // Out for delivery patterns
            'OutForDelivery' => 'Out For Delivery',
            'OUT_FOR_DELIVERY' => 'Out For Delivery',
            'ArrivedAtDestinationFacility' => 'Out For Delivery',
            
            // Delivery patterns
            'Delivered' => 'Delivered',
            'DELIVERED' => 'Delivered',
            'DeliveredToRecipient' => 'Delivered',
            'SuccessfulDelivery' => 'Delivered',
            
            // Undelivered patterns
            'Undelivered' => 'Undelivered',
            'UNDELIVERED' => 'Undelivered',
            'DeliveryAttemptFailed' => 'Undelivered',
            'UndeliveredDueToNoAccess' => 'Undelivered',
            'AddressUndeliverable' => 'Undelivered',
            'RecipientUnavailable' => 'Undelivered',
            
            // RTO patterns
            'RTOInitiated' => 'RTO Initiated',
            'RTO_INITIATED' => 'RTO Initiated',
            'ReturnToSender' => 'RTO Initiated',
            'RTOInTransit' => 'RTO In Transit',
            'RTODelivered' => 'RTO Delivered',
            'RTO_DELIVERED' => 'RTO Delivered',
            
            // Lost/Damage patterns
            'Lost' => 'Lost',
            'LOST' => 'Lost',
            'Damaged' => 'Damaged',
            'DAMAGED' => 'Damaged',
        ];

        if (isset($fallbackMap[$amazonStatus])) {
            return $fallbackMap[$amazonStatus];
        }

        // Pattern-based matching as fallback
        $statusLower = strtolower($amazonStatus);
        
        if (strpos($statusLower, 'pick') !== false || strpos($statusLower, 'origin') !== false) {
            return 'Picked Up';
        }
        if (strpos($statusLower, 'transit') !== false || strpos($statusLower, 'facility') !== false) {
            return 'In Transit';
        }
        if (strpos($statusLower, 'delivery') !== false && strpos($statusLower, 'out') !== false) {
            return 'Out For Delivery';
        }
        if (strpos($statusLower, 'delivered') !== false && strpos($statusLower, 'rto') === false) {
            return 'Delivered';
        }
        if (strpos($statusLower, 'undelivered') !== false || strpos($statusLower, 'failed') !== false) {
            return 'Undelivered';
        }
        if (strpos($statusLower, 'rto') !== false) {
            if (strpos($statusLower, 'delivered') !== false) {
                return 'RTO Delivered';
            }
            return 'RTO Initiated';
        }
        if (strpos($statusLower, 'lost') !== false) {
            return 'Lost';
        }
        if (strpos($statusLower, 'damage') !== false) {
            return 'Damaged';
        }

        // Ultimate fallback
        return 'In Transit';
    }



    /**
     * Handle a job failure after all retry attempts are exhausted.
     *
     * @param \Throwable $exception
     * @return void
     */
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

        // Store in custom webhook_failures table for easier tracking
        try {
            DB::table('webhook_failures')->insert([
                'tracking_id' => $trackingId,
                'carrier' => 'Amazon',
                'payload' => json_encode($this->payload),
                'error_message' => $exception->getMessage(),
                'error_class' => get_class($exception),
                'error_file' => $exception->getFile(),
                'error_line' => $exception->getLine(),
                'attempts' => $this->attempts(),
                'failed_at' => Carbon::now(),
                'created_at' => Carbon::now()
            ]);

            Log::info("[WEBHOOK] Failure recorded in webhook_failures table for AWB {$trackingId}");
        } catch (\Exception $e) {
            Log::info("[WEBHOOK] Failed to insert into webhook_failures table: " . $e->getMessage());
            // Don't throw - we don't want to cause additional failures
        }
    }



    /**
     * Track unmapped status codes for monitoring and alerting
     * This helps identify new Amazon status codes that need mapping
     *
     * @param string $amazonStatus
     * @param string $awb
     * @param string $eventTime
     */
    private function trackUnmappedStatus($amazonStatus, $awb, $eventTime)
    {
        // Log detailed information for debugging and mapping creation
        Log::info("[UNMAPPED_STATUS] Amazon eventCode requires mapping", [
            'eventCode' => $amazonStatus,
            'awb' => $awb,
            'eventTime' => $eventTime,
            'source' => 'webhook',
            'timestamp' => now()->toDateTimeString(),
            'action_required' => 'Add this eventCode to status_mappings table'
        ]);
        
        // Use Cache to count occurrences for monitoring
        $cacheKey = "unmapped_amazon_status_{$amazonStatus}";
        $count = Cache::get($cacheKey, 0) + 1;
        Cache::put($cacheKey, $count, 60 * 24); // Store for 24 hours
        
        if ($count <= 3) { // Log first 3 occurrences to avoid spam
            Log::info("[UNMAPPED_STATUS] eventCode '{$amazonStatus}' seen {$count} time(s) - ADD MAPPING URGENTLY!");
        }
    }
}
