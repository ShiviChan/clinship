<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\Consignment;
use App\ConsignmentUpdate;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Auth;
use Excel;

class WOWStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:wowSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of our shipments sent to WOW delivery partner';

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

        $date_from = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_from);
        $date_from = $MyDateCarbon->subDays(2)->toDateString();

        $date_to = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(2)->toDateString();
        //DB::enableQueryLog();
        $consignments = Consignment::select('id','awb','created_at','customer_name','consignee','destination_city','branch','last_updated_by','current_status','updated_at','delivery_partner_awb','delivery_partner')->where('delivery_partner', 'like', 'WOW')->whereNotIn('current_status',[\Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus5'), \Config::get('constants.scheduledRto'), \Config::get('constants.rtoProcess'), \Config::get('constants.rtoInitiated'), \Config::get('constants.rtoInitiatedbyBranch'), \Config::get('constants.rtoIntransittoHub'), \Config::get('constants.rtoVerifiedbyHub'), \Config::get('constants.rtoCompletedbyHub'), \Config::get('constants.rtoFinalstatus'), \Config::get('constants.returnedToSecuraEx'), "Lost", "Damaged"])->whereDate('updated_at', '>=' ,$date_from)->whereDate('updated_at', '<' ,$date_to)->get();
        //echo "<pre>";print_r($consignments);die;
        //dd(DB::getQueryLog());
        if(!$consignments->isEmpty())
        {
            $i=0;
        foreach ($consignments as $consignment) {
            

    $client = new Client();
    $res = $client->request('GET', 'https://wowship.wowexpress.in/index.php/api/detailed_status/trackAwb', [
                    'query' => "awb=".$consignment->awb
                ]);

    $finalResults = json_decode($res->getBody());
    //echo "faraz";die;
    
    //echo "<pre>";print_r($finalResults);die;
    
    foreach ($finalResults as $value) {
        //echo "<pre>";print_r($value);die;
      if(isset($value->scan_detail))
      {
        $last_status = end($value->scan_detail);
        //echo $last_status->updated_date;die;
        $updt_dt = Consignment::select('id','updated_at')->where('awb',$last_status->awbno)->first();

        //echo $last_status->updated_date."<br>".$updt_dt->updated_at;die("test");
        if($updt_dt)
        {
            if($last_status->updated_date != $updt_dt->updated_at)
            {

                $id = ConsignmentUpdate::select('id')->where('consignment_id', $updt_dt->id)->where('current_status', \Config::get('constants.outForDP'))->first();
                if(!$id)
                    $id = ConsignmentUpdate::select('id')->where('consignment_id', $updt_dt->id)->where('current_status', \Config::get('constants.inScanbranch'))->first();
                if(!$id)
                {
                    echo "Error!! - Out To Concerned Branch or Shipment Received At BRANCH couldn't be found in consignment updates table for AWB No. ".$last_status->awbno.". At - ".\Carbon\Carbon::now(). "\r\n";
                }
                else
                {

                ConsignmentUpdate::where('consignment_id', $updt_dt->id)->where('id','>',$id->id)->forceDelete();
                $attemptNo=0;
                foreach($value->scan_detail as $val) {
                    //echo $val->updated_date."<br>".$updt_dt->updated_at;die("test");
                    $current_status = trim($val->status);
                    if($current_status === 'OUT FOR DELIVERY')
                      {
                        $current_status = \Config::get('constants.outScanbranch');
                        if($attemptNo == 0)
                          {
                            $firstAttemptDate=trim($val->updated_date);
                          }
                        $attemptNo = $attemptNo+1;
                      }
                    $cons_id = Consignment::select('id','delivery_partner','bag_code','bag_id','prev_status','branch')->where('awb',$val->awbno)->first();
                    $consignmentUpdate = new ConsignmentUpdate(); 
                    $consignmentUpdate->createUntouched([
                                    'consignment_id' => $cons_id->id,
                                    'last_updated_on' => trim($val->updated_date),
                                    'location' => $cons_id->delivery_partner.' - '.$val->location,
                                    'last_updated_by' => $cons_id->branch,
                                    'current_status' => ucwords(strtolower(trim($val->status))),
                                    'bag_code' => $cons_id->bag_code,
                                    'remarks' => ucwords(strtolower(trim($val->status_description))),
                                    'created_at' => trim($val->updated_date),
                                    'updated_at' => trim($val->updated_date)                          
                                ]);
                } // foreach($value->scan_detail as $val) ends here.

                $last_status = end($value->scan_detail);
                
                $consignment = Consignment::findorFail($cons_id->id);
                $consignment->updateUntouched([
                                        'last_updated_on' => trim($last_status->updated_date),
                                        'last_updated_by' => $cons_id->branch,
                                        'current_status' => ucwords(strtolower(trim($last_status->status))),
                                        'remarks' => ucwords(strtolower(trim($last_status->status_description))),
                                        'prev_status' => $cons_id->current_status,
                                        'bag_code'        => $cons_id->bag_code,
                                        'bag_id'          => $cons_id->bag_id,
                                        'updated_at' => trim($last_status->updated_date),
                                        'no_of_attempts' => $attemptNo,
                                        'first_attempt_date' => isset($firstAttemptDate) ? $firstAttemptDate : NULL
                                    ]);
                $i = $i + 1;
                }
            } // if($last_status->updated_date != $updt_dt->updated_at) ends here.
            
        } // if($updt_dt) ends here.
        else
        {
            echo "Error!! - AWB No. ".$last_status->awbno." not found in our system. At - ".\Carbon\Carbon::now(). "\r\n";
        }
    } // if(isset($value->scan_detail)) ends here
    } // foreach ($finalResults as $value) ends here
    
        
        } // foreach ($consignments as $consignment) ends here.
        echo "Total number of shipments updated is ".$i.". At - ".\Carbon\Carbon::now(). "\r\n";
} // if(!$consignments->isEmpty()) ends here.
else
    {
        echo "no records found. At - ".\Carbon\Carbon::now(). "\r\n";
    }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
             
            echo "This script took $seconds seconds to execute.". "\r\n\r\n";
    } // public function handle() ends here;
}
