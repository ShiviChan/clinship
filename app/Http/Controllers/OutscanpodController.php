<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Pod;
use DB;
use App\RtoBag;
use Auth;

class OutscanpodController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }
    /**r
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //

        $pods = Pod::where('created_by', Auth::user()->username)->get();
        return view('outscanpod.index', compact('pods'));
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
        //print_r($request->all()); die();
        $awbs = preg_split("/(\r\n|\n|\r)/", $request->awbs);

        foreach ($awbs as $awb) {

            $consignment = Consignment::where('awb', $awb)->first();

            if ($consignment) {
                if ($consignment->current_status == \Config::get('constants.rtoVerifiedbyHub') && $consignment->prev_status == \Config::get('constants.rtoIntransittoHub') || $consignment->prev_status == 'RTO Bag Verified At HUB') {
                    $rtoBag = RtoBag::find($consignment->rto_bag_id);


                    ConsignmentUpdate::create([
                        'consignment_id' => $consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => $consignment->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.rtoCompletedbyHub'),
                        'remarks' => $consignment->rto_reason,
                        'drs_code' => $consignment->drs_code,
                        'pod_code' => $request->pod_code,
                        'bag_code' => ($rtoBag == '') ? "" : $rtoBag->bag_code

                    ]);
                    $consignment = Consignment::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.rtoCompletedbyHub'),
                        'prev_status' => \Config::get('constants.rtoVerifiedbyHub'),
                        'pod_code' => $request->pod_code,
                        'pod_id' => $request->pod_id,
                        'bag_code' => $consignment->bag_code,
                        'bag_id' => $consignment->bag_id
                    ]);

                    if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "nyka") {
                        $pushToClientData[] = [
                            'awb' => $consignment->awb,
                            'current_status' => \Config::get('constants.rtoCompletedbyHub'),
                            'remarks' => $consignment->remarks,
                            'customer_name' => $consignment->customer_name,
                            'updatedBy' => Auth::user()->username,
                            'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                            'location'  =>  Auth::user()->branch,
                            'to_location' => '',
                        ];
                    }
                    \Session::flash('success_message', 'RTO completed by HUB.'); //<--FLASH MESSAGE
                } else {
                    \Session::flash('error_message', "RTO can't be completed by HUb for Consignment with AWB : $awb ! Reason : Consignment is at step : " . $consignment->current_status . " ! please check this consignment History for details");
                }
            } else {
                \Session::flash('error_message', "No Consignment Found with AWB : $awb");
            }
        }
        if (isset($pushToClientData)) {
            $rawdata = json_encode($pushToClientData);
            DB::table('client_api_scheduler')->insert([
                'raw_data' => $rawdata,
                'updated_by' => Auth::user()->branch
            ]);
        }
        return redirect('out-scan-pod');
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
