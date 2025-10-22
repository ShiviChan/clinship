<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Drs;
use Session;
use Redirect;
use Auth;

class AwbStatusController extends Controller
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

        return view('awbstatus.index');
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
        //echo "<pre>"; print_r($request->all()); die;


        $received_by = null;
        if (isset($request->remarks)) {
            if (trim($request->remarks) == 'Delivered to the owner') {
                $received_by = 'self';
            } else if (trim($request->remarks) == 'Delivered to the authorized') {
                if (!empty($request->relation) && !empty($request->relative_name)) {
                    $received_by = $request->relative_name . ' - ' . $request->relation;
                } else {
                    $received_by = null;
                }
            }
        } else {
            $received_by = null;
        }

        $awbs = explode(PHP_EOL, $request->awbs);
        $remarks = $request->remarks;
        $notFound = array();
        $notOfd = array();
        $updated = array();

        foreach ($awbs as $awb) {
            $checkAwb = Consignment::where('awb', trim($awb))->get();
            $checkOfd = Consignment::where('awb', trim($awb))->where('current_status', 'Out for Delivery')->get();
            if ($checkAwb->isEmpty()) {
                $notFound[] = $awb;
            } else {
                if (count($checkOfd) == 0) {
                    $notOfd[] = $awb;
                } else {
                    $consignment = Consignment::select('customer_name', 'payment_mode','branch')->where('awb', trim($awb))->first();
                    $status = array();

                    $consignment = Consignment::with('consignment_updates')->with('drs')->where('awb', trim($awb))->first();

                    if (isset($consignment->consignment_updates)) {

                        foreach ($consignment->consignment_updates as $update) {
                            $status[] = $update->current_status;
                        }

                        ConsignmentUpdate::create([
                            'consignment_id' => $consignment->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => $consignment->consignee_address,
                            'last_updated_by' => Auth::user()->name,
                            'current_status' => $request->status,
                            'remarks' => $remarks,
                            'drs_code' => isset($consignment->drs->drs_code) ? $consignment->drs->drs_code : '',
                            'bag_code' => $consignment->bag->bag_code,
                        ]);
                        $consignment = Consignment::findorFail($consignment->id);
                        if ($request->status == 'Undelivered') {
                            $re_attempt = '1';
                        } else
                            $re_attempt = '0';

                        if ($consignment->no_of_attempts >= 3)
                            $is_locked = 1;
                        else
                            $is_locked = 0;

                        $consignment->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->name,
                            'current_status' => $request->status,
                            'prev_status' => \Config::get('constants.outScanbranch'),
                            'drs_code' => $consignment->drs->drs_code,
                            'drs_id' => $consignment->drs->id,
                            'bag_code'        => $consignment->bag->bag_code,
                            'bag_id'          => $consignment->bag->id,
                            'no_of_attempts'  => $consignment->no_of_attempts + 1,
                            'is_locked'    => $is_locked,
                            're_attempt' => $re_attempt,
                            'undelivered_reason' => ($request->status == 'Undelivered') ? $consignment->undelivered_reason . '  '  . $remarks : $consignment->undelivered_reason,
                            'delivered_date_time' => isset($request->delivered_date_time) ? $request->delivered_date_time : null,
                            'received_by' => $received_by,
                            'updated_by_platform' => 'Portal',
                            'remarks' => $remarks
                        ]);
                        $updated[] = $awb;
                    }
                }
            }
        }

        Session::flash('message',  ['not_found' => implode(", ", $notFound),  'not_ofd' => implode(", ", $notOfd), 'delivered' => implode(", ", $updated)]);
        return Redirect::action('AwbStatusController@index');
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
