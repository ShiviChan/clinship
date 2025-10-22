<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\OrderUpdate;
use Carbon\Carbon;
use DB;

class UpdateOrderUpdatesTimezones extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'order-updates:update-timezones';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Convert all UTC datetimes in order_updates table to Asia/Kolkata';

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
            // Fetch all records (use chunking for large datasets to avoid memory issues)
            OrderUpdate::chunk(200, function ($updates) { // Process 200 at a time
                foreach ($updates as $update) {
                    // List all datetime fields to convert (customize based on your table; add/remove as needed)
                    $dateFields = ['created_at', 'updated_at']; // e.g., if similar to orders table

                    foreach ($dateFields as $field) {
                        if ($update->$field) {
                            // Parse as UTC
                            $utcDate = Carbon::parse($update->$field, 'UTC');
                            
                            // Convert to Asia/Kolkata
                            $istDate = $utcDate->setTimezone('Asia/Kolkata');
                            
                            // Update the field with the new string value
                            $update->$field = $istDate->format('Y-m-d H:i:s');
                        }
                    }
                    
                    // Save the updated model (skips updated_at auto-update if needed)
                    $update->timestamps = false; // Optional: Prevent auto-updating updated_at
                    $update->save();
                }
            });

            DB::commit();
            $this->info('All order_updates datetimes converted to Asia/Kolkata successfully.');

        } catch (\Exception $e) {
            DB::rollback();
            $this->error('Error: ' . $e->getMessage());
        }
    }
}
