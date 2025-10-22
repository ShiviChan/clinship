<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Order;
use Carbon\Carbon;
use DB;

class UpdateDeliveredOrderDates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:update-delivered-dates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Update delivered_on and last_updated_on dates for orders with current_status = Delivered';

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
        $this->info('Starting to update delivered order dates...');

        DB::beginTransaction();

        try {
            $updatedCount = 0;

            // Process delivered orders in chunks to avoid memory issues
            Order::where('current_status', 'Delivered')
                ->whereNotNull('updated_at')
                ->chunk(500, function ($orders) use (&$updatedCount) {
                    foreach ($orders as $order) {
                        // Extract date from updated_at column
                        $deliveryDate = Carbon::parse($order->updated_at)->format('Y-m-d');

                        // Update delivered_on and last_updated_on columns
                        $order->delivered_on = $deliveryDate;
                        $order->last_updated_on = $deliveryDate;

                        // Disable timestamps to prevent auto-updating updated_at
                        $order->timestamps = false;
                        $order->save();

                        $updatedCount++;

                        // Show progress every 100 records
                        if ($updatedCount % 100 === 0) {
                            $this->line("Updated {$updatedCount} orders...");
                        }
                    }
                });

            DB::commit();

            $this->info("Successfully updated {$updatedCount} delivered orders.");
            $this->info('delivered_on and last_updated_on columns have been populated with delivery dates.');

        } catch (\Exception $e) {
            DB::rollback();
            $this->error('Error updating delivered orders: ' . $e->getMessage());
            return 1;
        }

        return 0;
    }
}