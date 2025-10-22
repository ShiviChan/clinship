<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\ConsignmentUpdate;
use Carbon\Carbon;
use Auth;
use Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class RemoveDuplicateRowsFromConsignmentUpdates extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:removeduplicaterowsconsignmentupdates';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will remove duplicate rows from Consignment Updates table.';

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

        $dateToday = \Carbon\Carbon::today()->toDateString();
        //DB::enableQueryLog();

        $res = DB::select("SELECT id, consignment_id, current_status, updated_at, count(updated_at) FROM `consignment_updates` where updated_at >= '$dateToday' GROUP BY current_status, consignment_id, updated_at HAVING COUNT(updated_at) > 1 ORDER BY `count(updated_at)` DESC");
        //dd(DB::getQueryLog());
        //var_dump($res);die("faraz");
        if(!empty($res))
        {
            foreach($res as $v)
            {
                $dontDeleteThisRow = ConsignmentUpdate::where('current_status', $v->current_status)->where('consignment_id',$v->consignment_id)->where('updated_at',$v->updated_at)->first();
                // Delete all rows except the one we fetched above.
                
                ConsignmentUpdate::where('current_status', $v->current_status)->where('consignment_id',$v->consignment_id)->where('updated_at',$v->updated_at)->where('id', '!=', $dontDeleteThisRow->id)->delete();

            }
            echo "Duplicate records deleted from consignment_updates table. ";
        } 
        else
        {
           echo "No Duplicate records found in consignment_updates table. "; 
        }    
        

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;
        echo "This script took $seconds seconds to execute.". "\r\n\r\n";
    }
}
