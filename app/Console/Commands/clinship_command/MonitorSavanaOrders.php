<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use App\Order;
use App\Mail\SavanaNoOrdersAlert;

class MonitorSavanaOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'savana:monitor-orders';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Monitor SAVANA client orders and send alert if no orders created in the last hour';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $executionStartTime = microtime(true);
        $now = Carbon::now();

        // Define the monitoring window (last 1 hour)
        $checkFrom = $now->copy()->subHour();
        $checkTo = $now->copy();

        $this->info("[SAVANA_MONITOR] Starting SAVANA order monitoring check at " . $now->format('Y-m-d H:i:s'));
        $this->info("[SAVANA_MONITOR] Checking for orders from {$checkFrom->format('Y-m-d H:i:s')} to {$checkTo->format('Y-m-d H:i:s')}");

        try {
            // Check if any orders were created in the last hour from SAVANA client
            $ordersCount = Order::whereBetween('created_at', [$checkFrom, $checkTo])
                                ->whereIn('customer_name', ['savana', 'SAVANA'])
                                ->count();

            $this->info("[SAVANA_MONITOR] Found {$ordersCount} orders in the last hour");

            if ($ordersCount === 0) {
                // No orders found - trigger alert
                $this->warn("[SAVANA_MONITOR] ⚠️  ALERT: No orders found from SAVANA in the last hour!");

                // Get the last order from SAVANA (if any)
                $lastOrder = Order::whereIn('customer_name', ['savana', 'SAVANA'])
                                  ->orderBy('created_at', 'desc')
                                  ->first();

                // Calculate time since last order
                $timeSinceLastOrder = null;
                if ($lastOrder) {
                    $lastOrderTime = Carbon::parse($lastOrder->created_at);
                    $diffInMinutes = $lastOrderTime->diffInMinutes($now);
                    $diffInHours = $lastOrderTime->diffInHours($now);

                    if ($diffInHours > 24) {
                        $diffInDays = $lastOrderTime->diffInDays($now);
                        $timeSinceLastOrder = "{$diffInDays} days ago";
                    } elseif ($diffInHours > 0) {
                        $timeSinceLastOrder = "{$diffInHours} hours and " . ($diffInMinutes % 60) . " minutes ago";
                    } else {
                        $timeSinceLastOrder = "{$diffInMinutes} minutes ago";
                    }

                    $this->info("[SAVANA_MONITOR] Last order was created at: " . $lastOrder->created_at);
                    $this->info("[SAVANA_MONITOR] Time since last order: {$timeSinceLastOrder}");
                }

                // Prepare alert data
                $alertData = [
                    'alert_id' => 'SAVANA_ALERT_' . $now->format('YmdHis'),
                    'alert_time' => $now->format('Y-m-d H:i:s'),
                    'check_from' => $checkFrom->format('Y-m-d H:i:s'),
                    'check_to' => $checkTo->format('Y-m-d H:i:s'),
                    'orders_found' => 0,
                    'last_order' => $lastOrder ? [
                        'order_id' => $lastOrder->order_id,
                        'delivery_partner_awb' => $lastOrder->delivery_partner_awb,
                        'created_at' => $lastOrder->created_at,
                        'mapped_status' => $lastOrder->mapped_status,
                        'consignee' => $lastOrder->consignee,
                    ] : null,
                    'time_since_last_order' => $timeSinceLastOrder,
                    'environment' => app()->environment(),
                    'server_time' => $now->format('Y-m-d H:i:s'),
                    'next_check' => $now->copy()->addHour()->format('Y-m-d H:i:s'),
                ];

                // Send alert email
                $this->sendAlert($alertData);

                // Log the alert
                Log::warning("[SAVANA_MONITOR] No orders alert sent", [
                    'alert_id' => $alertData['alert_id'],
                    'check_window' => "{$checkFrom->format('Y-m-d H:i:s')} to {$checkTo->format('Y-m-d H:i:s')}",
                    'last_order_time' => $lastOrder ? $lastOrder->created_at : 'No previous orders',
                    'time_since_last_order' => $timeSinceLastOrder
                ]);

                $this->warn("[SAVANA_MONITOR] Alert email sent to it@asnmcare.com with CC to team");

            } else {
                // Orders found - all good
                $this->info("[SAVANA_MONITOR] ✅ SAVANA is active - {$ordersCount} orders created in the last hour");

                Log::info("[SAVANA_MONITOR] SAVANA activity normal", [
                    'orders_count' => $ordersCount,
                    'check_window' => "{$checkFrom->format('Y-m-d H:i:s')} to {$checkTo->format('Y-m-d H:i:s')}"
                ]);
            }

        } catch (\Exception $e) {
            // Log any exceptions that occur during monitoring
            $this->error("[SAVANA_MONITOR] ❌ ERROR during monitoring: " . $e->getMessage());

            Log::error("[SAVANA_MONITOR] Monitoring failed", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'file' => $e->getFile(),
                'line' => $e->getLine()
            ]);

            // Check if it's a MySQL connection error
            if (class_exists('App\Services\ApiErrorAlertService')) {
                \App\Services\ApiErrorAlertService::handleDatabaseError($e, [
                    'method' => 'MonitorSavanaOrders Command',
                    'customer_code' => 'SAVANA',
                    'order_number' => 'N/A (Monitoring)',
                    'awb_number' => 'N/A (Monitoring)',
                    'consignee_name' => 'SAVANA Order Monitoring',
                    'request_payload' => [
                        'command' => 'savana:monitor-orders',
                        'check_from' => $checkFrom->format('Y-m-d H:i:s'),
                        'check_to' => $checkTo->format('Y-m-d H:i:s')
                    ]
                ]);
            }
        }

        $executionEndTime = microtime(true);
        $executionTime = round($executionEndTime - $executionStartTime, 2);

        $this->info("[SAVANA_MONITOR] Monitoring check completed in {$executionTime} seconds");

        return 0;
    }

    /**
     * Send alert email to IT team
     *
     * @param array $alertData
     * @return void
     */
    private function sendAlert(array $alertData)
    {
        try {
            Mail::to('it@asnmcare.com')->send(new SavanaNoOrdersAlert($alertData));

            $this->info("[SAVANA_MONITOR] Alert email sent successfully");

        } catch (\Exception $e) {
            $this->error("[SAVANA_MONITOR] Failed to send alert email: " . $e->getMessage());

            Log::error("[SAVANA_MONITOR] Alert email failed", [
                'error' => $e->getMessage(),
                'alert_data' => $alertData
            ]);
        }
    }
}
