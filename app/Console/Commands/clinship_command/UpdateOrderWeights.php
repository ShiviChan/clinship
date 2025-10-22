<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class UpdateOrderWeights extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:update-weights {--dry-run : Show what would be updated without actually updating}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update all orders with random weight between 350-499 grams (0.35-0.499 kg)';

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
        Log::info('[UPDATE WEIGHTS] ' . ($isDryRun ? 'DRY RUN - ' : '') . 'Starting Order Weights Update Process');
        Log::info('################################################################################');

        if ($isDryRun) {
            $this->info('[UPDATE WEIGHTS] DRY RUN MODE - No changes will be made');
        }

        try {
            // Get all orders
            $orders = Order::orderBy('id', 'asc')->get(['id', 'awb', 'weight']);

            if ($orders->isEmpty()) {
                $this->info('[UPDATE WEIGHTS] No orders found to update.');
                Log::info('[UPDATE WEIGHTS] EXECUTION COMPLETED - No orders to update');
                Log::info('################################################################################');
                return 0;
            }

            $totalCount = $orders->count();
            $this->info("[UPDATE WEIGHTS] Found {$totalCount} orders to update");
            Log::info("[UPDATE WEIGHTS] Found {$totalCount} orders to update");

            if ($isDryRun) {
                $this->info('[UPDATE WEIGHTS] DRY RUN - Would update ' . $totalCount . ' orders');

                // Show sample of what would be updated
                $sampleOrders = $orders->take(5);
                $this->info('[UPDATE WEIGHTS] Sample of orders to be updated:');
                foreach ($sampleOrders as $order) {
                    $randomGrams = rand(350, 499);
                    $newWeight = number_format($randomGrams / 1000, 3, '.', '');
                    $this->info("  - Order ID: {$order->id} | AWB: {$order->awb} | Current: {$order->weight} kg | New: {$newWeight} kg ({$randomGrams} grams)");
                }

                Log::info('[UPDATE WEIGHTS] DRY RUN COMPLETED - No changes made');
                Log::info('################################################################################');
                return 0;
            }

            // Process orders in batches to avoid memory issues
            $this->info('[UPDATE WEIGHTS] Processing ' . $totalCount . ' orders...');
            Log::info('[UPDATE WEIGHTS] Starting update process for ' . $totalCount . ' orders');

            $updatedCount = 0;
            $errorCount = 0;
            $progressBar = $this->output->createProgressBar($totalCount);
            $progressBar->start();

            // Process in chunks to optimize performance
            Order::chunk(500, function ($orders) use (&$updatedCount, &$errorCount, $progressBar) {
                foreach ($orders as $order) {
                    try {
                        // Generate random weight between 350-499 grams
                        $randomGrams = rand(350, 499);
                        $newWeight = number_format($randomGrams / 1000, 3, '.', '');

                        // Update order weight WITHOUT updating updated_at timestamp
                        DB::table('orders')
                            ->where('id', $order->id)
                            ->update(['weight' => $newWeight]);

                        $updatedCount++;
                        $progressBar->advance();

                    } catch (\Exception $e) {
                        $errorCount++;
                        Log::error("[UPDATE WEIGHTS] Failed to update Order ID {$order->id}: " . $e->getMessage());
                        $progressBar->advance();
                    }
                }
            });

            $progressBar->finish();
            $this->info('');

            // Summary
            $executionTime = round(microtime(true) - $executionStartTime, 2);
            $this->info('');
            $this->info('=== UPDATE WEIGHTS SUMMARY ===');
            $this->info("Total orders found: {$totalCount}");
            $this->info("Successfully updated: {$updatedCount}");
            $this->info("Errors: {$errorCount}");
            $this->info("Execution time: {$executionTime} seconds");

            Log::info('');
            Log::info('[UPDATE WEIGHTS] === EXECUTION SUMMARY ===');
            Log::info("[UPDATE WEIGHTS] Total orders found: {$totalCount}");
            Log::info("[UPDATE WEIGHTS] Successfully updated: {$updatedCount}");
            Log::info("[UPDATE WEIGHTS] Errors: {$errorCount}");
            Log::info("[UPDATE WEIGHTS] Execution time: {$executionTime} seconds");
            Log::info('[UPDATE WEIGHTS] EXECUTION COMPLETED SUCCESSFULLY');
            Log::info('################################################################################');

            return 0;

        } catch (\Exception $e) {
            $this->error('[UPDATE WEIGHTS] Fatal error: ' . $e->getMessage());
            Log::error('[UPDATE WEIGHTS] FATAL ERROR: ' . $e->getMessage());
            Log::error('[UPDATE WEIGHTS] Stack trace: ' . $e->getTraceAsString());
            Log::info('################################################################################');
            return 1;
        }
    }
}
