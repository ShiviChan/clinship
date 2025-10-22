<?php

namespace App\Http\Controllers;

use App\Bag;
use App\User;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use DB;
use Illuminate\Support\Arr;

class SpecificBranchBaggingController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {

        $hubs = User::where('user_type', '1')->where('is_searchable', '1')->WhereNotNull('branch')->where('branch', '!=', Auth::user()->branch)->orderBy('branch')->get();
        $branches = User::where('hub', trim(Auth::user()->branch))->where('user_type', '4')->where('is_searchable', '1')->orderBy('branch')->get();

        return view('specific_branch_bagging.index', compact('branches', 'hubs'));
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
        if ($request->bag_awb[0] == '' || $request->bag_awb[0] == null) {
            return back()->with('error_message', 'Woops!! trying to create empty bag');
        }
        if (!isset($request->bag_code) || $request->bag_code == '') {
            return back()->with('error_message', 'Woops!! Bag could not be created. Reason: Empty Bag code. Please try again');
        }
        $items = explode(",", $request->bag_awb[0]);
        $bag = Bag::create([
            'bag_code' => $request->bag_code,
            'seal_number' => $request->seal_number,
            'to_branch' => $request->branch_to,
            'created_by' => Auth::user()->branch,
            'transit_to_hub' => 0
        ]);
        $bag_id = $bag->id;
        $stepMissings = array();
        $founds = array();
        $cancelled = array();
        foreach ($items as $item) {
            $cons = Consignment::select('id', 'awb', 'branch', 'prev_status', 'current_status', 'transit_to_hub', 'remarks', 'customer_name')->where('awb', $item)->first();

            if (($cons->current_status == 'In Scan - HUB' && $cons->prev_status == 'Soft Data Upload') || ($cons->current_status == 'In Scan - HUB' && $cons->prev_status == 'Picked Up') || ($cons->current_status == 'Shipment Received At HUB' && $cons->prev_status == 'Bag Verified At HUB') || ($cons->current_status == 'Shipment Received At HUB' && $cons->prev_status == 'In Transit To HUB') || ($cons->current_status == 'In Scan - HUB' && $cons->prev_status == 'Out for Pickup')) {
                ConsignmentUpdate::create([
                    'consignment_id' => $cons->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => Auth::user()->branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('constants.baggingCreated'),
                    'bag_code' => $request->bag_code,
                ]);

                Consignment::where('id', $cons->id)
                    ->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'prev_status' => trim($cons->current_status),
                        'current_status' => \Config::get('constants.baggingCreated'),
                        'bag_code' => $request->bag_code,
                        'bag_id'   => $bag_id,
                        'transit_to_hub' => 0,
                    ]);
                $founds[] = $cons->awb;

                if (strtolower(trim($cons->customer_name)) == "1mghs" || strtolower(trim($cons->customer_name)) == "prpl" || strtolower(trim($cons->customer_name)) == "shcs" || strtolower(trim($cons->customer_name)) == "pckr" || strtolower(trim($cons->customer_name)) == "nyka") {
                    $pushToClientData[] = [
                        'awb' => $cons->awb,
                        'current_status' => \Config::get('constants.baggingCreated'),
                        'remarks' => $cons->remarks,
                        'customer_name' => $cons->customer_name,
                        'updatedBy' => Auth::user()->username,
                        'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                        'location'  =>  Auth::user()->branch,
                        'to_location' => $cons->branch,
                    ];
                }
            } elseif ($cons->current_status == \Config::get('constants.deliveryStatus3') && trim($cons->remarks) == 'Order Cancelled By Client') {
                $cancelled[] = $cons->awb;
            } else {
                $stepMissings[] = $cons->awb;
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
        $arr = array('stepMissings' =>  implode(',', $stepMissings), 'founds' => implode(',', $founds), 'cancelled' => implode(',', $cancelled));

        return back()->with('responseMessages', $arr);
    }

    public function show($id)
    {
    }

    public function edit($id)
    {
    }

    public function update(Request $request, $id)
    {
    }

    public function destroy($id)
    {
    }
}
