<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class UpdateOrderDimensions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:update-dimensions {--dry-run : Show what would be updated without actually updating}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update all orders with random dimensions from two predefined combinations';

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

        Log::info('');
        Log::info('################################################################################');
        Log::info('[UPDATE DIMENSIONS] ' . ($isDryRun ? 'DRY RUN - ' : '') . 'Starting Order Dimensions Update Process');
        Log::info('################################################################################');

        if ($isDryRun) {
            $this->info('[UPDATE DIMENSIONS] DRY RUN MODE - No changes will be made');
        }

        // Define dimension combinations
        $dimensionCombinations = [
            ['length' => 21, 'width' => 27, 'height' => 3],
            ['length' => 20, 'width' => 12, 'height' => 6]
        ];

        try {
            // Get all orders
            $orders = Order::orderBy('id', 'asc')->get(['id', 'awb', 'length', 'width', 'height']);

            if ($orders->isEmpty()) {
                $this->info('[UPDATE DIMENSIONS] No orders found to update.');
                Log::info('[UPDATE DIMENSIONS] EXECUTION COMPLETED - No orders to update');
                Log::info('################################################################################');
                return 0;
            }

            $totalCount = $orders->count();
            $this->info("[UPDATE DIMENSIONS] Found {$totalCount} orders to update");
            Log::info("[UPDATE DIMENSIONS] Found {$totalCount} orders to update");

            if ($isDryRun) {
                $this->info('[UPDATE DIMENSIONS] DRY RUN - Would update ' . $totalCount . ' orders');

                // Show sample of what would be updated
                $sampleOrders = $orders->take(10);
                $this->info('[UPDATE DIMENSIONS] Sample of orders to be updated:');
                foreach ($sampleOrders as $order) {
                    $selectedDimensions = $dimensionCombinations[array_rand($dimensionCombinations)];
                    $this->info("  - Order ID: {$order->id} | AWB: {$order->awb}");
                    $this->info("    Current: L={$order->length}, W={$order->width}, H={$order->height}");
                    $this->info("    New: L={$selectedDimensions['length']}, W={$selectedDimensions['width']}, H={$selectedDimensions['height']}");
                }

                Log::info('[UPDATE DIMENSIONS] DRY RUN COMPLETED - No changes made');
                Log::info('################################################################################');
                return 0;
            }

            // Process orders in batches to avoid memory issues
            $this->info('[UPDATE DIMENSIONS] Processing ' . $totalCount . ' orders...');
            Log::info('[UPDATE DIMENSIONS] Starting update process for ' . $totalCount . ' orders');

            $updatedCount = 0;
            $errorCount = 0;
            $combination1Count = 0;
            $combination2Count = 0;
            $progressBar = $this->output->createProgressBar($totalCount);
            $progressBar->start();

            // Process in chunks to optimize performance
            Order::chunk(500, function ($orders) use (&$updatedCount, &$errorCount, &$combination1Count, &$combination2Count, $progressBar, $dimensionCombinations) {
                foreach ($orders as $order) {
                    try {
                        // Randomly select one of two dimension combinations
                        $selectedDimensions = $dimensionCombinations[array_rand($dimensionCombinations)];

                        // Track which combination was selected
                        if ($selectedDimensions['length'] == 21) {
                            $combination1Count++;
                        } else {
                            $combination2Count++;
                        }

                        // Update order dimensions WITHOUT updating updated_at timestamp
                        DB::table('orders')
                            ->where('id', $order->id)
                            ->update([
                                'length' => $selectedDimensions['length'],
                                'width' => $selectedDimensions['width'],
                                'height' => $selectedDimensions['height']
                            ]);

                        $updatedCount++;
                        $progressBar->advance();

                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error("[UPDATE DIMENSIONS] Failed to update Order ID {$order->id}: " . $e->getMessage());
                        $progressBar->advance();
                    }
                }
            });

            $progressBar->finish();
            $this->info('');

            // Summary
            $executionTime = round(microtime(true) - $executionStartTime, 2);
            $this->info('');
            $this->info('=== UPDATE DIMENSIONS SUMMARY ===');
            $this->info("Total orders found: {$totalCount}");
            $this->info("Successfully updated: {$updatedCount}");
            $this->info("Combination 1 (21x27x3): {$combination1Count}");
            $this->info("Combination 2 (20x12x6): {$combination2Count}");
            $this->info("Errors: {$errorCount}");
            $this->info("Execution time: {$executionTime} seconds");

            Log::info('');
            Log::info('[UPDATE DIMENSIONS] === EXECUTION SUMMARY ===');
            Log::info("[UPDATE DIMENSIONS] Total orders found: {$totalCount}");
            Log::info("[UPDATE DIMENSIONS] Successfully updated: {$updatedCount}");
            Log::info("[UPDATE DIMENSIONS] Combination 1 (21x27x3): {$combination1Count}");
            Log::info("[UPDATE DIMENSIONS] Combination 2 (20x12x6): {$combination2Count}");
            Log::info("[UPDATE DIMENSIONS] Errors: {$errorCount}");
            Log::info("[UPDATE DIMENSIONS] Execution time: {$executionTime} seconds");
            Log::info('[UPDATE DIMENSIONS] EXECUTION COMPLETED SUCCESSFULLY');
            Log::info('################################################################################');

            return 0;

        } catch (\Exception $e) {
            $this->error('[UPDATE DIMENSIONS] Fatal error: ' . $e->getMessage());
            Log::error('[UPDATE DIMENSIONS] FATAL ERROR: ' . $e->getMessage());
            Log::error('[UPDATE DIMENSIONS] Stack trace: ' . $e->getTraceAsString());
            Log::info('################################################################################');
            return 1;
        }
    }
}
