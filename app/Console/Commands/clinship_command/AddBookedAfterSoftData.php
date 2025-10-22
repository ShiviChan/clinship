<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class AddBookedAfterSoftData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:add-booked-after-soft-data {awbs* : Delivery partner AWB numbers}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Add Booked status record after Soft Data Upload for given AWBs';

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
        $awbs = $this->argument('awbs');
        $this->info('Processing ' . count($awbs) . ' AWBs...');

        $processedCount = 0;
        $successCount = 0;
        $errorCount = 0;

        foreach ($awbs as $awb) {
            $processedCount++;
            $this->line("Processing AWB {$processedCount}: {$awb}");

            try {
                // Find the order
                $order = Order::where('delivery_partner_awb', $awb)->first();
                if (!$order) {
                    $this->error("   ❌ Order not found for AWB: {$awb}");
                    $errorCount++;
                    continue;
                }

                // Find the Soft Data Upload record
                $softDataRecord = OrderUpdate::where('order_id', $order->id)
                    ->where('current_status', 'Soft Data Upload')
                    ->orderBy('created_at', 'desc')
                    ->first();

                if (!$softDataRecord) {
                    $this->error("   ❌ Soft Data Upload record not found for AWB: {$awb}");
                    $errorCount++;
                    continue;
                }

                // Check if Booked record already exists after this Soft Data Upload
                $existingBooked = OrderUpdate::where('order_id', $order->id)
                    ->where('current_status', 'Booked')
                    ->where('created_at', '>', $softDataRecord->created_at)
                    ->first();

                if ($existingBooked) {
                    $this->warn("   ⚠️  Booked record already exists after Soft Data Upload for AWB: {$awb}");
                    continue;
                }

                // Calculate new timestamps (4 seconds later)
                $newCreatedAt = Carbon::parse($softDataRecord->created_at)->addSeconds(4);
                $newUpdatedAt = Carbon::parse($softDataRecord->updated_at)->addSeconds(4);

                // Create new Booked record
                $bookedRecord = new OrderUpdate();
                $bookedRecord->order_id = $softDataRecord->order_id;
                $bookedRecord->current_status = 'Booked';
                $bookedRecord->location = 'Amazon Shipping';
                $bookedRecord->last_updated_by = 'Amazon Shipping';
                $bookedRecord->remarks = 'Order Manifested';
                $bookedRecord->created_at = $newCreatedAt;
                $bookedRecord->updated_at = $newUpdatedAt;
                $bookedRecord->actual_updated_time = null;
                $bookedRecord->updated_source = null;

                $bookedRecord->save();

                $this->info("   ✅ Created Booked record for AWB: {$awb} at {$newCreatedAt}");
                $successCount++;

            } catch (\Exception $e) {
                $this->error("   ❌ Error processing AWB {$awb}: " . $e->getMessage());
                Log::error("AddBookedAfterSoftData failed for AWB {$awb}: " . $e->getMessage());
                $errorCount++;
            }
        }

        $this->info("\n=== SUMMARY ===");
        $this->info("Total AWBs processed: {$processedCount}");
        $this->info("Successfully created Booked records: {$successCount}");
        $this->info("Errors encountered: {$errorCount}");

        return 0;
    }
}