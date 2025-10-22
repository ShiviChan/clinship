<?php

namespace App\Http\Controllers;

use Session;
use Redirect;
use App\Driver;
use App\Riders;
use Carbon\Carbon;
use App\ForwardPrs;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Support\Arr;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;

class FrowordMobilePickupController extends Controller
{
    public function index()
    {

        $drivers = Driver::where('branch', Auth::user()->username)->where('is_hub', '1')->get();

        //    echo "<pre>"; print_r($drivers);die;


        return view('forword_pickup_mobile.index', compact('drivers'));
    }


    public function create()
    {
    }

    public function store(Request $request)
    {

        $executionStartTime = microtime(true);
        $i = 0;

        $awbs = array_map('trim', explode("\n", $request->awb_no));
        $drivers = array_map('trim', $request->driver_name);

        $awbNotFound = array();
        $notSoftDataUpload = array();
        $outForPickup = array();

        if (!empty($awbs)) {
            $mobiles = array();
            $deliveryBoy = array();
            foreach ($drivers as $driver) {
                $driverQ = Driver::getRiderMobile($driver);
                $mobiles[] = $driverQ[0]['mobile'];
                $deliveryBoy[] = $driverQ[0]['driver_name'];
            }


            $fPrs = new ForwardPrs;
            $fPrs->prs_code = $this->getForwordPrs();
            $fPrs->delivery_boy = json_encode($deliveryBoy);
            $fPrs->driver_id = json_encode($drivers);
            $fPrs->delivery_date = Carbon::now()->toDateString();
            $fPrs->created_by = Auth::user()->username;
            $fPrs->save();

            foreach ($awbs as $awb) {
                $findAwb = Consignment::where('awb', $awb)->get();
                $checkAwbSDU = Consignment::where('awb', $awb)->where('current_status', 'Soft Data Upload')->get();
                if ($findAwb->isEmpty()) {
                    $awbNotFound[] = $awb;
                } else {
                    if ($checkAwbSDU->isEmpty()) {
                        $notSoftDataUpload[] = $awb;
                    } else {

                        $consignment = Consignment::find($checkAwbSDU[0]['id']);
                        $consignment->current_status = "Out for Pickup";
                        $consignment->prev_status = "Soft Data Upload";
                        $consignment->last_updated_by = Auth::user()->username;
                        $consignment->forward_prs_id = $fPrs->id;

                        $consignment->save();

                        $consignmentUpdate = new ConsignmentUpdate;
                        $consignmentUpdate->consignment_id = $checkAwbSDU[0]['id'];
                        $consignmentUpdate->last_updated_on = Carbon::now()->toDateString();
                        $consignmentUpdate->location = Auth::user()->username;
                        $consignmentUpdate->last_updated_by =  Auth::user()->username;
                        $consignmentUpdate->current_status =  "Out for Pickup";
                        $consignmentUpdate->remarks = "Out for Pickup for Warehouse";

                        $consignmentUpdate->save();

                        $outForPickup[] = $awb;

                        if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "pckr" || strtolower(trim($consignment->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $consignment->awb,
                                'current_status' => 'Out for Pickup',
                                'remarks' => $consignment->remarks,
                                'customer_name' => $consignment->customer_name,
                                'updatedBy' => Auth::user()->name . '/' . Auth::user()->branch,
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  Auth::user()->branch,
                                'to_location' => Auth::user()->branch,
                            ];
                        }
                        $i++;
                    }
                }
            }
            // print_r($pushToClientData);die;
            if (isset($pushToClientData)) {
                $rawdata = json_encode($pushToClientData);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata,
                    'updated_by' => Auth::user()->branch
                ]);
            }
        }
        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        $logStoragePath = Storage::disk('local')->path('logs');
        $logfile = $logStoragePath . '/hub/stages.txt';
        $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . 'Out for Pickup' . "\n";
        $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
        file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);

        Session::flash('message',  ['notFound' => implode(",", $awbNotFound), 'notSDU' => implode(",", $notSoftDataUpload), 'outForPickup' => implode(",", $outForPickup)]);
        return Redirect::action('FrowordMobilePickupController@index');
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



    public function getForwordPrs()
    {
        $d = \Carbon\Carbon::today()->toDateString();
        $prs = ForwardPrs::where('created_by', 'like', Auth::user()->branch)->orderBy('id', 'desc')->first();
        if ($prs) {
            $arr = explode('/', $prs->prs_code);
        } else
            $arr = 0;
        if ($arr != 0) {
            if (count($arr) == 4) {
                if ($arr[2] == $d) {
                    $last = $arr[3] + 1;
                    $prsCode = "FPRS/" . Auth::user()->branch . "/" . $d . "/" . $last;
                } else
                    $prsCode = "FPRS/" . Auth::user()->branch . "/" . $d . "/1";
            } else
                $prsCode = "FPRS/" . Auth::user()->branch . "/" . $d . "/1";
        } else
            $prsCode = "FPRS/" . Auth::user()->branch . "/" . $d . "/1";

        return $prsCode;
    }
}
