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

class KerryindevExpressStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:kerryindevExpressSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of our shipments sent to Kerryindev Express delivery partner';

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
        $date_from = $MyDateCarbon->subDays(12)->toDateString();

        $date_to = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();
        //DB::enableQueryLog();
        $consignments = Consignment::select('id','awb','created_at','customer_name','consignee','destination_city','branch','last_updated_by','current_status','updated_at','delivery_partner_awb','delivery_partner')->where('delivery_partner', 'like', 'Kerryindev Express')->whereNotIn('current_status',[\Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus5'), \Config::get('constants.scheduledRto'), \Config::get('constants.rtoProcess'), \Config::get('constants.rtoInitiated'), \Config::get('constants.rtoInitiatedbyBranch'), \Config::get('constants.rtoIntransittoHub'), \Config::get('constants.rtoVerifiedbyHub'), \Config::get('constants.rtoCompletedbyHub'), \Config::get('constants.rtoFinalstatus'), \Config::get('constants.returnedToSecuraEx'), "Lost", "Damaged"])->whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->take(5)->get();
        //echo "<pre>";print_r($consignments->toArray());die;
        if(!$consignments->isEmpty())
        {   
            $awbs='';
            foreach($consignments as $consignment)
            {
                $awbs .= trim($consignment->awb).",";
            }

            $awbs = rtrim($awbs, ",");

            $client = new Client();
            $res = $client->request('GET', 'http://123.108.45.4/SecuraexTrack/Api/Track?awbno='.$awbs);

            $finalResults = json_decode($res->getBody());
            //echo "<pre>";print_r($finalResults);die;
            $consCurrStatus=$consHistory=array();
            foreach ($finalResults as $finalResult) {
                echo "<pre>";print_r($finalResult->Child);die;

            }
            //echo $awbs;die;
            $i=0;
            foreach($consignments as $consignment)
            {
                $client = new Client();
                        $res = $client->request('GET', 'http://onlinexpress.co.in/admin/services/tracking-history-V3?awb='.$consignment->awb, [
                          'headers' => [
                          'Content-Type' => 'application/json',
                          'AUTH_USER' => 'SECURAEX MOVER PRIVATE LIMITED',
                          'AUTH_PW' => 'f7684c08c71213231623e8def5aaaf88'
                          ]
                      ]);

                $finalResults = json_decode($res->getBody());

                if(isset($finalResults[0]->History))
                        {
                            $last_status = end($finalResults[0]->History);
                            $last_status_updatedAt= $last_status->Date." ".$last_status->Time;
                          //echo $last_status_updatedAt; die;

                            $updt_dt = Consignment::select('id','updated_at')->where('awb',$consignment->awb)->first();
                            //echo "<pre>";print_r($updt_dt->toArray());die("faraz");
                            if($updt_dt)
                                { 
                                    if($last_status_updatedAt != $updt_dt->updated_at)
                                    {
                                      //echo $last_status_updatedAt."=>".$updt_dt->updated_at;die;
                                        $id = ConsignmentUpdate::select('id')->where('consignment_id', $updt_dt->id)->where('current_status', \Config::get('constants.outForDP'))->first();
                                        //echo "<pre>";print_r($id->toArray());die("faraz");
                                        if(!$id)
                                          $id = ConsignmentUpdate::select('id')->where('consignment_id', $updt_dt->id)->where('current_status', \Config::get('constants.inScanbranch'))->first();

                                        ConsignmentUpdate::where('consignment_id', $updt_dt->id)->where('id','>',$id->id)->forceDelete();
                                        $attemptNo=0;
                                        foreach ($finalResults[0]->History as $val) {
                                        //echo "<pre>";print_r($val);die("faraz");

                                          $current_status = trim($val->Status);

                                          $remarks = '';

                                          $updatedAtRemote= trim($val->Date)." ".trim($val->Time);
                                            
                                            if($current_status == 'DELIVERED')
                                            {
                                               $current_status = \Config::get('constants.deliveryStatus1');
                                               $remarks = 'Delivered to the owner';
                                            }

                                            if($current_status === 'OUT FOR DELIVERY')
                                            {
                                               $current_status = \Config::get('constants.outScanbranch');
                                               if($attemptNo == 0)
                                               {
                                                $firstAttemptDate=trim($val->Date);
                                               }
                                               $attemptNo = $attemptNo+1;
                                            }

                                            if(strpos($current_status, 'UNDELIVERED') !== false)
                                            {
                                              $temp = explode('-',$current_status,2);
                                              //echo "<pre>";print_r($temp);die;
                                              $current_status = \Config::get('constants.deliveryStatus3');
                                              if(isset($temp[1]))
                                                $remarks = trim($temp[1]);
                                              else
                                                $remarks = "Consignee Phone Not Responding";
                                            }

                                                                                       
                                            $cons_id = Consignment::select('id','delivery_partner','bag_code','bag_id','prev_status','branch')->where('awb',$consignment->awb)->first();
                                            $consignmentUpdate = new ConsignmentUpdate(); 
                                            $consignmentUpdate->createUntouched([
                                                            'consignment_id' => $cons_id->id,
                                                            'last_updated_on' => \Carbon\Carbon::parse($updatedAtRemote)->toDateString(),
                                                            'location' => $cons_id->delivery_partner,
                                                            'last_updated_by' => $cons_id->branch,
                                                            'current_status' => $current_status,
                                                            'bag_code' => $cons_id->bag_code,
                                                            'remarks' => $remarks,
                                                            'created_at' => $updatedAtRemote,
                                                            'updated_at' => $updatedAtRemote                          
                                                        ]);
                                        }

                                        $last_status = end($finalResults[0]->History);
                                        
                                        $consignment = Consignment::findorFail($cons_id->id);
                                        $consignment->updateUntouched([
                                                                'last_updated_on' => \Carbon\Carbon::parse($updatedAtRemote)->toDateString(),
                                                                'last_updated_by' => $cons_id->branch,
                                                                'current_status' => $current_status,
                                                                'remarks' => $remarks,
                                                                'prev_status' => $cons_id->current_status,
                                                                'bag_code'        => $cons_id->bag_code,
                                                                'bag_id'          => $cons_id->bag_id,
                                                                'updated_at' => $updatedAtRemote,
                                                                'no_of_attempts' => $attemptNo,
                                                                'first_attempt_date' => isset($firstAttemptDate) ? $firstAttemptDate : NULL
                                                            ]);
                                        $i=$i+1;
                                    } // if($last_status->{'Updated At'} != $updt_dt->updated_at) ENDS Here

                                } // if($updt_dt) ENDS Here
                                else
                                {
                                    echo "Error!! - AWB No. ".$consignment->awb." not found in our system. At - ".\Carbon\Carbon::now(). "\r\n";
                                }
                        } // if(isset($finalResults[0]->History)) ENDS Here
                        else
                        {
                            echo "API Error!! - AWB No. ".$consignment->awb.". At - ".\Carbon\Carbon::now(). "\r\n";
                        }       
            } // foreach($consignments as $consignment) ENDS Here
            echo "Total number of shipments updated is ".$i.". At - ".\Carbon\Carbon::now(). "\r\n";
        } // if(!$consignments->isEmpty()) END Here
        else
            {
                echo "no records found. At - ".\Carbon\Carbon::now(). "\r\n";
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
             
            echo "This script took $seconds seconds to execute.". "\r\n\r\n";
    }
}
