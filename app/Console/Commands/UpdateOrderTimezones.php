<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Order; // Replace with your actual model namespace if different
use Carbon\Carbon;
use DB;

class UpdateOrderTimezones extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:update-timezones';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Convert all UTC datetimes in orders table to Asia/Kolkata';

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
        // Wrap in a transaction for rollback on error
        DB::beginTransaction();

        try {
            // Fetch all orders (use chunking for large datasets to avoid memory issues)
            Order::chunk(200, function ($orders) { // Process 200 at a time
                foreach ($orders as $order) {
                    // List all datetime fields to convert (add/remove as needed)
                    $dateFields = ['updated_at'];

                    foreach ($dateFields as $field) {
                        if ($order->$field) {
                            // Parse as UTC (Carbon assumes app timezone by default, so specify UTC)
                            $utcDate = Carbon::parse($order->$field, 'UTC');
                            
                            // Convert to Asia/Kolkata
                            $istDate = $utcDate->setTimezone('Asia/Kolkata');
                            
                            // Update the field with the new string value
                            $order->$field = $istDate->format('Y-m-d H:i:s');
                        }
                    }
                    
                    // Save the updated model (skips updated_at auto-update if needed)
                    $order->timestamps = false; // Optional: Prevent auto-updating updated_at
                    $order->save();
                }
            });

            DB::commit();
            $this->info('All order datetimes converted to Asia/Kolkata successfully.');

        } catch (\Exception $e) {
            DB::rollback();
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
