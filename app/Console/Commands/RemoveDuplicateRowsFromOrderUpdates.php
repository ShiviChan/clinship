<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\OrderUpdate;

class RemoveDuplicateRowsFromOrderUpdates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:removeduplicaterowsorderupdates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will remove duplicate rows from Order Updates table.';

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

        //$dateToday = \Carbon\Carbon::today()->toDateString();

        // $res = DB::select("SELECT id, order_id, current_status, updated_at, actual_updated_time, remarks, count(updated_at) FROM `order_updates` where updated_at >= '$dateToday' GROUP BY current_status, order_id, updated_at, remarks HAVING COUNT(updated_at) > 1 ORDER BY `count(updated_at)` DESC");

        $res = DB::select("SELECT id, order_id, current_status, updated_at, actual_updated_time, remarks, count(updated_at) FROM `order_updates` GROUP BY current_status, order_id, updated_at, remarks HAVING COUNT(updated_at) > 1 ORDER BY `count(updated_at)` DESC");
        $tmp = 0;
        if (!empty($res)) {
            foreach ($res as $v) {
                $dontDeleteThisRow = OrderUpdate::where('current_status', $v->current_status)->where('order_id', $v->order_id)->where('updated_at', $v->updated_at)->where('remarks', $v->remarks)->first();
                // Delete all rows except the one we fetched above.

                $affected = OrderUpdate::where('current_status', $v->current_status)->where('order_id', $v->order_id)->where('updated_at', $v->updated_at)->where('remarks', $v->remarks)->where('id', '!=', $dontDeleteThisRow->id)->delete();
                $tmp = $tmp + $affected;
            }
            echo "$tmp Duplicate records deleted from order_updates table. ";
        } else {
            echo "No Duplicate records found in order_updates table. ";
        }


        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;
        echo "This script took $seconds seconds to execute." . "\r\n\r\n";
    }
}
