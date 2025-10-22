<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use Auth;
use DB;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Storage;

class ConsignmentVerifyController extends Controller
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

        return view('consignment-verify.index');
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
        $executionStartTime = microtime(true);
        $i = 0;
        //echo "<pre>";print_r($request->awbs);die;

        $sddPincodes  = array('110005', '110008', '110015', '110027', '110060', '110055', '110028', '110007', '110009', '110033', '110034', '110035', '110052', '110088', '110054', '110084', '110085', '110089', '110036', '110042', '110018', '110026', '110041', '110063', '110086', '110087', '110056', '110081', '110083', '110017', '110016', '110030', '110074', '110070', '110029', '110049', '110062', '110080', '110021', '110022', '110023', '110057', '110066', '110067', '110068', '110078', '110059', '110043', '110058', '110075', '110077', '110045', '110010', '110038', '110046', '110061', '110071', '122002', '122006', '122007', '122008', '122009', '122010', '122011', '122015', '122016', '122017', '122018', '122019', '122022', '122010');

        $totalConsignments = count(array_unique($request->awbs));
        //echo $totalConsignments;die;
        if ($totalConsignments > 0) {
            $consignments = Consignment::select('id', 'awb', 'current_status', 'prev_status', 'transit_to_hub', 'inscan_by', 'inscan_date', 'bag_code', 'customer_name', 'branch', 'pincode')->whereIn('awb', $request->awbs)->get();

            $totalConsignments = count($consignments);
            //echo count($consignments);die;								
            foreach ($consignments as $row) {
                if (($row->current_status == \Config::get('constants.softDataupload') && $row->prev_status == '') || ($row->current_status == \Config::get('constants.bagVerifiedHub') && $row->prev_status == \Config::get('constants.inTransitHub')) || ($row->current_status == \Config::get('constants.shipmentPickedUp') && $row->prev_status == \Config::get('constants.outForPickup')) || ($row->current_status == \Config::get('constants.outForPickup') && $row->prev_status == \Config::get('constants.softDataupload'))) {
                    ConsignmentUpdate::create([
                        'consignment_id' => $row->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => Auth::user()->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => ($row->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub'),
                        'bag_code' => ($row->transit_to_hub == 1) ? $row->bag_code : null,
                        //'drs_code' => ''
                    ]);
                    // $consignment = Consignment::findorFail($consignment->id);
                    if (strtolower(trim(Auth::user()->username)) == 'test-hub') {
                        Consignment::where('id', $row->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($row->current_status),
                                'current_status' => ($row->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub')
                            ]);
                    } else {
                        Consignment::where('id', $row->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($row->current_status),
                                'current_status' => ($row->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub'),
                                'inscan_date'     => ($row->transit_to_hub == 1) ? $row->inscan_date : \Carbon\Carbon::now(),
                                'inscan_by'     => ($row->transit_to_hub == 1) ? $row->inscan_by : Auth::user()->username,
                                'shipment_type'     => in_array($row->pincode, $sddPincodes) ? "SDD" : null,
                            ]);
                    }

                    if (strtolower(trim($row->customer_name)) == "1mghs" || strtolower(trim($row->customer_name)) == "prpl" || strtolower(trim($row->customer_name)) == "shcs" || strtolower(trim($row->customer_name)) == "pckr" || strtolower(trim($row->customer_name)) == "nyka") {
                        $pushToClientData[] = [
                            'awb' => $row->awb,
                            'current_status' => ($row->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub'),
                            'remarks' => $row->remarks,
                            'customer_name' => $row->customer_name,
                            'updatedBy' => Auth::user()->username,
                            'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                            'location'  =>  Auth::user()->branch,
                            'to_location' => $row->branch,
                        ];
                    }

                    $i++;
                    \Session::flash('success_message', "Total Number of Consignments In Scanned: <strong>$totalConsignments</strong> <br /><br /> In Scan done Successfully for AWB ! : " . implode(" ", array_unique($request->awbs)));
                }
            }
            // print_r($pushToClientData);die;
            if (isset($pushToClientData)) {
                $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 8));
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
                if (isset($arrMain[4])) {
                    $rawdata4 = json_encode($arrMain[4]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata4,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[5])) {
                    $rawdata5 = json_encode($arrMain[5]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata5,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[6])) {
                    $rawdata6 = json_encode($arrMain[6]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata6,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[7])) {
                    $rawdata7 = json_encode($arrMain[7]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata7,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
            }
        }

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        $logStoragePath = Storage::disk('local')->path('logs');
        $logfile = $logStoragePath . '/hub/stages.txt';
        $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . \Config::get('constants.inScanhub') . "\n";
        $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
        file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);

        return view('consignment-verify.index');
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
