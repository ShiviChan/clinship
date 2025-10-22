<?php

namespace App\Jobs;

use App\Order;
use App\OrderUpdate;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\RequestException;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class ProcessAndPushOrderToAmazon implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $orderId;
    protected $amazonRefreshToken;
    protected $amazonClientId;
    protected $amazonClientSecret;

    public $tries = 3;

    /**
     * Create a new job instance.
     *
     * @return void
     */
    public function __construct($orderId, $refreshToken, $clientId, $clientSecret)
    {
        $this->orderId = $orderId;
        $this->amazonRefreshToken = $refreshToken;
        $this->amazonClientId = $clientId;
        $this->amazonClientSecret = $clientSecret;
    }

    /**
     * Execute the job.
     *
     * @return void
     */
    public function handle()
    {
        $order = Order::find($this->orderId);
        if (!$order) {
            Log::error("Order with ID {$this->orderId} not found. Job cannot proceed.");
            return;
        }

        try {
            Log::info("Processing Order :", ['order' => json_encode($order)]);

            if ($order->push_status != 'pending_submission') {
                Log::info("Skipping API push for Order ID: {$this->orderId}. Status is not 'pending_submission'.");
                return;
            }

            // Use the secure SSL verification method
            $client = new Client([
               'verify' => storage_path('ssl/cacert.pem'),
               'connect_timeout' => 10,
            ]);

            $accessToken = $this->getAccessToken($client);
            $amazonPayload = $this->buildAmazonPayload($order);

            Log::info("Pushing Order ID {$this->orderId} to Amazon with payload: " . json_encode($amazonPayload));

            $response = $client->post('https://sellingpartnerapi-eu.amazon.com/shipping/v2/oneClickShipment', [
                'headers' => [
                    'x-amz-access-token' => $accessToken,
                    'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                    'Content-Type' => 'application/json',
                ],
                'json' => $amazonPayload,
            ]);

            $rawResponseBody = $response->getBody()->getContents();
            $responseBody = json_decode($rawResponseBody, true);
            
            // --- Success Path ---
            $payload = $responseBody['payload'] ?? [];
            $carrierName = $payload['carrier']['name'] ?? null;
            $packageDetails = $payload['packageDocumentDetails'][0] ?? [];
            $trackingId = $packageDetails['trackingId'] ?? null;
            $labelContents = $packageDetails['packageDocuments'][0]['contents'] ?? null;

            OrderUpdate::create([
                'order_id' => $this->orderId,
                'location' => "Delhi",
                'last_updated_by' => 'Clinsip',
                'current_status' => 'Booked',
                'remarks' => 'Order booked'
            ]);

            $order->update([
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'last_updated_by' => 'Clinsip',
                'delivery_partner' => $carrierName,
                'push_status' => 'submitted_to_amazon',
                'delivery_partner_awb' => $trackingId,
                'label' => $labelContents,
                'prev_status' => '',
                'current_status' => 'Booked',
                'mapped_status' => 'Booked',
                'mapped_codes' => 'PENP',
                'remarks' => 'Order booked',
                'amazon_raw_response' => null // Set to null on success
            ]);

            Log::info("SUCCESS: Pushed Order ID {$this->orderId} to Amazon. Shipment ID: " . $trackingId);

        } catch (\Throwable $e) { // Catching Throwable is more robust
            Log::error("Failed to process Amazon shipment for Order ID {$this->orderId}: " . $e->getMessage());
            
            $updateData = ['push_status' => 'pending_submission'];

            // Check if the exception is a Guzzle exception and has a response body
            if ($e instanceof \GuzzleHttp\Exception\RequestException && $e->hasResponse()) {
                // This will capture the raw JSON error string from Amazon
                $updateData['amazon_raw_response'] = $e->getResponse()->getBody()->getContents();
            }

            $order->update($updateData);
            
            $this->fail($e);
        }
    }

    /**
     * Gets a new Access Token from the Amazon Auth API using Guzzle.
     *
     * @param Client $client
     * @return string
     * @throws \Exception
     */
    private function getAccessToken(Client $client): string
    {
        if (Cache::has('amazon_access_token')) {
            Log::info("Using cached Amazon Access Token.");
            return Cache::get('amazon_access_token');
        }
        try {
            $response = $client->post('https://api.amazon.co.uk/auth/o2/token', [
                'form_params' => [
                    'grant_type' => 'refresh_token',
                    'refresh_token' => $this->amazonRefreshToken,
                    'client_id' => $this->amazonClientId,
                    'client_secret' => $this->amazonClientSecret,
                ],
            ]);

            $data = json_decode($response->getBody()->getContents(), true);
            
            if (!empty($data['access_token'])) {
                Cache::put('amazon_access_token', $data['access_token'], 59);
                return $data['access_token'];
            }
        } catch (RequestException $e) {
            $responseBody = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : 'No response body';
            throw new \Exception('Could not retrieve Amazon Access Token (RequestException): ' . $responseBody);
        }

        throw new \Exception('Could not retrieve Amazon Access Token. Response was invalid.');
    }

    /**
     * Maps our Order model data to the array structure required by Amazon's API.
     *
     * @param Order $order
     * @return array
     */
    private function buildAmazonPayload(Order $order): array
    {
        $phoneNumber = explode('/', $order->mobile)[0];
        $phoneNumber = trim($phoneNumber);
        $requestAttributes = ['PACKAGE_CLIENT_REFERENCE_ID'];
        if (strtoupper($order->payment_mode) === 'COD') {
            $requestAttributes[] = 'COLLECT_ON_DELIVERY_AMOUNT';
        }

        $orderWeight = $order->weight ?: 0;
        // $orderPcs = $order->pcs ?: 1;
        $orderPcs = 1;

        $shipFromAddress = [
            'name' => $order->pickup_location_name,
            'addressLine1' => substr(trim($order->pickup_location_address), 0, 60),
            'addressLine2' => substr(trim($order->pickup_location_address), 0, 60),
            'addressLine3' => '',
            'companyName' => $order->pickup_location_name,
            'stateOrRegion' => $order->pickup_location_state,
            'city' => $order->pickup_location_city,
            'countryCode' => 'IN',
            'postalCode' => $order->pickup_location_pincode,
            'phoneNumber' => $order->pickup_location_contact_number,
            'email' => 'contact@clinship.com',
        ];

        $payload = [
            'shipTo' => [
                'name' => $order->consignee,
                'addressLine1' => substr(trim($order->consignee_address), 0, 60),
                'addressLine2' => substr(trim($order->consignee_address), 0, 60),
                'addressLine3' => '',
                'companyName' => $order->consignee,
                'stateOrRegion' => $order->state,
                'city' => $order->destination_city,
                'countryCode' => 'IN',
                'postalCode' => $order->pincode,
                'phoneNumber' => $phoneNumber,
                'email' => 'customer@example.com',
            ],
            'shipFrom' => $shipFromAddress,
            'returnTo' => $shipFromAddress,
            'packages' => [
                [
                    'dimensions' => [
                        'length' => (float) $order->length,
                        'width' => (float) $order->width,
                        'height' => (float) $order->height,
                        'unit' => 'CENTIMETER',
                    ],
                    'weight' => [
                        'unit' => 'GRAM',
                        'value' => (int) ($orderWeight * 1000),
                    ],
                    'insuredValue' => [
                        'value' => (float) $order->price,
                        'unit' => 'INR',
                    ],
                    'isHazmat' => false,
                    'sellerDisplayName' => $order->customer_name,
                    "charges" => [
                        [
                            "amount" => [
                                "value" => (float) $order->price,
                                "unit" => "INR"
                            ],
                            "chargeType"=> "TAX"
                        ]
                    ],
                    'packageClientReferenceId' => $order->order_id,
                    'items' => [
                        [
                            'itemValue' => [
                                'value' => (float) $order->price,
                                'unit' => 'INR',
                            ],
                            'description' => $order->item_description,
                            'itemIdentifier' => $order->order_id . '-item-1',
                            'quantity' => (int) $orderPcs,
                            'weight' => [
                                'unit' => 'GRAM',
                                'value' => (int) ($order->weight * 1000),
                            ],
                            'isHazmat' => false,
                            'productType' => substr($order->item_description, 0, 10),
                            'invoiceDetails' => [
                                'invoiceNumber' => $order->order_id,
                                'invoiceDate' => \Carbon\Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'),
                            ],
                        ],
                    ],
                ],
            ],
            'taxDetails' => [
                [
                    'taxType' => 'GST',
                    'taxRegistrationNumber' => 'anbp1234'
                ]
            ],
            'channelDetails' => [
                'channelType' => 'EXTERNAL',
            ],
            'serviceSelection' => [
                'serviceId' => ['SWA-IN-OA']
            ],
            'labelSpecifications' => [
                'format' => 'PDF',
                'size' => ['width' => 4, 'length' => 6, 'unit' => 'INCH'],
                'requestedLabelCustomization' => [
                    'requestAttributes' => $requestAttributes
                ],
                'dpi' => 203,
                'pageLayout' => 'DEFAULT',
                'needFileJoining' => false,
                'requestedDocumentTypes' => ['LABEL']
            ]
        ];

        if (strtoupper($order->payment_mode) == 'COD') {
            $payload['valueAddedServiceDetails'] = [
                [
                    'id' => 'CollectOnDelivery',
                    'amount' => [
                        'unit' => 'INR',
                        'value' => (float) $order->collectable_value,
                    ],
                ],
            ];
        }

        return $payload;
    }
}

