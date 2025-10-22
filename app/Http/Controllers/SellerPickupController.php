<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\PickupOrder;
use App\ConsignmentUpdate;
use App\PickupOrderUpdate;
use App\Drs;
use App\PickupPod;
use App\Pod;
use App\User;
use Illuminate\Support\Facades\Input;
use Carbon\Carbon;
use Auth;
use Excel;
use File;



class SellerPickupController extends Controller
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

            if (isset($consignment->consignment_updates)) {

                //echo "<pre>"; print_r($consignment); die;
                foreach ($consignment->consignment_updates as $update) {
                    $status[] = $update->current_status;
                }

                if ((in_array(\Config::get('constants.deliveryStatus1'), $status) || in_array(\Config::get('constants.deliveryStatus2'), $status) || in_array(\Config::get('constants.deliveryStatus3'), $status) || in_array(\Config::get('constants.deliveryStatus4'), $status)) && in_array(\Config::get('constants.inScanbranch'), $status) && in_array(\Config::get('constants.bagVerified'), $status) && in_array(\Config::get('constants.inTransit'), $status) && in_array(\Config::get('constants.baggingCreated'), $status) && in_array(\Config::get('constants.inScanhub'), $status)) {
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
                        'prev_status' => \Config::get('constants.outScanbranch'),
                        'drs_code' => $consignment->drs_code,
                        'bag_code'        => $consignment->bag_code,
                        'bag_id'          => $consignment->bag_id,
                        'rto_reason' => $request->rto_reason,
                        'rto_awb' => 'RTO-' . $request->rto_awb
                    ]);
                    \Session::flash('success_message', 'Rto filed Sucessfully.'); //<--FLASH MESSAGE
                } else {
                    \Session::flash('error_message', "Consignment AWB : $awb  has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                }
            } else {
                \Session::flash('error_message', "No Consignment Found with AWB : $awb");
            }
        }

        return redirect('rto');
    }

    // Code By Shivam
    public function listing(Request $request)
    {
        if (Input::get('date')) {
            $date = Input::get('date');
            $results = PickupOrder::where('hub', Auth::user()->branch)->orderBy('updated_at', 'DESC')->whereDate('updated_at', $date)->whereNotNull('awb');
        } else {
            $results = PickupOrder::where('hub', Auth::user()->branch)->orderBy('updated_at', 'DESC')->whereNotNull('awb');
        }
        $rto_consignments = $results->paginate(50);
        return view('pickup.listing', compact('rto_consignments'));
    }
    
    
    // Customer Listing By Shivam

    public function customer(Request $request)
    {
           return view('pickup.customer');
    }

    public function customerPickup(Request $request)
    {

        $awbNo = array_map('trim', explode("\n", trim($request->awbs)));

        $currStatuserror = array();
        $notFounderror = array();
        $success = array();

        $seller_ids = $awbNo;
        // echo "<pre>"; print_r($seller_ids);die;
        foreach ($seller_ids as $awb) {
            // echo $awb;die;
            $PickupOrder = PickupOrder::select('*')->where('awb', $awb)->where('pickup_type', 'customer')->where('hub', \Auth::user()->branch)->get()->toArray();
            if (!empty($PickupOrder)) {
                // echo "<pre>"; print_r($PickupOrder);die;
                if ($PickupOrder[0]['current_status'] == 'Pickup Transit To HUB') {
                    PickupOrderUpdate::create([
                        'pickup_order_id' => $PickupOrder[0]['id'],
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => $PickupOrder[0]['branch'],
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => 'Order Received At Hub',
                        
                    ]);
                    PickupOrder::where('id', $PickupOrder[0]['id'])
                        ->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'prev_status'     => $PickupOrder[0]['current_status'],
                            'current_status' => 'Order Received At Hub'
                        ]);
                    $PickupOrder = PickupOrder::select('*')->where('awb', $awb)->get()->toArray();
                    $success[] = $awb;
                } else {
                    $currStatuserror[] = $PickupOrder[0]['awb'];
                }
            } else {
                $notFounderror[] = $awb;
            }
        }

        return redirect('customerpickup/listing')->with('awb_not_found', implode(" ", $notFounderror))->with('curr_status_error', implode(" ", $currStatuserror))->with('success', implode(" ", $success));        
    }    

    // Code By Shivam
    public function receive(Request $request, $id)
    {

        // echo "<pre>";print_r($request->all()); echo $id;die;
        $consignment = PickupOrder::where('id', $id)->first();

        if ($consignment) {
            if ($consignment->current_status == \Config::get('constants.pickuptransit') && $consignment->prev_status == \Config::get('constants.pickupReceive')) {

                PickupOrderUpdate::create([
                    'pickup_order_id' => $consignment->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => $consignment->branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('constants.pickupVerifiedHub'),
                    'remarks' => $consignment->rto_reason,
                    'prs_code' => $consignment->prs_code
                ]);
                $consignment = PickupOrder::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('constants.pickupVerifiedHub'),
                    'prev_status' => \Config::get('constants.pickuptransit'),
                    'prs_code' => $consignment->prs_code
                ]);
                \Session::flash('success_message', 'Rto Sucessfully Verified at Hub.'); //<--FLASH MESSAGE
            } else {
                \Session::flash('error_message', "RTO can't be in transit to HUb for Consignment with AWB : $consignment->awb ! Reason : Consignment is at step : " . $consignment->current_status . " ! please check this consignment History for details");
            }
        } else {
            \Session::flash('error_message', "No Consignment Found with AWB : $consignment->awb");
        }

        return redirect('seller/listing');
    }


    // Code By Shivam
    public function receiveMultiple(Request $request)
    {

        $branches = User::where('user_type', '4')->where('is_searchable', '1')->get();
        $awbs = $request->repeat;
        //echo "<pre>"; print_r($ids); die("Hlo");
        $founds = $notFounds = $has_errors = array();
        foreach ($awbs as $awb) {
            $consignment = PickupOrder::where('awb', trim($awb))->first();

            if ($consignment) {

                if ($consignment->current_status == \Config::get('constants.pickuptransit') && $consignment->prev_status == \Config::get('constants.pickupReceive')) {
                    PickupOrderUpdate::create([
                        'pickup_order_id' => $consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => $consignment->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.pickupVerifiedHub'),
                        'remarks' => $request->remarks,
                        'prs_code' => $consignment->prs_code
                    ]);
                    $consignment = PickupOrder::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.pickupVerifiedHub'),
                        'prev_status' => \Config::get('constants.pickuptransit'),
                        'prs_code' => $consignment->prs_code
                    ]);
                    $founds[] = $awb; //<--FLASH MESSAGE
                } else {
                    $has_errors[] = $awb;
                }
            } else {
                $notFounds[] = $awb;
            }
        }

        return redirect('seller/listing')->with('founds', $founds)->with('notFounds', $notFounds)->with('has_errors', $has_errors);
    }


    public function complete(Request $request, $id)
    {


        $consignment = Consignment::where('id', $id)->first();

        if ($consignment) {

            if ($consignment->current_status == \Config::get('constants.rtoVerifiedbyHub') && $consignment->prev_status == \Config::get('constants.rtoIntransittoHub')) {
                ConsignmentUpdate::create([
                    'pickup_order_id'    => $consignment->id,
                    'last_updated_on'   => \Carbon\Carbon::now()->toDateString(),
                    'location'          => $consignment->branch,
                    'last_updated_by'   => Auth::user()->username,
                    'current_status'    => \Config::get('constants.rtoCompletedbyHub'),
                    'remarks'           => $request->remarks,
                    'prs_code'          => $consignment->prs_code
                ]);
                $consignment = Consignment::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on'   => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by'   => Auth::user()->username,
                    'current_status'    => \Config::get('constants.rtoCompletedbyHub'),
                    'prev_status'       => \Config::get('constants.rtoVerifiedbyHub'),
                    'drs_code'          => $consignment->drs_code,
                    'bag_code'          => $consignment->bag_code,
                    'bag_id'            => $consignment->bag_id,
                    'rto_reason'        => $request->rto_reason,
                    'rto_awb'           => 'RTO-' . $request->rto_awb
                ]);
                \Session::flash('success_message', 'Rto Sucessfully Completed at Hub.'); //<--FLASH MESSAGE
            } else {
                \Session::flash('error_message', "Consignment AWB :   has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
            }
        } else {
            \Session::flash('error_message', "No Consignment Found with AWB : $awb");
        }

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


    public function upload()
    {

        return view('rto.upload');
    }

    public function rto_process(Request $request)
    {

        if ($request->hasFile('import_file')) {

            $path = $request->file('import_file')->getRealPath();
            $data = Excel::load($path, function ($reader) {
            })->get();

            if (!empty($data) && $data->count()) {

                // Getting awbs from the sheet
                $mydata[] = $data->toArray();

                $ids = array();
                foreach ($mydata as $key => $value) {

                    if (!empty($value)) {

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

                    if (isset($consignment->consignment_updates)) {

                        foreach ($consignment->consignment_updates as $update) {
                            $status[] = $update->current_status;
                        }


                        /*if(!in_array(\Config::get('constants.rtoProcess'), $status) && !in_array(\Config::get('constants.deliveryStatus1'), $status) && in_array(\Config::get('constants.deliveryStatus3'), $status) && in_array(\Config::get('constants.inScanbranch'), $status) && in_array(\Config::get('constants.bagVerified'), $status) && in_array(\Config::get('constants.inTransit'), $status) && in_array(\Config::get('constants.baggingCreated'), $status) && in_array(\Config::get('constants.inScanhub'), $status))*/
                        //echo $consignment->current_status; die;
                        if (!in_array(\Config::get('constants.rtoProcess'), $status) && !in_array(\Config::get('constants.deliveryStatus1'), $status) && in_array(\Config::get('constants.deliveryStatus3'), $status) && ($consignment->current_status == \Config::get('constants.scheduledRto') || $consignment->current_status == \Config::get('constants.deliveryStatus3') || $consignment->current_status == \Config::get('constants.returnedToSecuraEx') || $consignment->current_status == \Config::get('constants.returnedToSecuraExByDP'))) {
                            if ($consignment->delivery_partner == NULL || $consignment->delivery_partner == '') {
                                $location = $consignment->branch;
                                $drs_code = $consignment->drs_code;
                                $bag_code = ($consignment->customer_name == 'WOW') ? NULL : $consignment->bag_code;
                                $bag_id = ($consignment->customer_name == 'WOW') ? NULL : $consignment->bag_id;
                            } else {
                                $location = $consignment->branch;
                                $drs_code = NULL;
                                $bag_code = NULL;
                                $bag_id = NULL;
                            }
                            ConsignmentUpdate::create([
                                'consignment_id' => $consignment->id,
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'location' => $location,
                                'drs_code' => $drs_code,
                                'bag_code' => $bag_code,
                                'remarks' => $consignment->remarks,
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => \Config::get('constants.rtoProcess')
                            ]);
                            $consignment = Consignment::findorFail($consignment->id);
                            $consignment->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => \Config::get('constants.rtoProcess'),
                                'prev_status' => $consignment->current_status,
                                're_attempt' => '0',
                                'bag_id' => $bag_id
                            ]);
                            \Session::flash('success_message', 'Rto process filed Sucessfully.'); //<--FLASH MESSAGE

                        } else {

                            \Session::flash('error_message', "RTO can't be processed for Consignment with AWB : $awb ! Reason : Consignment is at step : " . $consignment->current_status . " ! please check this consignment History for details");
                        }
                    } else {

                        \Session::flash('error_message', "No Consignment Found with AWB : $awb");
                    }
                }
            }
        } else {
            \Session::flash('error_message', "No File was Uploaded ! Please select a valid excel file");
        }

        return redirect('rto/upload');
    }

    public function final_status()
    {
        // echo "Hloo";die;

        $pods = PickupPod::where('created_at', '>', Carbon::now()->subDays(5))->where('created_by', Auth::user()->username)->with('orders')->get()->toArray();
        // echo '<pre>';
        // print_r($pods);
        return view('pickup.final_status', compact('pods'));
    }

    public function final_status_process(Request $request)
    {

        //
        //print_r($request->all()); die();
        //$awbs = explode(PHP_EOL, $request->awbs);

        $hasErrors = $founds = $notFounds = array();
        $awbs = preg_split("/(\r\n|\n|\r)/", $request->awbs);
        $awbs = array_map('trim', $awbs);
        //echo "<pre>"; print_r($awbs); die;
        $files = '';
        if ($request->status == 'Pickup Consignment Delivered') {
            $file = $request->file('image');
            $filename = 'Pod' . '_' . time() . '_' . '.' . File::extension($file->getClientOriginalName());
            $destinationDirectory = 'Pickup_Pod';
            $file->move(public_path('storage/Pickup_Pod'), $filename);
            $files = $destinationDirectory . '/' . $filename;
        }
        foreach ($awbs as $awb) {

            $consignment = PickupOrder::where('awb', $awb)->first();

            if ($consignment) {
                if ($consignment->current_status == \Config::get('constants.pickupCompletedbyHub')) {

                    if ($request->status == "Pickup Consignment Delivered")
                        $current_status = \Config::get('constants.pickupFinalStatusDeliver');
                    else
                        $current_status = "Pickup Consignment Undelivered";

                    PickupOrderUpdate::create([
                        'pickup_order_id' => $consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => $consignment->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => $current_status,
                        'remarks' => $request->status . ' - '  . $request->remarks,
                        'prs_code' => $consignment->prs_code,
                        'pod_code' => $consignment->pod_code
                    ]);
                    $consignment = PickupOrder::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => $current_status,
                        'pickup_delivered_date' => Carbon::today()->toDateString(),
                        'bag_image_url' => ($request->status == 'Pickup Consignment Undelivered') ? $files : '',
                        'prev_status' => \Config::get('constants.pickupCompletedbyHub'),
                        'remarks' => $request->status . ' - '  . $request->remarks
                    ]);
                    $founds[] = $awb;
                } else {
                    $hasErrors[] = $awb;
                }
            } else {
                $notFounds[] = $awb;
            }
        }
        $pods = PickupPod::whereDate('created_at', \Carbon\Carbon::today())->where('created_by', Auth::user()->username)->with('orders')->get()->toArray();
        return view('pickup.final_status', compact('hasErrors', 'notFounds', 'founds', 'pods'));
    }
}
