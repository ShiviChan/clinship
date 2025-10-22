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
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use GuzzleHttp\Client;

class ProcessAmazonNdrWebhook implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $payload;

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
        Log::info('[NDR-WEBHOOK] Amazon NDR webhook hit with payload: ' . json_encode($this->payload));

        // 1. Extract the nested 'detail' object from the payload.
        $detail = $this->payload['detail'] ?? null;
        if (!$detail) {
            // FIX: Pass an empty array to the logger if payload is null to prevent fatal error.
            Log::warning('Amazon webhook payload is missing the "detail" object.', $this->payload ?: []);
            return;
        }

        // 2. Extract the necessary data from the 'detail' object.
        $trackingId = $detail['trackingId'] ?? null;
        $amazonStatus = $detail['shipmentStatus'] ?? null;
        $amazonRemarks = $detail['reasonCode'] ?? null;
        try {
            $eventTime = Carbon::parse($detail['eventTime'], 'UTC')->setTimezone('Asia/Kolkata');
        } catch (\Exception $e) {
            Log::error("Invalid eventTime format for AWB {$trackingId}: " . ($detail['eventTime'] ?? 'null'));
            return;
        }
        
        if (!$trackingId || !$amazonStatus) {
            // FIX: Pass an empty array to the logger if payload is null to prevent fatal error.
            Log::warning('Amazon webhook "detail" object is missing trackingId or shipmentStatus.', $this->payload ?: []);
            return;
        }

        // 3. Find the corresponding order in your database.
        $order = Order::where('delivery_partner_awb', $trackingId)->first();
        if (!$order) {
            Log::warning("Received webhook for an unknown trackingId: {$trackingId}");
            return;
        }

        // 4. Use the StatusMapper to translate the status.
        $mappedStatus = $statusMapper->getInternalStatus('Amazon', $amazonStatus);

        if ($mappedStatus) {
            $internalStatus = $mappedStatus->internal_status ?? null;
        } else {
            $internalStatus = null;
        }
            
        if (!$internalStatus) {
            Log::warning("Unmapped Amazon status from webhook: {$amazonStatus}");
            $internalStatus = 'Others';
        }

        $updateExists = OrderUpdate::where('order_id', $order->id)
            ->where('current_status', $internalStatus)
            ->where('created_at', $eventTime->format('Y-m-d H:i:s'))
            ->exists();

        if (!$updateExists) {
            Log::info("[NDR-WEBHOOK] Creating new OrderUpdate for AWB {$trackingId}");
            OrderUpdate::create([
                'order_id' => $order->id,
                'location' => 'Amazon Shipping',
                'last_updated_by' => 'Amazon Shipping',
                'updated_source' => 'NDRWebhook',
                'current_status' => $internalStatus,
                'remarks' => $amazonRemarks ?? null,
                'created_at' => $eventTime->format('Y-m-d H:i:s'),
                'updated_at' => $eventTime->format('Y-m-d H:i:s'),
                'actual_updated_time' => Carbon::now()
            ]);
            
            // 5.1 Push to dialer for NDR verification (all NDR webhooks require dialer push)
            Log::info("[NDR-WEBHOOK] NDR webhook hit - pushing to dialer for AWB {$trackingId}...");
            $this->pushToDialer($order, $internalStatus, $amazonRemarks);
        } else {
            Log::info("[NDR-WEBHOOK] OrderUpdate already exists for AWB {$trackingId}, status: {$internalStatus} - skipping NDR check");
        }

        // 6. Update the main order's current_status and track NDR attempts
        $updateData = [
            'current_status' => $internalStatus,
            'mapped_status' => $internalStatus,
            'remarks' => $amazonRemarks ?? null,
            'last_updated_by' => 'Amazon Shipping',
            'updated_source' => 'NDRWebhook',
            'last_updated_on' => $eventTime->toDateString(),
            'updated_at' => $eventTime->format('Y-m-d H:i:s'),
            'actual_updated_time' => Carbon::now(),
        ];

        // Track NDR attempts (all webhook hits are NDR events)
        $eventDate = $eventTime->format('Y-m-d');

        if (empty($order->first_attempt_date)) {
            $updateData['first_attempt_date'] = $eventDate;
            $updateData['first_attempt_remarks'] = $amazonRemarks;
            Log::info("[NDR-WEBHOOK] Recording FIRST NDR attempt for AWB {$trackingId}");
        } elseif (empty($order->second_attempt_date)) {
            $updateData['second_attempt_date'] = $eventDate;
            $updateData['second_attempt_remarks'] = $amazonRemarks;
            Log::info("[NDR-WEBHOOK] Recording SECOND NDR attempt for AWB {$trackingId}");
        } elseif (empty($order->third_attempt_date)) {
            $updateData['third_attempt_date'] = $eventDate;
            $updateData['third_attempt_remarks'] = $amazonRemarks;
            Log::info("[NDR-WEBHOOK] Recording THIRD NDR attempt for AWB {$trackingId}");
        } else {
            Log::info("[NDR-WEBHOOK] All three NDR attempts already recorded for AWB {$trackingId}");
        }

        $order->update($updateData);

        Log::info("[NDR-WEBHOOK] Successfully processed for AWB {$trackingId}. New status: {$internalStatus}");

        // 7. Send Telegram notification
        try {
            $telegramService = new TelegramNotificationService();
            $notificationType = 'Amazon NDR Webhook (Dialer Push)';
            $telegramService->sendWebhookNotification(
                $notificationType,
                $trackingId,
                $internalStatus,
                [
                    'consignee' => $order->consignee,
                    'mobile' => $order->mobile,
                    'location' => 'Amazon Shipping'
                ]
            );
        } catch (\Exception $e) {
            Log::error("Failed to send Telegram notification for AWB {$trackingId}: " . $e->getMessage());
        }
    }

    /**
     * Push lead to dialer software for NDR verification.
     *
     * @param Order $order
     * @param string $internalStatus
     * @param string|null $amazonRemarks
     * @return bool
     */
    private function pushToDialer(Order $order, string $internalStatus, ?string $amazonRemarks = null): bool
    {
        Log::info("[NDR-WEBHOOK] pushToDialer method called for AWB {$order->delivery_partner_awb}, status: {$internalStatus}");

        try {
            // Environment-aware HTTP client configuration
            $clientConfig = ['timeout' => 30];
            
            // Disable SSL verification only in local environment
            // if (app()->environment('local')) {
            //     $clientConfig['verify'] = false;
            // }
            
            $client = new Client($clientConfig);
            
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
            if (strpos($phoneNumber, '/') !== false) {
                $phoneNumber = explode('/', $phoneNumber)[0];
            }
            $phoneNumber = trim($phoneNumber);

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

            Log::info("[NDR-WEBHOOK] Pushing to dialer for AWB {$order->delivery_partner_awb} with payload: " . json_encode($payload));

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
                Log::info("Dialer API success for AWB {$order->delivery_partner_awb}: {$responseBody}");
                return true;
            } else {
                Log::warning("Dialer API unexpected status {$statusCode} for AWB {$order->delivery_partner_awb}: {$responseBody}");
                return false;
            }

        } catch (\Exception $e) {
            Log::error("Failed to push to dialer for AWB {$order->delivery_partner_awb}: " . $e->getMessage());
            return false;
        }
    }

}
