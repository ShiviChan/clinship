<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class RevertShipmentStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:revert-status {--confirm : Confirm the revert operation}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Revert shipment status one step back for specified 139 shipments';

    /**
     * List of AWB numbers to revert
     *
     * @var array
     */
    protected $awbNumbers = [
        '166045524502','166043554914','166043458694','166041836111','166045555988','166045684770','166043689944','166043471792','166043613024','166041870825','166043654973','166046141968','166046319541','166046297641','166043516448','166045505532','166042482126'
    ];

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
        $this->info('Starting shipment status revert process...');

        if (!$this->option('confirm')) {
            $this->error('This command requires --confirm flag to proceed. This will modify order data.');
            $this->info('Usage: php artisan amazon:revert-status --confirm');
            return;
        }

        $processedCount = 0;
        $errorCount = 0;

        DB::beginTransaction();

        try {
            foreach ($this->awbNumbers as $awb) {
                $this->info("Processing AWB: {$awb}");

                $order = Order::where('delivery_partner_awb', $awb)->first();

                if (!$order) {
                    $this->warn("Order not found for AWB: {$awb}");
                    $errorCount++;
                    continue;
                }

                // Get the latest order update
                $latestUpdate = OrderUpdate::where('order_id', $order->id)
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc')
                    ->first();

                if (!$latestUpdate) {
                    $this->warn("No order update history found for AWB: {$awb}");
                    $errorCount++;
                    continue;
                }

                $this->info("Current Status: {$latestUpdate->current_status}");

                // Delete the latest order update record
                $latestUpdate->delete();

                // Get the new latest record (previous record)
                $newLatestUpdate = OrderUpdate::where('order_id', $order->id)
                    ->orderBy('created_at', 'desc')
                    ->orderBy('id', 'desc')
                    ->first();

                if (!$newLatestUpdate) {
                    $this->warn("No previous order update found for AWB: {$awb}");
                    $errorCount++;
                    continue;
                }

                $this->info("Reverting to: {$newLatestUpdate->current_status}");

                // Update the main order record with values from the new latest order_updates record
                $order->update([
                    'current_status' => $newLatestUpdate->current_status,
                    'mapped_status' => $newLatestUpdate->current_status,
                    'remarks' => $newLatestUpdate->remarks,
                    'last_updated_by' => $newLatestUpdate->last_updated_by,
                    'updated_at' => $newLatestUpdate->updated_at,
                    'no_of_attempts' => 1,
                    'delivered_on' => $newLatestUpdate->updated_at->format('Y-m-d'),
                    'last_updated_on' => $newLatestUpdate->updated_at->format('Y-m-d'),
                    'first_attempt_date' => $newLatestUpdate->updated_at->format('Y-m-d'),
                    'first_attempt_remarks' => 'Order Delivered',
                    'actual_updated_time' => Carbon::now()
                ]);

                $processedCount++;
                Log::info("Status reverted for AWB {$awb}: {$latestUpdate->current_status} -> {$newLatestUpdate->current_status}");
            }

            DB::commit();

            $this->info("\n=== REVERT SUMMARY ===");
            $this->info("Total AWBs to process: " . count($this->awbNumbers));
            $this->info("Successfully processed: {$processedCount}");
            $this->info("Errors encountered: {$errorCount}");
            $this->info("Process completed successfully!");

        } catch (\Exception $e) {
            DB::rollback();
            Log::error("Error during status revert process: " . $e->getMessage());
            $this->error("An error occurred during the revert process. All changes have been rolled back.");
            $this->error("Error: " . $e->getMessage());
            return 1;
        }

        return 0;
    }
}