<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class PopulateAmazonStatusMappings extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'amazon:populate-status-mappings {--force : Force overwrite existing mappings}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Populate Amazon status mappings in status_mappings table';

    /**
     * Amazon status mappings based on Amazon Selling Partner API documentation
     * and internal requirements from STATUS_SYNC_REQUIREMENTS.md
     */
    private $amazonStatusMappings = [
        // Core delivery statuses
        'PICKED_UP' => [
            'internal_status' => 'Picked Up',
            'description' => 'Package has been picked up from the merchant location'
        ],
        'IN_TRANSIT' => [
            'internal_status' => 'In Transit',
            'description' => 'Package is in transit between facilities'
        ],
        'OUT_FOR_DELIVERY' => [
            'internal_status' => 'Out for Delivery',
            'description' => 'Package is out for delivery to the customer'
        ],
        'DELIVERED' => [
            'internal_status' => 'Delivered',
            'description' => 'Package has been successfully delivered to the customer'
        ],
        'UNDELIVERED' => [
            'internal_status' => 'Undelivered',
            'description' => 'Delivery attempt was made but package could not be delivered'
        ],
        
        // Facility and processing statuses
        'ARRIVED_AT_FACILITY' => [
            'internal_status' => 'In Transit',
            'description' => 'Package has arrived at a sorting facility'
        ],
        'DEPARTED_FROM_FACILITY' => [
            'internal_status' => 'In Transit',
            'description' => 'Package has departed from a sorting facility'
        ],
        'ARRIVED_AT_DELIVERY_FACILITY' => [
            'internal_status' => 'In Transit',
            'description' => 'Package has arrived at the delivery facility'
        ],
        
        // Exception and issue statuses
        'EXCEPTION' => [
            'internal_status' => 'Exception',
            'description' => 'There is an exception or issue with the package'
        ],
        'DAMAGED' => [
            'internal_status' => 'Damaged',
            'description' => 'Package has been reported as damaged'
        ],
        'LOST' => [
            'internal_status' => 'Lost',
            'description' => 'Package has been reported as lost'
        ],
        'MISROUTED' => [
            'internal_status' => 'Exception',
            'description' => 'Package has been misrouted and needs correction'
        ],
        
        // Return/RTO related statuses (these will get RTO prefix applied by business logic)
        'RETURN_TO_SELLER_INITIATED' => [
            'internal_status' => 'RTO Initiated',
            'description' => 'Return to seller process has been initiated'
        ],
        'RETURN_TO_SELLER_IN_TRANSIT' => [
            'internal_status' => 'In Transit',
            'description' => 'Package is returning to seller and in transit'
        ],
        'RETURN_TO_SELLER_DELIVERED' => [
            'internal_status' => 'Delivered',
            'description' => 'Package has been returned to the seller'
        ],
        
        // Additional statuses that might be encountered
        'READY_FOR_PICKUP' => [
            'internal_status' => 'Booked',
            'description' => 'Package is ready for pickup by Amazon'
        ],
        'PICKUP_SCHEDULED' => [
            'internal_status' => 'Booked',
            'description' => 'Pickup has been scheduled with Amazon'
        ],
        'PICKUP_FAILED' => [
            'internal_status' => 'Pickup Failed',
            'description' => 'Pickup attempt failed, rescheduling required'
        ],
        
        // Customer interaction statuses
        'CUSTOMER_NOT_AVAILABLE' => [
            'internal_status' => 'Undelivered',
            'description' => 'Customer was not available for delivery'
        ],
        'REFUSED_BY_CUSTOMER' => [
            'internal_status' => 'Undelivered',
            'description' => 'Package delivery was refused by customer'
        ],
        'ADDRESS_INCORRECT' => [
            'internal_status' => 'Undelivered',
            'description' => 'Delivery failed due to incorrect address'
        ],
        
        // Special handling
        'HELD_FOR_PICKUP' => [
            'internal_status' => 'Held',
            'description' => 'Package is held at facility for customer pickup'
        ],
        'CANCELLED' => [
            'internal_status' => 'Cancelled',
            'description' => 'Shipment has been cancelled'
        ]
    ];

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $this->info('Starting Amazon status mappings population...');
        
        $force = $this->option('force');
        $inserted = 0;
        $updated = 0;
        $skipped = 0;
        
        try {
            DB::beginTransaction();
            
            foreach ($this->amazonStatusMappings as $partnerStatus => $mapping) {
                $existing = DB::table('status_mappings')
                    ->where('partner_name', 'Amazon')
                    ->where('partner_status', $partnerStatus)
                    ->first();
                
                if ($existing) {
                    if ($force) {
                        // Update existing mapping
                        DB::table('status_mappings')
                            ->where('id', $existing->id)
                            ->update([
                                'internal_status' => $mapping['internal_status'],
                                'description' => $mapping['description'],
                                'updated_at' => now()
                            ]);
                        $updated++;
                        $this->line("✓ Updated: {$partnerStatus} → {$mapping['internal_status']}");
                    } else {
                        $skipped++;
                        $this->line("⊘ Skipped: {$partnerStatus} (already exists, use --force to overwrite)");
                    }
                } else {
                    // Insert new mapping
                    DB::table('status_mappings')->insert([
                        'partner_name' => 'Amazon',
                        'partner_status' => $partnerStatus,
                        'internal_status' => $mapping['internal_status'],
                        'description' => $mapping['description'],
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $inserted++;
                    $this->line("✓ Inserted: {$partnerStatus} → {$mapping['internal_status']}");
                }
            }
            
            DB::commit();
            
            $this->info("\n" . str_repeat('=', 60));
            $this->info('Amazon Status Mappings Population Summary:');
            $this->info("✓ Inserted: {$inserted} new mappings");
            $this->info("✓ Updated: {$updated} existing mappings");
            $this->info("⊘ Skipped: {$skipped} mappings (already exist)");
            $this->info("📊 Total Amazon status codes: " . count($this->amazonStatusMappings));
            
            // Log the operation
            Log::info("[AMAZON_MAPPINGS] Status mappings populated", [
                'inserted' => $inserted,
                'updated' => $updated,
                'skipped' => $skipped,
                'force' => $force
            ]);
            
            $this->info("\n🎯 CRITICAL: Amazon status mappings are now available!");
            $this->info("The StatusMapper service will now return proper mappings instead of NULL.");
            $this->warn("⚠️  Remember to test the Amazon tracking cron job to ensure all mappings work correctly.");
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("❌ Error populating Amazon status mappings: " . $e->getMessage());
            Log::error("[AMAZON_MAPPINGS] Failed to populate status mappings", [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
        
        return 0;
    }
}