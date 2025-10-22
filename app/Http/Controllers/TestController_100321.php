<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\ReverseConsignment;
use App\ReverseConsignmentUpdate;
use App\User;
use App\Consignment;
use App\ConsignmentUpdate;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Input;
use DB;
use Auth;
use Excel;
class TestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    
    public function index()
    {
        /*ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        phpinfo();*/



        // die("Code Locked");
        // return "Code Locked";

       
        $consignments = Consignment::whereIn('awb',['PRPLP127197','PRPLP87228','PRLC08036','PRPLP104251','PRPLP106761','PRLC13156','PRPLC500840','PRPLP77438','PRPLP81619','PRPLP71177','PRPLP114519','PRPLC515223','PRPLP141024','PRPLP66249','PRPLP50712','PRPLC513799','PRPLP141357','PRPLP51128','PRPLP148542','PRPLC514367'])->get();
        //dd(DB::getQueryLog());
        if(!$consignments->isEmpty())
        {
            //  dd($consignments);
            foreach ($consignments as $consignment) {
                // echo $consignment;die;
                
            //     if($consignment)
            //   {
            //     $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
            //       //echo $consignment->id;die;
                  
            //     $cons = Consignment::findorFail($consignment->id);
            //           $cons->updateUntouched([
            //                      'current_status' => "Process to be RTO",
            //                      'prev_status' => $consUpdt->current_status,
            //                      'remarks' => "Order Cancelled By Client",
            //                      'last_updated_on' => $consUpdt->updated_at,
            //                      'updated_at' => $consUpdt->updated_at
            //                       ]);
            //   }
                        
            //   die("Done RTO");

                if($consignment->current_status == \Config::get('constants.inScanbranch'))
              {
                // $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
                // if ($res->current_status=='In Transit To BRANCH') {
                //   $res->delete();
                // }
                $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
                  //echo $consignment->id;die;
                  
                $cons = Consignment::findorFail($consignment->id);
                      $cons->updateUntouched([
                                 'prev_status' => "Bag Verified At BRANCH",
                                 'last_updated_on' => $consUpdt->updated_at,
                                 'updated_at' => $consUpdt->updated_at
                                  ]);
              }
            
            
            //   die("Done Inscanhub");
              
              
        //         // RTO OFD to RTO - Transit to HUB
        //       if($consignment->current_status == \Config::get('constants.rtoCompletedbyHub'))
        //       {
        //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //         if ($res->current_status=='RTO OFD') {
        //           $res->delete();
        //         }
        //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //         if ($res->current_status=='RTO - Received By HUB') {
        //           $res->delete();
        //         }
        //         // $res->delete();
        //         $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //           //echo $consignment->id;die;
                  
        //         $cons = Consignment::findorFail($consignment->id);
        //               $cons->updateUntouched([
        //                          'current_status' => $consUpdt->current_status,
        //                          'prev_status' => \Config::get('constants.rtoInitiatedbyBranch'),
        //                          're_attempt' => "1",
        //                          'is_locked' => "0",
        //                          'last_updated_on' => $consUpdt->updated_at,
        //                          'updated_at' => $consUpdt->updated_at
        //                           ]);
        //       }
        
              // Process to be RTO to Undilivered
        //       if($consignment->current_status == \Config::get('constants.rtoProcess'))
        //       {
        //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //         if ($res->current_status=='Process to be RTO') {
        //           $res->delete();
        //         }
        //         // $res->delete();
        //         $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //           //echo $consignment->id;die;
                  
        //         $cons = Consignment::findorFail($consignment->id);
        //               $cons->updateUntouched([
        //                          'current_status' => $consUpdt->current_status,
        //                          'prev_status' => \Config::get('constants.outScanbranch'),
        //                          'remarks' => "Customer Not Contactable",
        //                          're_attempt' => "1",
        //                          'is_locked' => "0",
        //                          'last_updated_on' => $consUpdt->updated_at,
        //                          'updated_at' => $consUpdt->updated_at
        //                           ]);
        //       }
              
        //       //   Delivered to Undelivered
        //       elseif ($consignment->current_status == \Config::get('constants.deliveryStatus1')) {
        //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //         // dd($res);
        //         if ($res->current_status=='Delivered') {
        //             // dd("hefn");
        //             $res->updateUntouched([
        //                 'current_status' => 'Undelivered',
        //                 'remarks' => "Customer Not Contactable",
        //                  ]);
        //             $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //             $cons = Consignment::findorFail($consignment->id);
        //               $cons->updateUntouched([
        //                          'current_status' => $consUpdt->current_status,
        //                          'prev_status' => \Config::get('constants.outScanbranch'),
        //                          'remarks' => "Customer Not Contactable",
        //                          're_attempt' => "1",
        //                          'is_locked' => "0",
        //                          'undelivered_reason' => $cons->undelivered_reason."  Customer Not Contactable",
        //                          'delivered_date_time' => NULL,
        //                          'received_by' => NULL,
        //                          'last_updated_on' => $consUpdt->updated_at,
        //                          'updated_at' => $consUpdt->updated_at
        //                           ]);         
        //         //   $res->delete();
        //         }
        //       }
              
        //       // Bag Verified At HUB to Undelivered
        //       elseif($consignment->current_status == \Config::get('constants.bagVerifiedHub')) {
        //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //         if ($res->current_status=='Bag Verified At HUB') {
        //           $res->delete();
        //         }
        //         // $res->delete();
        //         $res2 = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
        //           if ($res2->current_status=='Bag Verified At HUB') {
        //             $res2->delete();
        //           }
        //         $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
                  
        //         $cons = Consignment::findorFail($consignment->id);
        //               $cons->updateUntouched([
        //                          'current_status' => $consUpdt->current_status,
        //                          'prev_status' => \Config::get('constants.inTransitHub'),
        //                          'remarks' => "Order Cancelled By Client",
        //                          're_attempt' => "0",
        //                          'is_locked' => "0",
        //                          'last_updated_on' => $consUpdt->updated_at,
        //                          'updated_at' => $consUpdt->updated_at
        //                           ]);
        //       }
            }
        }
        return("done");
    } // public function index() ends here.

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {

    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        //echo "<pre>";print_r($request->all());die;
        ini_set('max_execution_time', 6000);
        ini_set('memory_limit', '1024M');

        if(Input::get('date_from')){
            $date_from = $request->date_from;
        }else{
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        if(Input::get('date_to')){
            $date_to = $request->date_to;
        }else{
            $date_to = \Carbon\Carbon::today()->toDateString();
        }

        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();

        //echo $date_from.", ".$date_to;

        $cons = Consignment::select('id','awb','bag_code','bag_id','branch')->whereIn('awb', ['SHOC5538','SHOC5541','SHOC5548','SHOC5551','SHOC5552','SHOC5553','SHOC5554','SHOC5605','SHOC5606','SHOC5555','SHOC5556','SHOC5557','SHOC5662','SHOC5663','SHOC5664','BBC000977','BBC000978','BBC000979','BBC000980','BBC000981','BBC000982','BBC000983','BBC000984','BBC000985','BBC000986','BBC000987','BBC000988','BBC000989','BBC000990','BBC000991','BBC000992','BBC000993','BBC000994','BBC000995','BBC000996','BBC000997','BBC000998','BBC000999','BBC001000','BBC001001','BBC001002','BBC001003','BBC001004','BBC001005','BBC000971','BBC000972','BBC000973','BBC000974','BBC000975','BBC000976','BBC000940','BBC000941','BBC000942','BBC000943','BBP000036','BBC000945','BBC000946','BBC000947','BBC000948','BBC000949','BBC000950','BBC000951','BBC000952','BBC000953','BBC000954','BBC000955','BBC000956','BBC000957','BBC000958','BBC000959','BBC000960','BBC000961','BBC000962','BBC000963','BBC000964','BBC000965','BBC000966','BBC000967','BBC000968','BBC000969','BBC000970'])->where('branch', 'like' ,'Securaexmover')->orderBy('updated_at')->get();

        //echo "<pre>";print_r($cons->toArray());die;
        if(!$cons->isEmpty()){
            foreach ($cons as $con) {
                ConsignmentUpdate::create([
                                    'consignment_id' => $con->id,
                                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                    'location' => 'Securaexmover',
                                    'last_updated_by' => 'Securaexmover',
                                    'current_status' => \Config::get('constants.outForWow'),
                                    'bag_code' => $con->bag_code,
                                    'remarks' => ''                            
                                ]);

                                Consignment::where('id', $con->id)
                                ->update([
                                    'delivery_partner_awb' => $con->awb,
                                    'delivery_partner' => 'WOW',    
                                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                    'last_updated_by' => 'Securaexmover',
                                    'current_status' => \Config::get('constants.outForWow'),
                                    'prev_status' => \Config::get('constants.inScanbranch'),
                                    'bag_code'        => $con->bag_code,
                                    'bag_id'          => $con->bag_id,
                                    'branch' => $con->branch,
                                    'first_attempt_date' => \Carbon\Carbon::now()->toDateString()
                                ]);

            }
        }

        return "Done";
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function importExcelTest(Request $request)
    { //die("faraz");
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        
        if($request->hasFile('import_file')){
            $path = $request->file('import_file')->getRealPath();

            $data = Excel::load($path, function($reader) {})->get();
            
            if(!empty($data) && $data->count()){
                
            if(!empty($data))
            {   
                $mydata[] = $data;

                //echo "<pre>";print_r($mydata);die;
            
                foreach ($mydata as $key => $value) {
                    
                    if(!empty($value)){

                        foreach ($value as $v) {
                            //dd($v);die();
                            if(isset($v['awb']) && !empty($v['awb'])):
                             //echo trim($v['wgt']);die;      
                            $cuId=Consignment::select('id')->where('awb',trim($v['awb']))->orderBy('id','desc')->first();
                            if($cuId)
                            {
                                $cuId->updateUntouched([
                                    'weight' => trim($v['wgt']),
                                ]);
                            }    
                            endif;
                        }
                    }
                }

                //echo "<pre>";print_r(json_encode($insert));die;
                
            }
                
            }
            return "done";

        }

        return back()->with('error','Please Check your file, Something is wrong there.');
    }
}
