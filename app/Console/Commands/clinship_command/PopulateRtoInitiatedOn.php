<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class PopulateRtoInitiatedOn extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:populate-rto-initiated-on {awb?* : Specific AWB numbers to process (optional, processes all if not provided)} {--chunk=100 : Number of orders to process in each chunk}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate rto_initiated_on field for orders where rto_initiated=1 but rto_initiated_on is null, using first RTO status date from order_updates';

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
        $awbNumbers = $this->argument('awb');
        $chunkSize = $this->option('chunk');

        if (!empty($awbNumbers)) {
            $this->info('Populating rto_initiated_on field for specific AWB numbers: ' . implode(', ', $awbNumbers));
        } else {
            $this->info('Populating rto_initiated_on field for all RTO orders with null values...');
        }

        // Build query based on whether specific AWBs are provided
        $query = Order::where('rto_initiated', 1);

        if (!empty($awbNumbers)) {
            $query->whereIn('delivery_partner_awb', $awbNumbers);
        } else {
            $query->whereNull('rto_initiated_on');
        }

        $totalOrders = $query->count();

        if (!empty($awbNumbers)) {
            $this->info("Found {$totalOrders} RTO orders matching provided AWB numbers.");
        } else {
            $this->info("Found {$totalOrders} RTO orders with null rto_initiated_on field.");
        }

        if ($totalOrders == 0) {
            $this->info('No orders found to process.');
            return 0;
        }

        $processedCount = 0;
        $updatedCount = 0;
        $notFoundCount = 0;
        $errorCount = 0;
        $skippedCount = 0;

        // Process orders in chunks to avoid memory issues
        $query->chunk($chunkSize, function ($orders) use (&$processedCount, &$updatedCount, &$notFoundCount, &$errorCount, &$skippedCount, $totalOrders, $awbNumbers) {
            foreach ($orders as $order) {
                $processedCount++;

                try {
                    // When processing specific AWBs, show info for each order
                    $showDetailedOutput = !empty($awbNumbers);

                    // Check if rto_initiated_on already has a value (when processing specific AWBs)
                    if (!empty($order->rto_initiated_on)) {
                        $skippedCount++;
                        if ($showDetailedOutput) {
                            $this->line("⊘ Skipped AWB: {$order->delivery_partner_awb} - rto_initiated_on already set to: {$order->rto_initiated_on}");
                        }
                        // Skip to next order
                        if ($processedCount % 100 === 0) {
                            $percentage = round(($processedCount / $totalOrders) * 100, 2);
                            $this->info("Progress: {$processedCount}/{$totalOrders} ({$percentage}%) - Updated: {$updatedCount}, Skipped: {$skippedCount}, Not Found: {$notFoundCount}");
                        }
                        return; // Continue to next iteration in chunk closure
                    }

                    // Find the first RTO status record in order_updates
                    // RTO status starts with 'RTO ' prefix (RTO Initiated, RTO In Transit, RTO Delivered, etc.)
                    $rtoRecord = OrderUpdate::where('order_id', $order->id)
                        ->where('current_status', 'LIKE', 'RTO %')
                        ->orderBy('created_at', 'asc') // Get first RTO record
                        ->first();

                    if ($rtoRecord) {
                        // Extract date only from created_at
                        $rtoInitiatedDate = Carbon::parse($rtoRecord->created_at)->format('Y-m-d');

                        // Update the order's rto_initiated_on field without changing updated_at
                        $order->timestamps = false; // Disable automatic timestamp updates
                        $order->rto_initiated_on = $rtoInitiatedDate;
                        $order->save();
                        $order->timestamps = true; // Re-enable timestamps for future operations

                        $updatedCount++;

                        if ($showDetailedOutput || $processedCount % 50 === 0) {
                            $this->line("✅ Updated AWB: {$order->delivery_partner_awb} with date: {$rtoInitiatedDate} (from status: {$rtoRecord->current_status})");
                        }
                    } else {
                        $notFoundCount++;

                        if ($showDetailedOutput || $processedCount % 50 === 0) {
                            $this->warn("⚠️  No RTO status record found for AWB: {$order->delivery_partner_awb} (rto_initiated=1 but no 'RTO' status in order_updates)");
                        }
                    }

                    // Show progress every 100 orders (when not processing specific AWBs)
                    if (!$showDetailedOutput && $processedCount % 100 === 0) {
                        $percentage = round(($processedCount / $totalOrders) * 100, 2);
                        $this->info("Progress: {$processedCount}/{$totalOrders} ({$percentage}%) - Updated: {$updatedCount}, Skipped: {$skippedCount}, Not Found: {$notFoundCount}");
                    }

                } catch (\Exception $e) {
                    $errorCount++;
                    $this->error("❌ Error processing order ID {$order->id} (AWB: {$order->delivery_partner_awb}): " . $e->getMessage());
                    Log::error("PopulateRtoInitiatedOn failed for order ID {$order->id}: " . $e->getMessage());
                }
            }
        });

        $this->info("\n=== FINAL SUMMARY ===");
        $this->info("Total orders processed: {$processedCount}");
        $this->info("Successfully updated: {$updatedCount}");
        $this->info("Already had rto_initiated_on (skipped): {$skippedCount}");
        $this->info("RTO status record not found: {$notFoundCount}");
        $this->info("Errors encountered: {$errorCount}");

        if ($updatedCount > 0) {
            $this->info("✅ Successfully populated rto_initiated_on field for {$updatedCount} orders!");
        }

        if ($notFoundCount > 0) {
            $this->warn("\n⚠️  Warning: {$notFoundCount} orders have rto_initiated=1 but no RTO status found in order_updates table.");
            $this->warn("This may indicate data inconsistency. Consider investigating these orders.");
        }

        return 0;
    }
}
