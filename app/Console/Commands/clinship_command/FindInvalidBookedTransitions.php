<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use DB;

class FindInvalidBookedTransitions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'orders:find-invalid-transitions {--output=console : Output format (console|file)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Find orders with In Transit status immediately after invalid previous statuses';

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
        $this->info('Finding orders with Booked -> In Transit direct transitions...');

        // Use a simple SQL query to find the exact pattern
        $results = DB::select("
            SELECT
                o.delivery_partner_awb,
                ou1.current_status as status1,
                ou1.created_at as time1,
                ou2.current_status as status2,
                ou2.created_at as time2
            FROM order_updates ou1
            JOIN order_updates ou2 ON ou1.order_id = ou2.order_id
            JOIN orders o ON ou1.order_id = o.id
            WHERE ou1.current_status = 'Booked'
            AND ou2.current_status = 'In Transit'
            AND ou2.id = (
                SELECT MIN(id)
                FROM order_updates ou3
                WHERE ou3.order_id = ou1.order_id
                AND ou3.id > ou1.id
            )
            ORDER BY o.delivery_partner_awb
        ");

        $this->info("Found " . count($results) . " orders with direct Booked -> In Transit transitions:");

        if (count($results) > 0) {
            // Extract all AWBs
            $awbList = array_column($results, 'delivery_partner_awb');

            $this->warn("❌ AWBs with Booked -> In Transit violations:");
            $this->line(implode(',', $awbList));
        } else {
            $this->info("✅ No direct Booked -> In Transit transitions found!");
        }

        return 0;
    }
}