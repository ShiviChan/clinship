<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class RestoreOrderTimestamps extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:restore-timestamps {--chunk=100 : Number of orders to process in each chunk}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Restore updated_at timestamps in orders table using the latest order_updates record';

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
        $chunkSize = $this->option('chunk');
        $this->info('Restoring updated_at timestamps for orders affected by PopulateIntransitOn command...');

        // Target ALL orders that have updated_at from today (when PopulateIntransitOn was run)
        // This catches all orders that were touched by the command, regardless of intransit_on value
        $today = Carbon::today()->format('Y-m-d');

        $affectedOrders = Order::whereDate('updated_at', $today)->count();

        $this->info("Found {$affectedOrders} orders with updated_at from today (likely affected by PopulateIntransitOn).");

        if ($affectedOrders == 0) {
            $this->info('No orders found with today\'s updated_at timestamp.');
            return 0;
        }

        // Ask for confirmation before proceeding
        if (!$this->confirm("This will restore updated_at timestamps for {$affectedOrders} orders. Do you want to continue?")) {
            $this->info('Operation cancelled.');
            return 0;
        }

        $processedCount = 0;
        $updatedCount = 0;
        $noHistoryCount = 0;
        $errorCount = 0;

        // Process ALL orders with today's updated_at in chunks
        Order::whereDate('updated_at', $today)
            ->chunk($chunkSize, function ($orders) use (&$processedCount, &$updatedCount, &$noHistoryCount, &$errorCount, $affectedOrders) {
            foreach ($orders as $order) {
                $processedCount++;

                try {
                    // Find the latest order_updates record for this order
                    $latestUpdate = OrderUpdate::where('order_id', $order->id)
                        ->orderBy('created_at', 'desc')
                        ->first();

                    if ($latestUpdate) {
                        // Use raw SQL to update without triggering Eloquent timestamps
                        DB::table('orders')
                            ->where('id', $order->id)
                            ->update([
                                'updated_at' => $latestUpdate->created_at
                            ]);

                        $updatedCount++;

                        if ($processedCount % 50 === 0) {
                            $this->line("✅ Restored AWB: {$order->delivery_partner_awb} to {$latestUpdate->created_at}");
                        }
                    } else {
                        $noHistoryCount++;

                        if ($processedCount % 50 === 0) {
                            $this->warn("⚠️  No order history found for AWB: {$order->delivery_partner_awb}");
                        }
                    }

                    // Show progress every 100 orders
                    if ($processedCount % 100 === 0) {
                        $percentage = round(($processedCount / $affectedOrders) * 100, 2);
                        $this->info("Progress: {$processedCount}/{$affectedOrders} ({$percentage}%) - Updated: {$updatedCount}, No History: {$noHistoryCount}");
                    }

                } catch (\Exception $e) {
                    $errorCount++;
                    $this->error("❌ Error processing order ID {$order->id} (AWB: {$order->delivery_partner_awb}): " . $e->getMessage());
                    Log::error("RestoreOrderTimestamps failed for order ID {$order->id}: " . $e->getMessage());
                }
            }
        });

        $this->info("\n=== FINAL SUMMARY ===");
        $this->info("Total orders processed: {$processedCount}");
        $this->info("Successfully restored timestamps: {$updatedCount}");
        $this->info("No order history found: {$noHistoryCount}");
        $this->info("Errors encountered: {$errorCount}");

        if ($updatedCount > 0) {
            $this->info("✅ Successfully restored updated_at timestamps for {$updatedCount} orders!");
        }

        return 0;
    }
}