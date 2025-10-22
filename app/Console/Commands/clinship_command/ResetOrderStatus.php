<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use DB;

class ResetOrderStatus extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:reset-status {awb_numbers* : Delivery partner AWB numbers to reset}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Reset order status to Booked and clean up order updates for given AWB numbers';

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
        $awbNumbers = $this->argument('awb_numbers');

        if (empty($awbNumbers)) {
            $this->error('Please provide at least one AWB number.');
            return 1;
        }

        $this->info('Starting order status reset for ' . count($awbNumbers) . ' AWB numbers...');

        DB::beginTransaction();

        try {
            $processedCount = 0;
            $notFoundCount = 0;

            foreach ($awbNumbers as $awb) {
                $order = Order::where('delivery_partner_awb', $awb)->first();

                if (!$order) {
                    $this->warn("AWB {$awb} not found in orders table.");
                    $notFoundCount++;
                    continue;
                }

                // Reset order status and fields
                $order->update([
                    'current_status' => 'Booked',
                    'mapped_status' => 'Booked',
                    'no_of_attempts' => 0,
                    'first_attempt_date' => null,
                    'first_attempt_remarks' => null,
                    'second_attempt_date' => null,
                    'second_attempt_remarks' => null,
                    'third_attempt_date' => null,
                    'third_attempt_remarks' => null,
                    'last_updated_on' => null,
                    'last_updated_by' => null,
                    'delivered_on' => null,
                    'rto_initiated' => 0,
                    'rto_initiated_on' => null,
                    'cod_remittance_id' => null,
                    'updated_at' => $order->created_at
                ]);

                // Delete order_updates records after 'Booked' status
                $bookedUpdate = OrderUpdate::where('order_id', $order->id)
                    ->where('current_status', 'Booked')
                    ->orderBy('created_at', 'asc')
                    ->first();

                if ($bookedUpdate) {
                    $deletedCount = OrderUpdate::where('order_id', $order->id)
                        ->where('created_at', '>', $bookedUpdate->created_at)
                        ->delete();

                    $this->info("AWB {$awb}: Reset order status and deleted {$deletedCount} order updates.");
                } else {
                    // If no 'Booked' status found, delete all order_updates except the first one
                    $firstUpdate = OrderUpdate::where('order_id', $order->id)
                        ->orderBy('created_at', 'asc')
                        ->first();

                    if ($firstUpdate) {
                        $deletedCount = OrderUpdate::where('order_id', $order->id)
                            ->where('id', '!=', $firstUpdate->id)
                            ->delete();

                        // Update the first record to 'Booked' status if it's not already
                        if ($firstUpdate->current_status !== 'Booked') {
                            $firstUpdate->update(['current_status' => 'Booked']);
                        }

                        $this->info("AWB {$awb}: No 'Booked' status found. Reset order and deleted {$deletedCount} order updates, kept first record.");
                    } else {
                        $this->info("AWB {$awb}: Reset order status. No order updates found.");
                    }
                }

                $processedCount++;

                Log::info("Order status reset completed for AWB: {$awb}");
            }

            DB::commit();

            $this->info("\n=== SUMMARY ===");
            $this->info("Total AWB numbers provided: " . count($awbNumbers));
            $this->info("Successfully processed: {$processedCount}");
            $this->info("Not found: {$notFoundCount}");
            $this->info("Order statuses have been reset to 'Booked' successfully.");

        } catch (\Exception $e) {
            DB::rollback();
            $this->error('Error resetting order statuses: ' . $e->getMessage());
            Log::error('Order status reset failed: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}