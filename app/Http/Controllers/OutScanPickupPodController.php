<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\PickupOrder;
use App\PickupOrderUpdate;
use App\PickupPod;
use Carbon\Carbon;

use Auth;

class OutScanPickupPodController extends Controller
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

        $pods = PickupPod::where('created_by', Auth::user()->username)->whereDate('created_at', Carbon::today())->get();
        return view('outscanpickuppod.index',compact('pods'));                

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
        // die('yo');
        $awbs = preg_split("/(\r\n|\n|\r)/",$request->awbs);
        // echo $request->pod_id;die;
        // print_r($request->all()); die();
        
        foreach ($awbs as $awb) {

            $consignment = PickupOrder::where('awb', $awb)->first();

            if($consignment){
                if ($consignment->pickup_type == 'customer') {
                    if($consignment->current_status == 'Order Received At Hub' && $consignment->prev_status == 'Pickup Transit To HUB') 
                    {
                        PickupOrderUpdate::create([
                            'pickup_order_id' => $consignment->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => $consignment->branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.pickupCompletedbyHub'),
                            'remarks' => $consignment->rto_reason,
                            'prs_code' => $consignment->prs_code,
                            'pod_code' => $request->pod_code
                        ]);
                        $consignment = PickupOrder::findorFail($consignment->id);
                        $consignment->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.pickupCompletedbyHub'),
                            'prev_status' => 'Order Received At Hub',
                            'pod_code' => $request->pod_code,
                            'pod_id' => $request->pod_id
                        ]);
                        \Session::flash('success_message','Pickup Procedure completed by HUB.'); //<--FLASH MESSAGE
                    }
                    else 
                    { 
                        \Session::flash('error_message',"Pickup Procedure can't be completed by HUb for Consignment with AWB : $awb ! Reason : Consignment is at step : ". $consignment->current_status ." ! please check this consignment History for details"); 
                    }                    
                } else {
                    if($consignment->current_status == \Config::get('constants.pickupVerifiedHub') && $consignment->prev_status == \Config::get('constants.pickuptransit')) 
                    {
                        PickupOrderUpdate::create([
                            'pickup_order_id' => $consignment->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => $consignment->branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.pickupCompletedbyHub'),
                            'remarks' => $consignment->rto_reason,
                            'prs_code' => $consignment->prs_code,
                            'pod_code' => $request->pod_code
                        ]);
                        $consignment = PickupOrder::findorFail($consignment->id);
                        $consignment->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.pickupCompletedbyHub'),
                            'prev_status' => \Config::get('constants.pickupVerifiedHub'),
                            'pod_code' => $request->pod_code,
                            'pod_id' => $request->pod_id
                        ]);
                        \Session::flash('success_message','Pickup Procedure completed by HUB.'); //<--FLASH MESSAGE
                    }
                    else 
                    { 
                        \Session::flash('error_message',"Pickup Procedure can't be completed by HUb for Consignment with AWB : $awb ! Reason : Consignment is at step : ". $consignment->current_status ." ! please check this consignment History for details"); 
                    }                    
                }
            }else{ \Session::flash('error_message',"No Consignment Found with AWB : $awb"); }
        }
        return redirect('out-scan-pickup-pod');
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
}
