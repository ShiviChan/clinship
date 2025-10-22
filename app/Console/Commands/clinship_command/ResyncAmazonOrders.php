<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Artisan;
use DB;

class ResyncAmazonOrders extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:resync-orders {awb?* : Optional AWB numbers to resync specific orders} {--dry-run : Show what would be reset without actually resetting}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset all non-terminal Amazon orders to Booked status and resync with Amazon tracking API';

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
        $isDryRun = $this->option('dry-run');
        $specificAwbs = $this->argument('awb');

        Log::info('');
        Log::info('################################################################################');
        Log::info('[RESYNC] ' . ($isDryRun ? 'DRY RUN - ' : '') . 'Starting Amazon Order Resync Process');
        Log::info('################################################################################');

        if ($isDryRun) {
            $this->info('[RESYNC] DRY RUN MODE - No changes will be made');
        }

        if (!empty($specificAwbs)) {
            $this->info('[RESYNC] Filtering by specific AWBs: ' . implode(', ', $specificAwbs));
            Log::info('[RESYNC] Filtering by specific AWBs: ' . implode(', ', $specificAwbs));
        }

        // Query to find orders to resync
        $query = "
            SELECT
                o.id,
                o.delivery_partner_awb,
                o.mapped_status as order_status,
                o.updated_at as order_updated_at,
                o.created_at as order_created_at
            FROM orders o
            WHERE o.delivery_partner = 'Amazon Shipping'
                AND o.mapped_status IN ('Delivered', 'RTO Delivered')
                AND o.delivery_partner_awb IS NOT NULL
        ";

        // Add AWB filter if specific AWBs provided
        if (!empty($specificAwbs)) {
            $awbPlaceholders = implode(',', array_fill(0, count($specificAwbs), '?'));
            $query .= " AND o.delivery_partner_awb IN ({$awbPlaceholders})";
        }

        $query .= " ORDER BY o.id ASC";

        try {
            // Execute query with AWB parameters if provided
            if (!empty($specificAwbs)) {
                $mismatchedOrders = DB::select($query, $specificAwbs);
            } else {
                $mismatchedOrders = DB::select($query);
            }

            if (empty($mismatchedOrders)) {
                $this->info('[RESYNC] No orders found to resync. All orders are in terminal status!');
                Log::info('[RESYNC] EXECUTION COMPLETED - No orders to resync');
                Log::info('################################################################################');
                return 0;
            }

            $totalCount = count($mismatchedOrders);
            $this->info("[RESYNC] Found {$totalCount} orders to resync (all non-terminal Amazon orders)");
            Log::info("[RESYNC] Found {$totalCount} orders needing resync:");

            // Log the orders to be resynced
            foreach ($mismatchedOrders as $mismatch) {
                Log::info("[RESYNC]   - AWB: {$mismatch->delivery_partner_awb} | Current Status: {$mismatch->order_status}");
            }

            if ($isDryRun) {
                $this->info('[RESYNC] DRY RUN - Would reset and resync ' . $totalCount . ' orders');
                Log::info('[RESYNC] DRY RUN COMPLETED - No changes made');
                Log::info('################################################################################');
                return 0;
            }

            // Process each order: Reset then immediately resync
            $this->info('[RESYNC] Processing ' . $totalCount . ' orders (reset + resync each order individually)...');
            Log::info('[RESYNC] Starting reset and resync process for ' . $totalCount . ' orders');

            $resetCount = 0;
            $resyncCount = 0;
            $resetErrors = 0;
            $resyncErrors = 0;

            foreach ($mismatchedOrders as $index => $mismatch) {
                $orderNum = $index + 1;
                $awb = $mismatch->delivery_partner_awb;
                $orderId = $mismatch->id;
                $orderCreatedAt = $mismatch->order_created_at;

                Log::info('--------------------------------------------------------------------------------');
                Log::info("[RESYNC] Processing order {$orderNum}/{$totalCount} - AWB: {$awb}");
                $this->info("[RESYNC] [{$orderNum}/{$totalCount}] Processing AWB: {$awb}");

                // STEP 1: Reset the order
                try {
                    DB::beginTransaction();

                    // Find the order
                    $order = Order::find($orderId);

                    if (!$order) {
                        Log::warning("[RESYNC] Order ID {$orderId} (AWB: {$awb}) not found during reset");
                        $resetErrors++;
                        DB::rollback();
                        continue;
                    }

                    // Reset order status and fields WITHOUT updating updated_at
                    $order->timestamps = false; // Disable automatic timestamps
                    $order->current_status = 'Booked';
                    $order->mapped_status = 'Booked';
                    $order->no_of_attempts = 0;
                    $order->first_attempt_date = null;
                    $order->first_attempt_remarks = null;
                    $order->second_attempt_date = null;
                    $order->second_attempt_remarks = null;
                    $order->third_attempt_date = null;
                    $order->third_attempt_remarks = null;
                    $order->last_updated_on = null;
                    $order->last_updated_by = null;
                    $order->delivered_on = null;
                    $order->rto_initiated = 0;
                    $order->rto_initiated_on = null;
                    $order->intransit_on = null;
                    $order->cod_remittance_id = null;
                    $order->updated_at = $orderCreatedAt; // Set to created_at
                    $order->save();
                    $order->timestamps = true; // Re-enable timestamps

                    // Delete order_updates records after the first 'Booked' status
                    $bookedUpdate = OrderUpdate::where('order_id', $orderId)
                        ->where('current_status', 'Booked')
                        ->orderBy('created_at', 'asc')
                        ->orderBy('id', 'asc')
                        ->first();

                    if ($bookedUpdate) {
                        $deletedCount = OrderUpdate::where('order_id', $orderId)
                            ->where('created_at', '>', $bookedUpdate->created_at)
                            ->delete();

                        Log::info("[RESYNC]   ✓ Reset complete: Deleted {$deletedCount} order_updates after Booked status");
                    } else {
                        // If no 'Booked' status found, delete all order_updates except the first one
                        $firstUpdate = OrderUpdate::where('order_id', $orderId)
                            ->orderBy('created_at', 'asc')
                            ->orderBy('id', 'asc')
                            ->first();

                        if ($firstUpdate) {
                            $deletedCount = OrderUpdate::where('order_id', $orderId)
                                ->where('id', '!=', $firstUpdate->id)
                                ->delete();

                            // Update the first record to 'Booked' if not already
                            if ($firstUpdate->current_status !== 'Booked') {
                                $firstUpdate->current_status = 'Booked';
                                $firstUpdate->save();
                            }

                            Log::info("[RESYNC]   ✓ Reset complete: No Booked status found. Deleted {$deletedCount} updates, kept first record as Booked");
                        } else {
                            Log::info("[RESYNC]   ✓ Reset complete: No order_updates found");
                        }
                    }

                    DB::commit();
                    $resetCount++;
                    $this->info("[RESYNC]   ✓ Reset successful");

                } catch (\Exception $e) {
                    DB::rollback();
                    $resetErrors++;
                    Log::error("[RESYNC]   ✗ Reset failed: " . $e->getMessage());
                    $this->error("[RESYNC]   ✗ Reset failed: " . $e->getMessage());
                    continue; // Skip resync if reset failed
                }

                // STEP 2: Immediately resync this order with Amazon
                try {
                    Log::info("[RESYNC]   → Resyncing with Amazon...");
                    $this->info("[RESYNC]   → Resyncing with Amazon...");

                    // Call the tracking command for this specific AWB
                    $exitCode = Artisan::call('amazon:track-shipments', [
                        'awb' => [$awb]
                    ]);

                    if ($exitCode === 0) {
                        $resyncCount++;
                        Log::info("[RESYNC]   ✓ Resync complete for AWB: {$awb}");
                        $this->info("[RESYNC]   ✓ Resync successful");
                    } else {
                        $resyncErrors++;
                        Log::warning("[RESYNC]   ✗ Resync failed with exit code {$exitCode} for AWB: {$awb}");
                        $this->warn("[RESYNC]   ✗ Resync failed (exit code: {$exitCode})");
                    }

                } catch (\Exception $e) {
                    $resyncErrors++;
                    Log::error("[RESYNC]   ✗ Resync error for AWB {$awb}: " . $e->getMessage());
                    $this->error("[RESYNC]   ✗ Resync error: " . $e->getMessage());
                }
            }

            // Summary
            $executionTime = round(microtime(true) - $executionStartTime, 2);
            $this->info('');
            $this->info('=== RESYNC SUMMARY ===');
            $this->info("Total orders found: {$totalCount}");
            $this->info("Successfully reset: {$resetCount}");
            $this->info("Successfully resynced: {$resyncCount}");
            $this->info("Reset errors: {$resetErrors}");
            $this->info("Resync errors: {$resyncErrors}");
            $this->info("Execution time: {$executionTime} seconds");

            Log::info('');
            Log::info('[RESYNC] === EXECUTION SUMMARY ===');
            Log::info("[RESYNC] Total orders found: {$totalCount}");
            Log::info("[RESYNC] Successfully reset: {$resetCount}");
            Log::info("[RESYNC] Successfully resynced: {$resyncCount}");
            Log::info("[RESYNC] Reset errors: {$resetErrors}");
            Log::info("[RESYNC] Resync errors: {$resyncErrors}");
            Log::info("[RESYNC] Execution time: {$executionTime} seconds");
            Log::info('[RESYNC] EXECUTION COMPLETED SUCCESSFULLY');
            Log::info('################################################################################');

            return 0;

        } catch (\Exception $e) {
            $this->error('[RESYNC] Fatal error: ' . $e->getMessage());
            Log::error('[RESYNC] FATAL ERROR: ' . $e->getMessage());
            Log::error('[RESYNC] Stack trace: ' . $e->getTraceAsString());
            Log::info('################################################################################');
            return 1;
        }
    }
}
