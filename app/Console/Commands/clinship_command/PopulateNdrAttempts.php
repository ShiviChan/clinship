<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use DB;

class PopulateNdrAttempts extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:populate-ndr-attempts {awb?* : Specific AWB numbers to process (optional, processes all if not provided)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate NDR attempt fields based on Undelivered AND Delivered status in order_updates for FORWARD shipments only (excludes RTO)';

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

        if (!empty($awbNumbers)) {
            $this->info('Starting to populate NDR attempt data for specific AWB numbers: ' . implode(', ', $awbNumbers));
        } else {
            $this->info('Starting to populate NDR attempt data for all orders...');
        }

        DB::beginTransaction();

        try {
            $processedCount = 0;

            // Build query based on whether specific AWBs are provided
            $query = Order::query();

            if (!empty($awbNumbers)) {
                $query->whereIn('delivery_partner_awb', $awbNumbers);
            }

            // Process orders in chunks to avoid memory issues
            $query->chunk(500, function ($orders) use (&$processedCount) {
                foreach ($orders as $order) {
                    // Reset all attempt fields to null and no_of_attempts to 0
                    $order->first_attempt_date = null;
                    $order->first_attempt_remarks = null;
                    $order->second_attempt_date = null;
                    $order->second_attempt_remarks = null;
                    $order->third_attempt_date = null;
                    $order->third_attempt_remarks = null;
                    $order->no_of_attempts = 0;

                    // Fetch related order_updates with Undelivered OR Delivered status (FORWARD shipments only)
                    // Exclude RTO events: RTO Undelivered and RTO Delivered should NOT count as customer delivery attempts
                    // Only match exact 'Undelivered' and 'Delivered' (without RTO prefix)
                    $attemptUpdates = OrderUpdate::where('order_id', $order->id)
                        ->where(function($query) {
                            $query->where('current_status', '=', 'Undelivered')
                                  ->orWhere('current_status', '=', 'Delivered');
                        })
                        ->orderBy('created_at', 'asc')
                        ->get();

                    $attemptCount = 0;
                    $totalAttemptCount = $attemptUpdates->count();

                    // Debug logging
                    $this->line("Processing Order ID: {$order->id} | AWB: {$order->delivery_partner_awb} | Found {$totalAttemptCount} attempt records");

                    foreach ($attemptUpdates as $update) {
                        $attemptCount++;
                        $attemptDate = Carbon::parse($update->updated_at)->format('Y-m-d');

                        // Set remarks based on status - match webhook logic
                        if ($update->current_status === 'Delivered') {
                            $remarks = 'Order Delivered';  // Same as webhook logic
                        } else {
                            $remarks = $update->remarks;  // Use original remarks for Undelivered
                        }

                        // Populate attempt fields for only first 3 attempts
                        if ($attemptCount === 1) {
                            $order->first_attempt_date = $attemptDate;
                            $order->first_attempt_remarks = $remarks;
                        } elseif ($attemptCount === 2) {
                            $order->second_attempt_date = $attemptDate;
                            $order->second_attempt_remarks = $remarks;
                        } elseif ($attemptCount === 3) {
                            $order->third_attempt_date = $attemptDate;
                            $order->third_attempt_remarks = $remarks;
                        }

                        // Continue counting but don't save more than 3 attempt dates
                        if ($attemptCount >= 3) {
                            // We still need to count all remaining records
                            continue;
                        }
                    }

                    // Set the total number of attempts to actual count of Undelivered AND Delivered records
                    // Only counts FORWARD shipment attempts (RTO events are excluded above)
                    // This matches the current webhook/polling logic
                    $order->no_of_attempts = $totalAttemptCount;


                    // Disable timestamps to prevent updating updated_at
                    $order->timestamps = false;
                    $order->save();

                    $processedCount++;

                    // Show progress every 100 records
                    if ($processedCount % 100 === 0) {
                        $this->line("Processed {$processedCount} orders...");
                    }
                }
            });

            DB::commit();

            if (!empty($awbNumbers)) {
                $this->info("Successfully processed {$processedCount} orders for AWB numbers: " . implode(', ', $awbNumbers));
            } else {
                $this->info("Successfully processed {$processedCount} orders.");
            }
            $this->info('NDR attempt fields have been populated based on Undelivered AND Delivered status records for FORWARD shipments only (RTO events excluded).');

        } catch (\Exception $e) {
            DB::rollback();
            $this->error('Error populating NDR attempts: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}