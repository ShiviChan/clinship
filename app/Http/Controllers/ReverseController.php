<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\ReverseConsignment;
use App\ReverseConsignmentUpdate;
use App\ReverseDrs;
use Illuminate\Support\Facades\Input;

use Auth;
use Excel;


class ReverseController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }    
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //

        $drs = ReverseDrs::all();
        return view('reverse-final-status.index',compact('drs'));                

    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
       $awbs = explode(PHP_EOL, $request->rto_awb);

        foreach ($awbs as $awb) {

            $consignment = Consignment::with('consignment_updates')->with('bag')->with('drs')->where('awb', $awb)->where('branch', Auth::user()->username)->first();
            $status = array();

            if(isset($consignment->consignment_updates)){

                //echo "<pre>"; print_r($consignment); die;
                foreach($consignment->consignment_updates as $update){
                    $status[] = $update->current_status;                    
                }

                if((in_array(\Config::get('reverseConstants.deliveryStatus1'), $status) || in_array(\Config::get('reverseConstants.deliveryStatus2'), $status) || in_array(\Config::get('reverseConstants.deliveryStatus3'), $status) || in_array(\Config::get('reverseConstants.deliveryStatus4'), $status)) && in_array(\Config::get('reverseConstants.outScanbranch'), $status) && in_array(\Config::get('reverseConstants.inScanbranch'), $status) && in_array(\Config::get('reverseConstants.bagVerified'), $status) && in_array(\Config::get('reverseConstants.inTransit'), $status) && in_array(\Config::get('reverseConstants.baggingCreated'), $status) && in_array(\Config::get('reverseConstants.inScanhub'), $status)){
                ConsignmentUpdate::create([
                    'consignment_id' => $consignment->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => $consignment->bag->to_branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => $request->rto_reason,
                    'remarks' => $request->remarks,
                    'drs_code' => $consignment->drs_code,
                    'bag_code' => $consignment->bag_code
                ]);
                $consignment = Consignment::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => $request->rto_reason,
                    'prev_status' => \Config::get('reverseConstants.outScanbranch'),
                    'drs_code' => $consignment->drs_code,
                    'bag_code'        => $consignment->bag_code,
                    'bag_id'          => $consignment->bag_id,
                    'rto_reason' => $request->rto_reason,
                    'rto_awb' => 'RTO-' . $request->rto_awb                    
                ]);
                \Session::flash('success_message','Rto filed Sucessfully.'); //<--FLASH MESSAGE
                }else { \Session::flash('error_message',"Consignment AWB : $awb  has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>"); }
            }else{ \Session::flash('error_message',"No Consignment Found with AWB : $awb"); }
        }

        return redirect('rto');

    }

    public function listing(){

        //
        if(Input::get('date')){
            $date = Input::get('date');
        }else{
            $date = \Carbon\Carbon::today()->toDateString();
        }


        $rto_consignments = Consignment::whereDate('updated_at', $date)->orderBy('updated_at', 'DESC')->whereNotNull('rto_awb')->paginate(10);
        return view('rto.listing',compact('rto_consignments'));                

    }

    public function receive(Request $request, $id){


            $consignment = Consignment::with('consignment_updates')->with('bag')->with('drs')->where('id', $id)->first();
            $status = array();

            if(isset($consignment->consignment_updates)){

                foreach($consignment->consignment_updates as $update){
                    $status[] = $update->current_status;                    
                }

                if( !in_array(\Config::get('reverseConstants.rtoVerifiedbyHub'), $status) &&  in_array(\Config::get('reverseConstants.rtoIntransittoHub'), $status) &&  in_array(\Config::get('reverseConstants.rtoInitiatedbyBranch'), $status) &&  in_array(\Config::get('reverseConstants.rtoInitiated'), $status) && in_array(\Config::get('reverseConstants.rtoProcess'), $status) && in_array(\Config::get('reverseConstants.deliveryStatus3'), $status) && in_array(\Config::get('reverseConstants.outScanbranch'), $status) && in_array(\Config::get('reverseConstants.inScanbranch'), $status) && in_array(\Config::get('reverseConstants.bagVerified'), $status) && in_array(\Config::get('reverseConstants.inTransit'), $status) && in_array(\Config::get('reverseConstants.baggingCreated'), $status) && in_array(\Config::get('reverseConstants.inScanhub'), $status)){
                ConsignmentUpdate::create([
                    'consignment_id' => $consignment->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => $consignment->bag->to_branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('reverseConstants.rtoVerifiedbyHub'),
                    'remarks' => $request->remarks,
                    'drs_code' => $consignment->drs_code,
                    'bag_code' => $consignment->bag_code
                ]);
                $consignment = Consignment::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('reverseConstants.rtoVerifiedbyHub'),
                    'prev_status' => \Config::get('reverseConstants.rtoIntransittoHub'),
                    'drs_code' => $consignment->drs_code,
                    'bag_code'        => $consignment->bag_code,
                    'bag_id'          => $consignment->bag_id,
                    'rto_reason' => $request->rto_reason,
                    'rto_awb' => 'RTO-' . $request->rto_awb                    
                ]);
                \Session::flash('success_message','Rto Sucessfully Verified at Hub.'); //<--FLASH MESSAGE
                }else { \Session::flash('error_message',"RTO can't be in transit to HUb for Consignment with AWB : $awb ! Reason : Consignment is at step : ". $consignment->current_status ." ! please check this consignment History for details"); }
            }else{ \Session::flash('error_message',"No Consignment Found with AWB : $awb"); }

        return redirect('rto/listing');

    }




    public function complete(Request $request, $id){


            $consignment = Consignment::with('consignment_updates')->with('bag')->with('drs')->where('id', $id)->first();
            $status = array();

            if(isset($consignment->consignment_updates)){

                foreach($consignment->consignment_updates as $update){
                    $status[] = $update->current_status;                    
                }

                if( !in_array(\Config::get('reverseConstants.rtoCompletedbyHub'), $status) &&   in_array(\Config::get('reverseConstants.rtoVerifiedbyHub'), $status) &&  (in_array(\Config::get('reverseConstants.rtoInitiatedbyBranch'), $status) . ' - ' . $consignment->branch)  && (in_array(\Config::get('reverseConstants.deliveryStatus1'), $status) || in_array(\Config::get('reverseConstants.deliveryStatus2'), $status) || in_array(\Config::get('reverseConstants.deliveryStatus3'), $status) || in_array(\Config::get('reverseConstants.deliveryStatus4'), $status)) && in_array(\Config::get('reverseConstants.outScanbranch'), $status) && in_array(\Config::get('reverseConstants.inScanbranch'), $status) && in_array(\Config::get('reverseConstants.bagVerified'), $status) && in_array(\Config::get('reverseConstants.inTransit'), $status) && in_array(\Config::get('reverseConstants.baggingCreated'), $status) && in_array(\Config::get('reverseConstants.inScanhub'), $status)){
                ConsignmentUpdate::create([
                    'consignment_id'    => $consignment->id,
                    'last_updated_on'   => \Carbon\Carbon::now()->toDateString(),
                    'location'          => $consignment->bag->to_branch,
                    'last_updated_by'   => Auth::user()->username,
                    'current_status'    => \Config::get('reverseConstants.rtoCompletedbyHub'),
                    'remarks'           => $request->remarks,
                    'drs_code'          => $consignment->drs_code,
                    'bag_code'          => $consignment->bag_code
                ]);
                $consignment = Consignment::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on'   => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by'   => Auth::user()->username,
                    'current_status'    => \Config::get('reverseConstants.rtoCompletedbyHub'),
                    'prev_status'       => \Config::get('reverseConstants.rtoVerifiedbyHub') . ' - ' . $consignment->branch,
                    'drs_code'          => $consignment->drs_code,
                    'bag_code'          => $consignment->bag_code,
                    'bag_id'            => $consignment->bag_id,
                    'rto_reason'        => $request->rto_reason,
                    'rto_awb'           => 'RTO-' . $request->rto_awb                    
                ]);
                \Session::flash('success_message','Rto Sucessfully Completed at Hub.'); //<--FLASH MESSAGE
                }else { \Session::flash('error_message',"Consignment AWB :   has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>"); }
            
            }else{ \Session::flash('error_message',"No Consignment Found with AWB : $awb"); }

        return redirect('rto/listing');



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


    public function upload(){

        return view('rto.upload');                
    
    }

    public function rto_process(Request $request){

        if($request->hasFile('import_file')){

            $path = $request->file('import_file')->getRealPath();
            $data = Excel::load($path, function($reader) {})->get();

            if(!empty($data) && $data->count()){

                // Getting awbs from the sheet
                $mydata[] = $data->toArray();                

                $ids = array();
                foreach ($mydata as $key => $value) {
                    
                    if(!empty($value)){                      

                        foreach ($value as $v) {

                            // Build an ids array 
                            array_push($ids, $v['awb_no']);
                        }

                    }

                }

                // RTO processing for each AWB No

                foreach ($ids as $awb) {

                    $consignment = Consignment::with('consignment_updates')->with('bag')->with('drs')->where('awb', $awb)->first();
                    $status = array();

                    if(isset($consignment->consignment_updates)){

                        foreach($consignment->consignment_updates as $update){
                            $status[] = $update->current_status;                    
                        }

                        if(!in_array(\Config::get('reverseConstants.rtoProcess'), $status) && in_array(\Config::get('reverseConstants.deliveryStatus3'), $status) && in_array(\Config::get('reverseConstants.outScanbranch'), $status) && in_array(\Config::get('reverseConstants.inScanbranch'), $status) && in_array(\Config::get('reverseConstants.bagVerified'), $status) && in_array(\Config::get('reverseConstants.inTransit'), $status) && in_array(\Config::get('reverseConstants.baggingCreated'), $status) && in_array(\Config::get('reverseConstants.inScanhub'), $status)){
                            ConsignmentUpdate::create([
                                'consignment_id' => $consignment->id,
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'location' => $consignment->bag->to_branch,
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => \Config::get('reverseConstants.rtoProcess')
                            ]);
                            $consignment = Consignment::findorFail($consignment->id);
                            $consignment->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => \Config::get('reverseConstants.rtoProcess'),
                                'prev_status' => \Config::get('reverseConstants.deliveryStatus3'),                    
                                'bag_id'          => $consignment->bag_id
                            ]);
                            \Session::flash('success_message','Rto process filed Sucessfully.'); //<--FLASH MESSAGE
                        
                        }else{ 
                            
                            \Session::flash('error_message',"RTO can't be processed for Consignment with AWB : $awb ! Reason : Consignment is at step : ". $consignment->current_status ." ! please check this consignment History for details"); 
                        }
                
                    }else{ 

                        \Session::flash('error_message',"No Consignment Found with AWB : $awb"); 
                    }
                }
            }

        }else{
            \Session::flash('error_message',"No File was Uploaded ! Please select a valid excel file"); 
        }

        return redirect('rto/upload');

    }

    public function final_status(){
        return view('reverse-final-status.final_status');                
    }

    public function final_status_process(Request $request){

       //
//print_r($request->all()); die();
       $awbs = explode(PHP_EOL, $request->awbs);

        foreach ($awbs as $awb) {

            $consignment = ReverseConsignment::with('reverse_consignment_updates')->where('awb', $awb)->first();
            $status = array();
//print_r($consignment); die;

            if(isset($consignment->reverse_consignment_updates)){

                foreach($consignment->reverse_consignment_updates as $update){
                    $status[] = $update->current_status;                    
                }

                if(!in_array(\Config::get('reverseConstants.reverseFinalstatus'), $status) && in_array(\Config::get('reverseConstants.softDataupload'), $status) &&  in_array(\Config::get('reverseConstants.outForPickup'), $status) &&  in_array(\Config::get('reverseConstants.collected'), $status) &&  in_array(\Config::get('reverseConstants.outScanToClient'), $status)){
                ReverseConsignmentUpdate::create([
                    'reverse_consignment_id' => $consignment->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => Auth::user()->branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('reverseConstants.reverseFinalstatus'),
                    'remarks' => $request->status . ' - '  .$request->remarks,
                ]);
                $consignment = ReverseConsignment::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('reverseConstants.reverseFinalstatus'),
                    'prev_status' => \Config::get('reverseConstants.outScanToClient'),
                ]);
                \Session::flash('success_message','Reverse Final Status Upated Successfully.'); //<--FLASH MESSAGE
                }else { \Session::flash('error_message',"Reverse Final satatus can't be updated for Consignment with AWB : $awb ! Reason : Consignment is at step : ". $consignment->current_status ." ! please check this consignment History for details"); }
            }else{ \Session::flash('error_message',"No Consignment Found with AWB : $awb"); }
        }

        return redirect('reverse-final-status');

    }


}
