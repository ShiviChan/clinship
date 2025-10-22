<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\ReverseConsignment;
use App\ReverseConsignmentUpdate;
use App\User;
use App\Consignment;
use App\PickupOrder;
use App\PickupOrderUpdate;
use App\ConsignmentUpdate;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Input;
use DB;
//use Auth;
use Excel;
use App\StatusMapping;
use App\Order;
use App\OrderUpdate;

class TestController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */


    public function index()
    {
        die("nothing to do");
        $executionStartTime = microtime(true);
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');

        $date = \Carbon\Carbon::today()->subDays(60)->toDateString();
        $orders = Order::whereNotIn('mapped_status', ['Soft Data Upload', 'Booked', 'Not Picked/Not Handed Over', 'Manifested', 'Not Picked', 'Shipment Cancelled', 'Lost'])->whereDate('created_at', '>=', '2023-09-30')->get();

        $m = 0;

        foreach ($orders as $order) {
            $order_updates = OrderUpdate::select('current_status', 'remarks', 'created_at')->where('order_id', $order->id)->whereIn('current_status', ['Undelivered'])->orderBy('id', 'desc')->first();
            if ($order_updates) {
                $order->updateUntouched([
                    'last_attempt_date' => \Carbon\Carbon::parse($order_updates->created_at)->toDateString(),
                    'last_attempt_remarks' => $order_updates->remarks
                ]);
                $m++;
            }
        }
        echo $m . " Updated";
        die("done");

        $j = 0;
        foreach ($orders as $order) {
            $order_updates = OrderUpdate::select('current_status', 'remarks', 'created_at')->where('order_id', $order->id)->whereIn('current_status', ['Undelivered', 'Delivered'])->orderBy('id')->get();
            if (!$order_updates->isEmpty()) {
                $j++;
                $i = 0;
                foreach ($order_updates as $order_update) {
                    if ($order_update->current_status == 'Undelivered') {
                        if ($i == 0) {
                            $date = \Carbon\Carbon::parse($order_update->created_at)->toDateString();
                            // echo $date;
                            // die;
                            $order->updateUntouched([
                                'first_attempt_date' => $date,
                                'first_attempt_remarks' => $order_update->remarks,
                                'no_of_attempts' => '1'
                            ]);
                        } elseif ($date != \Carbon\Carbon::parse($order_update->created_at)->toDateString() &&  $order->no_of_attempts == '1') {
                            $order->updateUntouched([
                                'second_attempt_date' => \Carbon\Carbon::parse($order_update->created_at)->toDateString(),
                                'second_attempt_remarks' => $order_update->remarks,
                                'no_of_attempts' => '2'
                            ]);
                            $date = \Carbon\Carbon::parse($order_update->created_at)->toDateString();
                        } elseif ($date != \Carbon\Carbon::parse($order_update->created_at)->toDateString() &&  $order->no_of_attempts == '2') {
                            $order->updateUntouched([
                                'third_attempt_date' => \Carbon\Carbon::parse($order_update->created_at)->toDateString(),
                                'third_attempt_remarks' => $order_update->remarks,
                                'no_of_attempts' => '3'
                            ]);
                            $date = \Carbon\Carbon::parse($order_update->created_at)->toDateString();
                        } elseif ($date != \Carbon\Carbon::parse($order_update->created_at)->toDateString() &&  $order->no_of_attempts >= '3') {
                            // echo $order->no_of_attempts . "  " . $order_update->created_at;
                            // die;
                            $order->updateUntouched([
                                'no_of_attempts' => $order->no_of_attempts + 1
                            ]);
                            $date = \Carbon\Carbon::parse($order_update->created_at)->toDateString();
                        }
                        $i++;
                    } else {
                        if ($i == 0) {
                            $order->updateUntouched([
                                'no_of_attempts' => '1'
                            ]);
                        } else {
                            $order->updateUntouched([
                                'no_of_attempts' => $order->no_of_attempts + 1
                            ]);
                        }
                    }
                }
                //die;
            }
        }
        //die("done");


        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "Updated = " . $j . " records.";
        echo "<br>This script took $seconds seconds to execute.";
        die;

        //------------------------------------------------------------------------------------------

        $orders = Order::whereIn('awb', ['HSF15468', 'HSF15469', 'HSF15470'])->get();

        foreach ($orders as $order) {
            $res = new orderUpdate();
            if ($order->awb == 'HSF15468' || $order->awb == 'HSF15469' || $order->awb == 'HSF15470') {
                $res->createUntouched([
                    'order_id' => $order->id,
                    'location' => 'Dwarka',
                    'last_updated_by' => 'Jangoes',
                    'current_status' => 'In Transit',
                    'remarks' => 'In Transit',
                    'created_at' => '2023-11-04 11:45:08',
                    'updated_at' => '2023-11-04 11:45:08',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
                $res->createUntouched([
                    'order_id' => $order->id,
                    'location' => 'Dwarka',
                    'last_updated_by' => 'Jangoes',
                    'current_status' => 'Out For Delivery',
                    'remarks' => 'Out For Delivery',
                    'created_at' => '2023-11-05 10:15:08',
                    'updated_at' => '2023-11-05 10:15:08',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
                $res->createUntouched([
                    'order_id' => $order->id,
                    'location' => 'Dwarka',
                    'last_updated_by' => 'Jangoes',
                    'current_status' => 'Delivered',
                    'remarks' => 'Delivered',
                    'created_at' => '2023-11-05 12:45:16',
                    'updated_at' => '2023-11-05 12:45:16',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
                $order->updateUntouched([
                    'current_status' => 'Delivered',
                    'mapped_status' => 'Delivered',
                    'mapped_codes' => 'DLVD',
                    'remarks' => 'Delivered',
                    'updated_at' => '2023-11-05 12:45:16',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
            } else {
                $res->createUntouched([
                    'order_id' => $order->id,
                    'location' => 'Dwarka',
                    'last_updated_by' => 'Jangoes',
                    'current_status' => 'In Transit',
                    'remarks' => 'In Transit',
                    'created_at' => '2023-11-03 10:15:08',
                    'updated_at' => '2023-11-03 10:15:08',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
                $res->createUntouched([
                    'order_id' => $order->id,
                    'location' => 'Dwarka',
                    'last_updated_by' => 'Jangoes',
                    'current_status' => 'Out For Delivery',
                    'remarks' => 'Out For Delivery',
                    'created_at' => '2023-11-03 10:15:08',
                    'updated_at' => '2023-11-03 10:15:08',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
                $res->createUntouched([
                    'order_id' => $order->id,
                    'location' => 'Dwarka',
                    'last_updated_by' => 'Jangoes',
                    'current_status' => 'Delivered',
                    'remarks' => 'Delivered',
                    'created_at' => '2023-11-04 12:45:16',
                    'updated_at' => '2023-11-04 12:45:16',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
                $order->updateUntouched([
                    'current_status' => 'Delivered',
                    'mapped_status' => 'Delivered',
                    'mapped_codes' => 'DLVD',
                    'remarks' => 'Delivered',
                    'updated_at' => '2023-11-04 12:45:16',
                    'actual_updated_time' => \Carbon\Carbon::now()
                ]);
            }
        }
    }



    //         // RTO OFD to RTO - Transit to HUB
    //       if($consignment->current_status == \Config::get('constants.rtoCompletedbyHub'))
    //       {
    //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
    //         if ($res->current_status=='RTO OFD') {
    //           $res->delete();
    //         }
    //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
    //         if ($res->current_status=='RTO - Received By HUB') {
    //           $res->delete();
    //         }
    //         // $res->delete();
    //         $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
    //           //echo $consignment->id;die;

    //         $cons = Consignment::findorFail($consignment->id);
    //               $cons->updateUntouched([
    //                          'current_status' => $consUpdt->current_status,
    //                          'prev_status' => \Config::get('constants.rtoInitiatedbyBranch'),
    //                          're_attempt' => "1",
    //                          'is_locked' => "0",
    //                          'last_updated_on' => $consUpdt->updated_at,
    //                          'updated_at' => $consUpdt->updated_at
    //                           ]);
    //       }


    //       // Bag Verified At HUB to Undelivered
    //       elseif($consignment->current_status == \Config::get('constants.bagVerifiedHub')) {
    //         $res=ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
    //         if ($res->current_status=='Bag Verified At HUB') {
    //           $res->delete();
    //         }
    //         // $res->delete();
    //         $res2 = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();
    //           if ($res2->current_status=='Bag Verified At HUB') {
    //             $res2->delete();
    //           }
    //         $consUpdt = ConsignmentUpdate::where('consignment_id', $consignment->id)->orderBy('id','desc')->first();

    //         $cons = Consignment::findorFail($consignment->id);
    //               $cons->updateUntouched([
    //                          'current_status' => $consUpdt->current_status,
    //                          'prev_status' => \Config::get('constants.inTransitHub'),
    //                          'remarks' => "Order Cancelled By Client",
    //                          're_attempt' => "0",
    //                          'is_locked' => "0",
    //                          'last_updated_on' => $consUpdt->updated_at,
    //                          'updated_at' => $consUpdt->updated_at
    //                           ]);
    //   }
    //         }
    //     }
    //     return("done");
    // } // public function index() ends here.

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {

        //echo "<pre>";print_r($request->all());die;
        ini_set('max_execution_time', 6000);
        ini_set('memory_limit', '1024M');

        if (Input::get('date_from')) {
            $date_from = $request->date_from;
        } else {
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('date_to')) {
            $date_to = $request->date_to;
        } else {
            $date_to = \Carbon\Carbon::today()->toDateString();
        }

        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();

        //echo $date_from.", ".$date_to;

        $cons = Consignment::select('id', 'awb', 'bag_code', 'bag_id', 'branch')->whereIn('awb', ['SHOC5538', 'SHOC5541', 'SHOC5548', 'SHOC5551', 'SHOC5552', 'SHOC5553', 'SHOC5554', 'SHOC5605', 'SHOC5606', 'SHOC5555', 'SHOC5556', 'SHOC5557', 'SHOC5662', 'SHOC5663', 'SHOC5664', 'BBC000977', 'BBC000978', 'BBC000979', 'BBC000980', 'BBC000981', 'BBC000982', 'BBC000983', 'BBC000984', 'BBC000985', 'BBC000986', 'BBC000987', 'BBC000988', 'BBC000989', 'BBC000990', 'BBC000991', 'BBC000992', 'BBC000993', 'BBC000994', 'BBC000995', 'BBC000996', 'BBC000997', 'BBC000998', 'BBC000999', 'BBC001000', 'BBC001001', 'BBC001002', 'BBC001003', 'BBC001004', 'BBC001005', 'BBC000971', 'BBC000972', 'BBC000973', 'BBC000974', 'BBC000975', 'BBC000976', 'BBC000940', 'BBC000941', 'BBC000942', 'BBC000943', 'BBP000036', 'BBC000945', 'BBC000946', 'BBC000947', 'BBC000948', 'BBC000949', 'BBC000950', 'BBC000951', 'BBC000952', 'BBC000953', 'BBC000954', 'BBC000955', 'BBC000956', 'BBC000957', 'BBC000958', 'BBC000959', 'BBC000960', 'BBC000961', 'BBC000962', 'BBC000963', 'BBC000964', 'BBC000965', 'BBC000966', 'BBC000967', 'BBC000968', 'BBC000969', 'BBC000970'])->where('branch', 'like', 'Securaexmover')->orderBy('updated_at')->get();

        //echo "<pre>";print_r($cons->toArray());die;
        if (!$cons->isEmpty()) {
            foreach ($cons as $con) {
                ConsignmentUpdate::create([
                    'consignment_id' => $con->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => 'Securaexmover',
                    'last_updated_by' => 'Securaexmover',
                    'current_status' => \Config::get('constants.outForWow'),
                    'bag_code' => $con->bag_code,
                    'remarks' => ''
                ]);

                Consignment::where('id', $con->id)
                    ->update([
                        'delivery_partner_awb' => $con->awb,
                        'delivery_partner' => 'WOW',
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => 'Securaexmover',
                        'current_status' => \Config::get('constants.outForWow'),
                        'prev_status' => \Config::get('constants.inScanbranch'),
                        'bag_code'        => $con->bag_code,
                        'bag_id'          => $con->bag_id,
                        'branch' => $con->branch,
                        'first_attempt_date' => \Carbon\Carbon::now()->toDateString()
                    ]);
            }
        }

        return "Done";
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

    public function importExcelTest(Request $request)
    {
        return view('test');
    }


    public function doImportExcelTest(Request $request)
    {
        die("locked");
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');

        if ($request->hasFile('import_file')) {
            $path = $request->file('import_file')->getRealPath();

            $data = Excel::load($path, function ($reader) {
            })->get();

            if (!empty($data) && $data->count()) {

                if (!empty($data)) {
                    $mydata[] = $data;


                    $i = 0;
                    foreach ($mydata as $key => $value) {

                        if (!empty($value)) {

                            foreach ($value as $v) {
                                // echo "<pre>";
                                // print_r($v);
                                // echo $v['airwaybill'];
                                // die;
                                //dd($v);die();
                                if (isset($v['airwaybill']) && !empty($v['airwaybill'])) :
                                    // echo trim($v['airwaybill']);
                                    // die;
                                    // DB::enableQueryLog();
                                    $cuId = Order::where('awb', trim($v['airwaybill']))->where('mapped_status', 'like', '%Soft Data Upload%')->first();
                                    // dd(DB::getQueryLog());

                                    // echo "<pre>";
                                    // print_r($cuId);
                                    // //echo $v['airwaybill'];
                                    // dd($cuId);
                                    // die("frd");

                                    if ($cuId) {
                                        $cuId->updateUntouched([
                                            'created_at' => \Carbon\Carbon::parse($v['order_date'])->toDateTimeString(),
                                            'updated_at' => \Carbon\Carbon::parse($v['order_date'])->toDateTimeString(),
                                            'mapped_status' => 'Booked',
                                            'delivery_partner_awb' => $v['dp_awb'],
                                            'delivery_partner' => $v['dp_name'],
                                        ]);
                                        $i++;
                                    }

                                endif;
                            }
                        }
                    }

                    //echo "<pre>";print_r(json_encode($insert));die;

                }
            }
            return $i . "  done";
        }

        return "not done";

        return back()->with('error', 'Please Check your file, Something is wrong there.');
    }
}
