<?php

namespace App\Http\Controllers;

use App\Bag;
use App\User;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Redirect;

class MultipleBagTransitController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }

        //DB::enableQueryLog();
        //die("faraz");
        $bags = Bag::where('transit_to_hub', '=', 0)->where('created_by', Auth::user()->branch)->where('to_branch', Input::get('branch'))->whereDate('created_at', $date)->orderByRaw('case when in_transit LIKE 0 and is_verified like "0" then 0 when in_transit LIKE 1 and is_verified like "0" then 1 else 2 end')->orderBy('updated_at', 'DESC')->with('bag_consignments:id,awb,bag_id')->paginate(30);
        $branchs = User::where('user_type', '4')->where('hub', Auth::user()->branch)->orderBy('branch', 'ASC')->get();

        return view('multiple_transit.index', compact('bags', 'branchs'));
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
        if ($request->bag_id == '') {
            return Redirect::back()->withErrors(['error' => 'Bag not selected']);
        }
        $i = 0;
        $executionStartTime = microtime(true);
        $status = ($request->status) ? '1' : '0';
        foreach ($request->bag_id as $bagId) {
            $bag = Bag::select('id', 'bag_code', 'transit_to_hub', 'in_transit')->whereHas('bag_consignments', function ($q) {
                $q->select('id');
            })->with(array('bag_consignments' => function ($query) {
                $query->select('id', 'awb', 'branch', 'bag_id', 'current_status', 'prev_status', 'transit_to_hub', 'remarks', 'branch', 'customer_name');
            }))->findorFail($bagId);
            $bag->update([
                'in_transit' => '1',
            ]);
            $curr_status = '';
            foreach ($bag->bag_consignments as $bag_consignment) {
                if ($bag_consignment->current_status == \Config::get('constants.baggingCreated') && ($bag_consignment->prev_status == \Config::get('constants.inScanhub') || $bag_consignment->prev_status == \Config::get('constants.receivedAthub'))) {
                    ConsignmentUpdate::create([
                        'consignment_id' => $bag_consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => Auth::user()->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.inTransit'),
                        'remarks' => '',
                        'bag_code' => $bag->bag_code,
                        'drs_code' => ''
                    ]);
                    Consignment::where('id', $bag_consignment->id)
                        ->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'prev_status' => trim($bag_consignment->current_status),
                            'current_status' => \Config::get('constants.inTransit'),
                            'bag_code' => $bag->bag_code,
                            'bag_id'   => $bag->id
                        ]);


                    if (strtolower(trim($bag_consignment->customer_name)) == "1mghs" || strtolower(trim($bag_consignment->customer_name)) == "prpl" || strtolower(trim($bag_consignment->customer_name)) == "shcs" || strtolower(trim($bag_consignment->customer_name)) == "pckr" || strtolower(trim($bag_consignment->customer_name)) == "nyka") {
                        $pushToClientData[] = [
                            'awb' => $bag_consignment->awb,
                            'current_status' => \Config::get('constants.inTransit'),
                            'remarks' => $bag_consignment->remarks,
                            'customer_name' => $bag_consignment->customer_name,
                            'updatedBy' => Auth::user()->username,
                            'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                            'location'  =>  Auth::user()->branch,
                            'to_location' => $bag_consignment->branch,
                        ];
                    }


                    $i++;
                    $curr_status = \Config::get('constants.inTransit');
                } else {
                    \Session::flash('error_message', "Consignment AWB : $bag_consignment->awb has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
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
                unset($pushToClientData);
            }
        }



        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        $logStoragePath = Storage::disk('local')->path('logs');
        $logfile = $logStoragePath . '/hub/stages.txt';
        $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . $curr_status . "\n";
        $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
        file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);

        \Session::flash('success_message', 'Bagging In Transit To Branch.');
        return redirect('multi-bag-transit');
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
