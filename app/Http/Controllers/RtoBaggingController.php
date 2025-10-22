<?php

namespace App\Http\Controllers;

use App\User;
use App\RtoBag;
use App\CoLoader;
use Carbon\Carbon;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Redirect;
use DB;

class RtoBaggingController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {

        if ($request->date == '') {
            $date = Carbon::today();
        } else {
            $date = $request->date;
        }

        $rtoBags = RtoBag::where('hub', Auth::user()->username)->whereDate('created_at', $date)->orderBy('updated_at', 'desc')->get();

        return view('rto-bagging.index', compact('rtoBags'));
    }


    public function create()
    {
    }

    public function store(Request $request)
    {
        $awbs = array_map('trim', explode("\n", $request->awb_no));

        $awbNotFound = array();
        $statusMismatch = array();
        $receviedByHub = array();

        if (!empty($awbs)) {

            foreach ($awbs as $awb) {
                $findAwb = Consignment::where('awb', $awb)->get();

                $checkAwbSDU = Consignment::where(function ($query) {
                    $query->where('current_status', '=', 'RTO Bag Verified At HUB')
                        ->orWhere('current_status', '=', 'Process to be RTO');
                })->where(function ($query) {
                    $query->where('prev_status', '=', 'RTO Bag Transit To HUB')
                        ->orWhere('prev_status', '=', 'Undelivered');
                })->where('awb', $awb)->get();

                // $checkAwbSDU = Consignment::where('awb', $awb)->where('current_status', 'RTO Bag Verified At HUB')->where('prev_status', 'RTO Bag Transit To HUB')->get();
                if ($findAwb->isEmpty()) {
                    $awbNotFound[] = $awb;
                } else {
                    if ($checkAwbSDU->isEmpty()) {
                        $statusMismatch[] = $awb;
                    } else {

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

                        $receviedByHub[] = $awb;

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
                    }
                }
            }
        }
        if (isset($pushToClientData)) {
            $rawdata = json_encode($pushToClientData);
            DB::table('client_api_scheduler')->insert([
                'raw_data' => $rawdata,
                'updated_by' => Auth::user()->branch
            ]);
        }
        Session::flash('message',  ['notFound' => implode(",", $awbNotFound), 'statusMismatch' => implode(",", $statusMismatch), 'receviedByHub' => implode(",", $receviedByHub)]);
        return Redirect::action('RtoBaggingController@rtoInScan');
    }



    public function show($id)
    {


        $rtoBag = RtoBag::find($id);
        $rtoBag->is_verified = "1";
        $rtoBag->save();


        // RtoBag::where('id', $id)->update([
        //     'is_verified' =>  1
        // ]);
        $consignment = Consignment::where('rto_bag_id', $id)->where('current_status', 'RTO Bag Transit To HUB')->where('prev_status', 'RTO Bag Created')->get();

        // return $consignment;
        foreach ($consignment as $item) {
            // echo 'hello ' ;die;
            ConsignmentUpdate::create([
                'consignment_id' => $item->id,
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'location' => Auth::user()->branch,
                'last_updated_by' => Auth::user()->username,
                'current_status' => 'RTO Bag Verified At HUB',
                'remarks' => $item->remarks,
                'drs_code' => $item->drs_code,
                'bag_code' => $rtoBag->bag_code,
            ]);

            Consignment::where('id', $item->id)->update([
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'last_updated_by' => Auth::user()->username,
                'current_status' => 'RTO Bag Verified At HUB',
                'prev_status' => 'RTO Bag Transit To HUB',
                'rto_reason' => $item->remarks,
                'rto_awb' => 'RTO-' . $item->awb,
            ]);

            if (strtolower(trim($item->customer_name)) == "1mghs" || strtolower(trim($item->customer_name)) == "prpl" || strtolower(trim($item->customer_name)) == "shcs" || strtolower(trim($item->customer_name)) == "nyka") {
                $pushToClientData[] = [
                    'awb' => $item->awb,
                    'current_status' => 'RTO Bag Verified At HUB',
                    'remarks' => $item->remarks,
                    'customer_name' => $item->customer_name,
                    'updatedBy' => Auth::user()->username,
                    'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                    'location'  =>  Auth::user()->branch,
                    'to_location' => $rtoBag->hub,
                ];
            }
        }

        if (isset($pushToClientData)) {
            $rawdata = json_encode($pushToClientData);
            DB::table('client_api_scheduler')->insert([
                'raw_data' => $rawdata,
                'updated_by' => Auth::user()->branch
            ]);
        }

        return back()->with('success_message', "RTO Bag  Verified Successfully");
    }


    public function edit($id)
    {
        $bag = RtoBag::find($id);
        // return $bag->awbs;
        return view('rto-bagging.show-bag-item', compact('bag'));
    }

    public function update(Request $request, $id)
    {
    }

    public function destroy($id)
    {
    }

    public function rtoInScan()
    {
        return view('rto-bagging.inscan');
    }
    public function create_bag_show()
    {
        $hubs = User::where('user_type', '1')->where('is_searchable', '1')->WhereNotNull('branch')->where('branch', '!=', Auth::user()->branch)->orderBy('branch')->get();

        return view('rto-bagging.create_bag', compact('hubs'));
    }
    public function create_bag(Request $request)
    {
        $awbs = array_map('trim', explode("\n", $request->awb_no));

        $awbNotFound = array();
        $statusMismatch = array();
        $bagCreated = array();

        $arrAwbs = array();

        if (!empty($awbs)) {
            $rtoBag =   RtoBag::create([
                'bag_code' => $request->bag_code,
                'seal_number' => $request->seal_number,
                'created_by' => Auth::user()->branch,
                'hub' => $request->to_hub,
            ]);
            $itemCount = 1;
            foreach ($awbs as $awb) {
                $findAwb = Consignment::where('awb', $awb)->get();
                $checkAwbSDU = Consignment::where('awb', $awb)->where('current_status', 'RTO - Received By HUB')->where('prev_status', 'RTO Bag Verified At HUB')->get();
                if ($findAwb->isEmpty()) {
                    $awbNotFound[] = $awb;
                } else {
                    if ($checkAwbSDU->isEmpty()) {
                        $statusMismatch[] = $awb;
                    } else {

                        $consignment = Consignment::find($checkAwbSDU[0]['id']);
                        $consignment->current_status = "RTO Bag Created";
                        $consignment->prev_status = "RTO - Received By HUB";
                        $consignment->last_updated_by = Auth::user()->username;
                        $consignment->last_updated_on = \Carbon\Carbon::now()->toDateString();
                        $consignment->rto_bag_id = $rtoBag->id;

                        $consignment->save();

                        $consignmentUpdate = new ConsignmentUpdate;
                        $consignmentUpdate->consignment_id = $checkAwbSDU[0]['id'];
                        $consignmentUpdate->last_updated_on = Carbon::now()->toDateString();
                        $consignmentUpdate->location = Auth::user()->username;
                        $consignmentUpdate->last_updated_by =  Auth::user()->username;
                        $consignmentUpdate->current_status =  "RTO Bag Created";
                        $consignmentUpdate->bag_code = $rtoBag->bag_code;

                        $consignmentUpdate->save();

                        $bagCreated[] = $awb;

                        $arrAwbs[] =  array('awb' =>  $awb);
                        RtoBag::where('id', $rtoBag->id)->update([
                            'item_count' =>  $itemCount++,
                            'awbs' => json_encode($arrAwbs)
                        ]);

                        if (strtolower(trim($checkAwbSDU[0]['customer_name'])) == "1mghs" || strtolower(trim($checkAwbSDU[0]['customer_name'])) == "prpl" || strtolower(trim($checkAwbSDU[0]['customer_name'])) == "shcs" || strtolower(trim($checkAwbSDU[0]['customer_name'])) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $checkAwbSDU[0]['awb'],
                                'current_status' => 'RTO Bag Created',
                                'remarks' => $checkAwbSDU[0]['remarks'],
                                'customer_name' => $checkAwbSDU[0]['customer_name'],
                                'updatedBy' => Auth::user()->username,
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  Auth::user()->branch,
                                'to_location' => $rtoBag->hub,
                            ];
                        }
                    }
                }
            }
        }
        if (isset($pushToClientData)) {
            $rawdata = json_encode($pushToClientData);
            DB::table('client_api_scheduler')->insert([
                'raw_data' => $rawdata,
                'updated_by' => Auth::user()->branch
            ]);
        }
        Session::flash('message',  ['notFound' => implode(",", $awbNotFound), 'statusMismatch' => implode(",", $statusMismatch), 'bagCreated' => implode(",", $bagCreated)]);
        return Redirect::action('RtoBaggingController@create_bag_show');
    }
    public function bagTransit(Request $request)
    {
        if ($request->date == '') {
            $date = Carbon::today();
        } else {
            $date = $request->date;
        }

        $rtoBags = RtoBag::where('created_by', Auth::user()->username)->whereDate('created_at', $date)->orderBy('updated_at', 'desc')->get();
        return view('rto-bagging.rto-transit', compact('rtoBags'));
    }
    public function makeBagTransit(Request $request)
    {


        $rtoBag = RtoBag::find($request->bag);
        $coloaders = CoLoader::where('hub_name', Auth::user()->branch)->orderBy('updated_at', 'DESC')->get();
        $id = $request->bag;
        return view('rto-bagging.transitToHub', compact('rtoBag', 'coloaders', 'id'));
    }

    public function doTransit(Request $request)
    {

        if ($request->hasFile('cd_slip')) {
            $image = $request->file('cd_slip');
            $name = 'RtoBag_' . time() . '.' . $image->getClientOriginalExtension();
            $destinationPath = public_path('/Rto_Slips');
            $image->move($destinationPath, $name);
        }

        $rtoBag = RtoBag::find($request->id);
        $rtoBag->is_transited = "1";
        $rtoBag->co_loader_name = $request->coloader;
        $rtoBag->cd_slip_image =  "Rto_Slips/" . $name;
        $rtoBag->cd_number = $request->cd_number;
        $rtoBag->trans_type = $request->trans_mode;
        $rtoBag->save();

        $consignment = Consignment::where('rto_bag_id', $request->id)->where('current_status', 'RTO Bag Created')->where('prev_status', 'RTO - Received By HUB')->get();

        foreach ($consignment as $item) {
            // echo 'hello ' ;die;
            ConsignmentUpdate::create([
                'consignment_id' => $item->id,
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'location' => Auth::user()->branch,
                'last_updated_by' => Auth::user()->username,
                'current_status' => 'RTO Bag Transit To HUB',
                'bag_code' => $rtoBag->bag_code
            ]);

            Consignment::where('id', $item->id)->update([
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'last_updated_by' => Auth::user()->username,
                'current_status' => 'RTO Bag Transit To HUB',
                'prev_status' => 'RTO Bag Created',
                'rto_reason' => $item->remarks,
                'rto_awb' => 'RTO-' . $item->awb,
            ]);

            if (strtolower(trim($item->customer_name)) == "1mghs" || strtolower(trim($item->customer_name)) == "prpl" || strtolower(trim($item->customer_name)) == "shcs" || strtolower(trim($item->customer_name)) == "nyka") {
                $pushToClientData[] = [
                    'awb' => $item->awb,
                    'current_status' => 'RTO Bag Transit To HUB',
                    'remarks' => $item->remarks,
                    'customer_name' => $item->customer_name,
                    'updatedBy' => Auth::user()->username,
                    'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                    'location'  =>  Auth::user()->branch,
                    'to_location' => $rtoBag->hub,
                ];
            }
        }

        if (isset($pushToClientData)) {
            $rawdata = json_encode($pushToClientData);
            DB::table('client_api_scheduler')->insert([
                'raw_data' => $rawdata,
                'updated_by' => Auth::user()->branch
            ]);
        }

        // return back()->with('success_message', "RTO Bag  Transited Successfully");
        Session::flash('success_message',  "RTO Bag  Transited Successfully");
        return Redirect::action('RtoBaggingController@bagTransit');
    }
    public function manifest($id)
    {
        $bag = RtoBag::findorFail($id);
        $consignments = Consignment::where('rto_bag_id', $id)->get();
        $weight = Consignment::where('rto_bag_id', $id)->sum('weight');

        return view('rto-bagging.show', compact('bag', 'consignments', 'weight'));
    }
}
