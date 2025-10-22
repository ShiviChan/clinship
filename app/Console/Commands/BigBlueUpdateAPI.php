<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\Consignment;
use App\ConsignmentUpdate;

class BigBlueUpdateAPI extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:bigblueupdateapi';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will update shipments processed by Big Blue in our system.';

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
        $to = "i.farazkhan@gmail.com"; // Sending correlated_message to shahnawaz
                $subject = "OFD Shipments Need to be closed";
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= "From: info@securaex.com"."\r\n";  
                $headers .= "Bcc: faraz@wfmpl.com"."\r\n";
                $message = "This is a TEST";
                    
                mail($to,$subject,$message,$headers);

        $date_from = \Carbon\Carbon::today()->toDateString();
            $date_to = \Carbon\Carbon::today()->toDateString();
            $date_to = \Carbon\Carbon::parse($date_to)->subDays(10)->toDateString();

            $cons = Consignment::select('id','awb')->where('delivery_partner','like','Big Blue Logistics')->where('current_status', 'NOT LIKE','Delivered')->where('current_status','NOT LIKE',"%RTO%")->whereDate('updated_at','>=',$date_from)->whereDate('updated_at', '<' ,$date_to);
            foreach($cons as $con)
            {
                        $data = array();
                        $data = $con->awb;
                        //echo "<pre>"; print_r($data); die;
                        $client = new Client();
                        $res = $client->request('POST', 'http://bigbluelogistics.in/api/shipment_tracking/access_key=BBL7954SEL', [
                                                'form_params' => [
                                                    'awb_no' => $data
                                                ]
                                            ]);

                        $finalResults = json_decode($res->getBody());
                        
                       //echo "<pre>"; print_r($finalResults);die;
                        foreach ($finalResults->Data as $val) {
                           echo \Carbon\Carbon::parse($val->{'Updated At'})->toDateString().', ';
                            //echo $val->{'AWB No'}.', ';
                        }
                        if(isset($finalResults->Data))
                        {
                            $last_status = end($finalResults->Data);
                            //echo "<pre>"; print_r($last_status->{'AWB No'});die;

                            $updt_dt = Consignment::select('id','updated_at')->where('awb',$last_status->{'AWB No'})->first();
                            if($updt_dt)
                                {
                                    if($last_status->{'Updated At'} != $updt_dt->updated_at)
                                    {
                                        $id = ConsignmentUpdate::select('id')->where('consignment_id', $updt_dt->id)->where('current_status', \Config::get('constants.outForBBL'))->first();

                                        ConsignmentUpdate::where('consignment_id', $updt_dt->id)->where('id','>',$id->id)->forceDelete();
                                        
                                        foreach ($finalResults->Data as $val) {

                                            $current_status = ucwords(strtolower(trim($val->Status1)));
                                            $remarks = ucwords(strtolower(trim($val->Status2)));
                                            $delivered_to = '';
                                            if($current_status == 'Delivery Status Update')
                                            {
                                               $current_status = 'Delivered';
                                               $remarks = 'Delivered to the owner';
                                               $delivered_to = substr($val->Status2, strpos($val->Status2, "|") + 2);
                                            }
                                            if($current_status == 'Attempted Delivery Status Update')
                                            {
                                               $current_status = 'Undelivered';
                                               $remarks = substr($val->Status2, strpos($val->Status2, "|") + 2);
                                               $delivered_to = '';
                                            }

                                            
                                            $cons_id = Consignment::select('id','delivery_partner','bag_code','bag_id','prev_status','branch')->where('awb',$val->{'AWB No'})->first();
                                            $consignmentUpdate = new ConsignmentUpdate(); 
                                            $consignmentUpdate->createUntouched([
                                                            'consignment_id' => $cons_id->id,
                                                            'last_updated_on' => \Carbon\Carbon::parse($val->{'Updated At'})->toDateString(),
                                                            'location' => $cons_id->delivery_partner.' - Pune',
                                                            'last_updated_by' => $cons_id->branch,
                                                            'current_status' => $current_status,
                                                            'bag_code' => $cons_id->bag_code,
                                                            'remarks' => $remarks,
                                                            'created_at' => $val->{'Updated At'},
                                                            'updated_at' => $val->{'Updated At'}                          
                                                        ]);
                                        }

                                        $last_status = end($value->scan_detail);
                                        
                                        $consignment = Consignment::findorFail($cons_id->id);
                                        $consignment->updateUntouched([
                                                                'last_updated_on' => \Carbon\Carbon::parse($val->{'Updated At'})->toDateString(),
                                                                'last_updated_by' => $cons_id->branch,
                                                                'current_status' => $current_status,
                                                                'remarks' => $remarks,
                                                                'prev_status' => $cons_id->current_status,
                                                                'bag_code'        => $cons_id->bag_code,
                                                                'bag_id'          => $cons_id->bag_id,
                                                                'updated_at' => $last_status->{'Updated At'}
                                                            ]);
                                    }

                                }
                        }
                    }
        //echo "Done \n";
    }
}
