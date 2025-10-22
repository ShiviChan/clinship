<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Drs;
use App\User;
use Illuminate\Support\Facades\Input;
use App\RtoBag;
use Carbon\Carbon;
use Auth;
use Excel;
use DB;


class RtoController extends Controller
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

        $drs = Drs::all();
        return view('rto.index', compact('drs'));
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

    public function listing(Request $request)
    {

        //
        $branches = User::where('user_type', '4')->where('is_searchable', '1')->get();
        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }

        $results = Consignment::whereDate('updated_at', $date)->orderBy('updated_at', 'DESC')->whereNotNull('rto_awb');

        if ($request->has('branch'))
            $results = $results->where('branch', $request->input('branch'));


        $rto_consignments = $results->paginate(10);

        return view('rto.listing', compact('rto_consignments', 'branches'));
    }

    public function receive(Request $request, $id)
    {

        //echo "<pre>";print_r($request->all());die;
        $consignment = Consignment::where('id', $id)->first();

        if ($consignment) {
            if ($consignment->current_status == \Config::get('constants.rtoIntransittoHub') && $consignment->prev_status == \Config::get('constants.rtoInitiatedbyBranch')) {
                ConsignmentUpdate::create([
                    'consignment_id' => $consignment->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => $consignment->branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('constants.rtoVerifiedbyHub'),
                    'remarks' => $consignment->rto_reason,
                    'drs_code' => $consignment->drs_code,
                    'bag_code' => $consignment->bag_code
                ]);
                $consignment = Consignment::findorFail($consignment->id);
                $consignment->update([
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('constants.rtoVerifiedbyHub'),
                    'prev_status' => \Config::get('constants.rtoIntransittoHub'),
                    'drs_code' => $consignment->drs_code,
                    'bag_code' => $consignment->bag_code,
                    'bag_id' => $consignment->bag_id
                ]);

                if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "nyka") {
                    $pushToClientData[] = [
                        'awb' => $consignment->awb,
                        'current_status' => \Config::get('constants.rtoVerifiedbyHub'),
                        'remarks' => $consignment->remarks,
                        'customer_name' => $consignment->customer_name,
                        'updatedBy' => Auth::user()->username,
                        'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                        'location'  =>  Auth::user()->branch,
                        'to_location' => '',
                    ];
                }
                \Session::flash('success_message', 'Rto Sucessfully Verified at Hub.'); //<--FLASH MESSAGE
            } else {
                \Session::flash('error_message', "RTO can't be in transit to HUb for Consignment with AWB : $awb ! Reason : Consignment is at step : " . $consignment->current_status . " ! please check this consignment History for details");
            }
        } else {
            \Session::flash('error_message', "No Consignment Found with AWB : $awb");
        }

        if (isset($pushToClientData)) {
            $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
            if (isset($arrMain[0])) {
                $rawdata0 = json_encode($arrMain[0]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata0,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[1])) {
                $rawdata1 = json_encode($arrMain[1]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata1,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[2])) {
                $rawdata2 = json_encode($arrMain[2]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata2,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[3])) {
                $rawdata3 = json_encode($arrMain[3]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata3,
                    'updated_by' => Auth::user()->branch
                ]);
            }
        }

        return redirect('rto/listing');
    }


    public function receiveMultiple(Request $request)
    {

        $branches = User::where('user_type', '4')->where('is_searchable', '1')->get();
        $awbs = $request->repeat;
        //echo "<pre>"; print_r($ids); die("khan");
        $founds = $notFounds = $has_errors = array();
        foreach ($awbs as $awb) {
            $consignment = Consignment::where('awb', trim($awb))->first();

            if ($consignment) {

                if ($consignment->current_status == \Config::get('constants.rtoIntransittoHub') && $consignment->prev_status == \Config::get('constants.rtoInitiatedbyBranch')) {
                    ConsignmentUpdate::create([
                        'consignment_id' => $consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => $consignment->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.rtoVerifiedbyHub'),
                        'remarks' => $request->remarks,
                        'drs_code' => $consignment->drs_code,
                        'bag_code' => $consignment->bag_code
                    ]);
                    $consignment = Consignment::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.rtoVerifiedbyHub'),
                        'prev_status' => \Config::get('constants.rtoIntransittoHub'),
                        'drs_code' => $consignment->drs_code,
                        'bag_code'        => $consignment->bag_code,
                        'bag_id'          => $consignment->bag_id,
                        'rto_reason' => $request->rto_reason,
                        'rto_awb' => 'RTO-' . $request->rto_awb
                    ]);
                    $founds[] = $awb; //<--FLASH MESSAGE

                    if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "nyka") {
                        $pushToClientData[] = [
                            'awb' => $consignment->awb,
                            'current_status' => \Config::get('constants.rtoVerifiedbyHub'),
                            'remarks' => $consignment->remarks,
                            'customer_name' => $consignment->customer_name,
                            'updatedBy' => Auth::user()->username,
                            'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                            'location'  =>  Auth::user()->branch,
                            'to_location' => '',
                        ];
                    }
                } else {
                    $has_errors[] = $awb;
                }
            } else {
                $notFounds[] = $awb;
            }
        }

        if (isset($pushToClientData)) {
            $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
            if (isset($arrMain[0])) {
                $rawdata0 = json_encode($arrMain[0]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata0,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[1])) {
                $rawdata1 = json_encode($arrMain[1]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata1,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[2])) {
                $rawdata2 = json_encode($arrMain[2]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata2,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[3])) {
                $rawdata3 = json_encode($arrMain[3]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata3,
                    'updated_by' => Auth::user()->branch
                ]);
            }
        }
        //Session::set('founds', $founds);
        return redirect('rto/listing')->with('founds', $founds)->with('notFounds', $notFounds)->with('has_errors', $has_errors);
        //return view('rto.listing', compact('founds','notFounds','has_errors','branches'));

    }


    public function complete(Request $request, $id)
    {


        $consignment = Consignment::where('id', $id)->first();

        if ($consignment) {

            if ($consignment->current_status == \Config::get('constants.rtoVerifiedbyHub') && $consignment->prev_status == \Config::get('constants.rtoIntransittoHub')) {
                ConsignmentUpdate::create([
                    'consignment_id'    => $consignment->id,
                    'last_updated_on'   => \Carbon\Carbon::now()->toDateString(),
                    'location'          => $consignment->branch,
                    'last_updated_by'   => Auth::user()->username,
                    'current_status'    => \Config::get('constants.rtoCompletedbyHub'),
                    'remarks'           => $request->remarks,
                    'drs_code'          => $consignment->drs_code,
                    'bag_code'          => $consignment->bag_code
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
                \Session::flash('success_message', 'Rto Sucessfully Completed at Hub.'); //<--FLASH MESSAGE
            } else {
                \Session::flash('error_message', "Consignment AWB :   has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
            }
        } else {
            \Session::flash('error_message', "No Consignment Found with AWB : $awb");
        }

        if (isset($pushToClientData)) {
            $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
            if (isset($arrMain[0])) {
                $rawdata0 = json_encode($arrMain[0]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata0,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[1])) {
                $rawdata1 = json_encode($arrMain[1]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata1,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[2])) {
                $rawdata2 = json_encode($arrMain[2]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata2,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[3])) {
                $rawdata3 = json_encode($arrMain[3]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata3,
                    'updated_by' => Auth::user()->branch
                ]);
            }
        }

        return redirect('rto/listing');
    }

    public function show($id)
    {
        $rto_bag = DB::table('rto_bags')->where('id', $id)->first();
        $rto = DB::table('consignments')->select('id', 'awb', 'current_status', 'rto_bag_id', 'updated_at')->where('rto_bag_id', $rto_bag->id)->get();


        return view('rto.rto_receive', compact('rto_bag', 'rto'));
    }
    
    public function getReceiveRtoShipments(Request $request)
    {
        $awbs = "";
        foreach ($request->myInput as $item) {
            $awbs = $item;
        }
        $main  =  explode(",", $awbs);
        $recevied = array();


        $allRto = DB::table('consignments')->select('id', 'awb', 'current_status', 'rto_bag_id')->where('rto_bag_id', $request->rto_bag_id)->get();
        $allCount = $allRto->count();

        foreach ($main as $not) {

            $checkAwbSDU = Consignment::select('id', 'awb', 'current_status', 'rto_bag_id','customer_name','remarks','prev_status')->where('awb', $not)->get();
            $rtoBag = RtoBag::find($checkAwbSDU[0]['rto_bag_id']);

            $consignment = Consignment::find($checkAwbSDU[0]['id']);
            $consignment->current_status = "RTO - Received By HUB";
            $consignment->prev_status = "RTO Bag Verified At HUB";
            $consignment->last_updated_by = Auth::user()->username;

            $consignment->save();

            $consignmentUpdate = new ConsignmentUpdate;
            $consignmentUpdate->consignment_id = $checkAwbSDU[0]['id'];
            $consignmentUpdate->last_updated_on = Carbon::now()->toDateString();
            $consignmentUpdate->location = Auth::user()->username;
            $consignmentUpdate->last_updated_by =  Auth::user()->username;
            $consignmentUpdate->current_status =  "RTO - Received By HUB";
            $consignmentUpdate->bag_code = ($rtoBag == '') ? "" : $rtoBag->bag_code;

            $consignmentUpdate->save();

            $receviedByHub[] = $not;

            if (strtolower(trim($checkAwbSDU[0]['customer_name'])) == "1mghs" || strtolower(trim($checkAwbSDU[0]['customer_name'])) == "prpl" || strtolower(trim($checkAwbSDU[0]['customer_name'])) == "shcs" || strtolower(trim($checkAwbSDU[0]['customer_name'])) == "nyka") {
                $pushToClientData[] = [
                    'awb' => $checkAwbSDU[0]['awb'],
                    'current_status' => 'RTO - Received By HUB',
                    'remarks' => $checkAwbSDU[0]['remarks'],
                    'customer_name' => $checkAwbSDU[0]['customer_name'],
                    'updatedBy' => Auth::user()->username,
                    'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                    'location'  =>  Auth::user()->branch,
                    'to_location' => ($rtoBag == '') ? "" : $rtoBag->hub,
                ];
            }

            $recevied[] = $not;
        }

        if (isset($pushToClientData)) {
            $rawdata = json_encode($pushToClientData);
            DB::table('client_api_scheduler')->insert([
                'raw_data' => $rawdata,
                'updated_by' => Auth::user()->branch
            ]);
        }
        $leftToRecevied =  $allCount - count($recevied);
        return back()->with('success_message', count($recevied) . " Shipments recevied by hub " . implode(",", $recevied) . " and " . $leftToRecevied . " Shipments left to be recevied, kindly raise a query to branch if you have't recevied physically");
    }
    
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

        // $hubs = User::select('name','username')->where('user_type', '1')->where('is_searchable',1)->where('is_active',1)->whereNotNull('branch')->get();

        // return view('rto.upload', compact('hubs'));              
        return view('rto.upload');
    }

    public function rto_process(Request $request)
    {
        
        if ($request->secret_code != 'HelloRtoSecretCode') {
            \Session::flash('error_message', "Secret code is invalid");
            return redirect('rto/upload');
        }
        
        //echo "<pre>"; print_r($request->all());die;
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

                        if (!in_array(\Config::get('constants.rtoProcess'), $status) && !in_array(\Config::get('constants.deliveryStatus1'), $status) && in_array(\Config::get('constants.deliveryStatus3'), $status) && ($consignment->current_status == \Config::get('constants.scheduledRto') || $consignment->current_status == \Config::get('constants.deliveryStatus3'))) {


                            $consignment = Consignment::findorFail($consignment->id);
                            if ($consignment->current_status != 'Process to be RTO') {
                                $location = $consignment->branch;
                                $drs_code = $consignment->drs_code;
                                $bag_code = $consignment->bag_code;
                                $bag_id = $consignment->bag_id;

                                ConsignmentUpdate::create([
                                    'consignment_id' => $consignment->id,
                                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                    'location' => $location,
                                    'drs_code' => $drs_code,
                                    'bag_code' => $bag_code,
                                    'remarks' => $consignment->remarks,
                                    'last_updated_by' => $request->hub,
                                    'current_status' => \Config::get('constants.rtoProcess')
                                ]);

                                $consignment->update([
                                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                    'last_updated_by' => $request->hub,
                                    'current_status' => \Config::get('constants.rtoProcess'),
                                    'prev_status' => $consignment->current_status,
                                    'rto_date' => Carbon::now()->toDateTimeString(),
                                    're_attempt' => '0',
                                    'bag_id' => $bag_id
                                ]);
                            }


                            if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "nyka") {
                                $pushToClientData[] = [
                                    'awb' => $consignment->awb,
                                    'current_status' => \Config::get('constants.rtoProcess'),
                                    'remarks' => $consignment->remarks,
                                    'customer_name' => $consignment->customer_name,
                                    'updatedBy' => Auth::user()->username,
                                    'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                    'location'  =>  $request->hub,
                                    'to_location' => $consignment->branch,
                                ];
                            }
                            \Session::flash('success_message', 'Rto process filed Sucessfully.'); //<--FLASH MESSAGE

                        } else {

                            \Session::flash('error_message', "RTO can't be processed for Consignment with AWB : $awb ! Reason : Consignment is at step : " . $consignment->current_status . " ! please check this consignment History for details");
                        }
                    } // if(isset($consignment->consignment_updates)) ends here
                    else {

                        \Session::flash('error_message', "No Consignment Found with AWB : $awb");
                    }
                } //  foreach ($ids as $awb) ends here

                if (isset($pushToClientData)) {
                    $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
                    if (isset($arrMain[0])) {
                        $rawdata0 = json_encode($arrMain[0]);
                        DB::table('client_api_scheduler')->insert([
                            'raw_data' => $rawdata0,
                            'updated_by' => Auth::user()->branch
                        ]);
                    }
                    if (isset($arrMain[1])) {
                        $rawdata1 = json_encode($arrMain[1]);
                        DB::table('client_api_scheduler')->insert([
                            'raw_data' => $rawdata1,
                            'updated_by' => Auth::user()->branch
                        ]);
                    }
                    if (isset($arrMain[2])) {
                        $rawdata2 = json_encode($arrMain[2]);
                        DB::table('client_api_scheduler')->insert([
                            'raw_data' => $rawdata2,
                            'updated_by' => Auth::user()->branch
                        ]);
                    }
                    if (isset($arrMain[3])) {
                        $rawdata3 = json_encode($arrMain[3]);
                        DB::table('client_api_scheduler')->insert([
                            'raw_data' => $rawdata3,
                            'updated_by' => Auth::user()->branch
                        ]);
                    }
                }
            } // if(!empty($data) && $data->count()) ends here

        } // if($request->hasFile('import_file')) eds here
        else {
            \Session::flash('error_message', "No File was Uploaded ! Please select a valid excel file");
        }

        return redirect('rto/upload');
    }

    public function final_status()
    {
        return view('rto.final_status');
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

        if ($request->hasFile('pod')) {
            $image = $request->file('pod');
            $name = 'Pod_' . time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('/Pod_Slips');
            $image->move($destinationPath, $name);
        }

        foreach ($awbs as $awb) {

            $consignment = Consignment::where('awb', $awb)->first();

            if ($consignment) {
                if ($consignment->current_status == \Config::get('constants.rtoCompletedbyHub') && $consignment->prev_status == \Config::get('constants.rtoVerifiedbyHub')) {
                    $rtoBag = RtoBag::find($consignment->rto_bag_id);

                    if ($request->status == "Return Delivered") {
                        $current_status = \Config::get('constants.rtoFinalstatus');
                    } else {
                        $current_status = "RTO Undelivered";
                    }

                    ConsignmentUpdate::create([
                        'consignment_id' => $consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => $consignment->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => $current_status,
                        'remarks' => $request->status . ' - '  . $request->remarks,
                        'bag_code' => ($rtoBag == '') ? "" : $rtoBag->bag_code,
                        'drs_code' => $consignment->drs_code,
                        'pod_code' => $consignment->pod_code
                    ]);
                    $consignment = Consignment::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => $current_status,
                        'prev_status' => \Config::get('constants.rtoCompletedbyHub'),
                        'bag_code' => $consignment->bag_code,
                        'bag_id' => $consignment->bag_id,
                        'pod_location' => "Pod_Slips/" . $name
                    ]);
                    if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "nyka") {
                        $pushToClientData[] = [
                            'awb' => $consignment->awb,
                            'current_status' => $current_status,
                            'remarks' => $consignment->remarks,
                            'customer_name' => $consignment->customer_name,
                            'updatedBy' => Auth::user()->username,
                            'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                            'location'  =>  Auth::user()->branch,
                            'to_location' => '',
                        ];
                    }

                    $founds[] = $awb;
                } else {
                    $hasErrors[] = $awb;
                }
            } else {
                $notFounds[] = $awb;
            }
        }
        if (isset($pushToClientData)) {
            $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
            if (isset($arrMain[0])) {
                $rawdata0 = json_encode($arrMain[0]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata0,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[1])) {
                $rawdata1 = json_encode($arrMain[1]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata1,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[2])) {
                $rawdata2 = json_encode($arrMain[2]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata2,
                    'updated_by' => Auth::user()->branch
                ]);
            }
            if (isset($arrMain[3])) {
                $rawdata3 = json_encode($arrMain[3]);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata3,
                    'updated_by' => Auth::user()->branch
                ]);
            }
        }
        return view('rto.final_status', compact('hasErrors', 'notFounds', 'founds'));
    }
}
