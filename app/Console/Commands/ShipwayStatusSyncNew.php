<?php

namespace App\Console\Commands;

use DB;
use Auth;
use App\Order;
use Carbon\Carbon;
use App\OrderUpdate;
use GuzzleHttp\Client;
use App\DeliveryPartner;
use Illuminate\Console\Command;
use App\StatusMapping;

class ShipwayStatusSyncNew extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:shipwayStatusSyncNew';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of orders sent to Shipway delivery partner';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
        $executionStartTime = microtime(true);
        $i = 0;
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        // DB::enableQueryLog();
        $orders = Order::where('delivery_partner', 'like', 'Shipway%')->whereNotIn('mapped_status', ["Delivered", "RTO Delivered", "Soft Data Upload", "Lost"])->whereDate('created_at', '>=', $date)->get();
        // dd(DB::getQueryLog());
        // $orders = Order::where('delivery_partner', 'like', 'Shipway%')->whereIn('awb', ['HSP00002866'])->orderBy('id')->get();
        // dd($orders);
        $k = $orders->count();
        if (!$orders->isEmpty()) {
            //tracking api success code starts here
            //$tmps = [];
            foreach ($orders as $order) {
                $client = new Client();
                $res = $client->get('https://app.shipway.com/api/getorders?awb_number=' . trim($order->delivery_partner_awb) . '&shipment_scan_details=1', [
                    // $res = $client->get('https://app.shipway.com/api/getorders?orderid=hsf20251', [
                    'headers' => [
                        'Content-Type' => 'application/json'
                    ],
                    'auth' => [
                        'finance@jangoes.com',
                        '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
                    ]
                ]);
                // echo $order->awb;
                $finalResults = json_decode($res->getBody(), true);
                // dd($finalResults);
                if ($finalResults['success'] == false || !isset($finalResults['message'][0]['shipment_scan_details'])) {
                    if ($finalResults['success'] == false)
                        echo $finalResults['message'] . "\r\n\r\n";
                    else
                        echo "Shipment Status Scan is missing for AWB No. - $order->awb \r\n\r\n";
                } else {
                    // echo "<pre>";
                    // print_r($finalResults['message'][0]['shipment_scan_details']);
                    // echo end($finalResults['message'][0]['shipment_scan_details'])['datetime'];
                    // die;
                    $firstAttemptDate = $order->first_attempt_date;
                    $firstAttemptRemarks = $order->first_attempt_remarks;
                    $secondAttemptDate = $order->second_attempt_date;
                    $secondAttemptRemarks = $order->second_attempt_remarks;
                    $thirdAttemptDate = $order->third_attempt_date;
                    $thirdAttemptRemarks = $order->third_attempt_remarks;
                    $deliveredOn = $order->delivered_on;
                    $intransitOn = $order->intransit_on;
                    $numberOfAttempts = $order->no_of_attempts;
                    $rto_initiated = $order->rto_initiated;
                    $lastAttemptDate = $order->last_attempt_date;
                    $lastAttemptRemarks = $order->last_attempt_remarks;
                    $j = 0;
                    // echo current($finalResults['message'][0]['shipment_scan_details'])['time'];
                    // die;
                    if (current($finalResults['message'][0]['shipment_scan_details'])['time'] > $order->updated_at) {
                        //$tmps[] = $order->awb;
                        $i = $i + 1;
                        foreach (array_reverse($finalResults['message'][0]['shipment_scan_details']) as $val) {
                            // echo $val['time'];
                            // die;
                            if ($val['time'] > $order->updated_at) {
                                $rto_initiated = $order->rto_initiated;

                                $remarks = trim($val['status_detail']);

                                $res = StatusMapping::where('dp_status', $remarks)->first();

                                if ($res) {
                                    if ($rto_initiated == 1 && $res->our_status != 'RTO Delivered') {
                                        $mapped_status = 'RTO In Transit';
                                        $mapped_code = 'RTI';
                                    } else {
                                        if ($remarks == 'Code verified cancellation' || $remarks == 'No client instructions to Reattempt' || $remarks == 'Returned as per Security Instructions' || $remarks == 'Returned. Ageing limit crossed' || $remarks == 'Return Center Changed' || $remarks == 'Returned as per Client Instructions' || $remarks == 'Status Changed' || $remarks == 'IVR verified cancellation' || $remarks == 'Dispatched for RTO' || $remarks == 'Return To Origin' || $res->our_status == 'RTO In Transit' && $res->our_status != 'RTO Delivered') {
                                            $j = $j + 1;
                                            if ($j == 1) {
                                                $order->updateUntouched([
                                                    'rto_initiated' => 1,
                                                    'rto_initiated_on' => \Carbon\Carbon::parse(trim($val['time']))->toDateString()
                                                ]);
                                                if ($order->no_of_attempts == '0') {
                                                    $numberOfAttempts = '1';
                                                    $firstAttemptDate = \Carbon\Carbon::parse(trim($val['time']))->toDateString();
                                                    $firstAttemptRemarks = $remarks;
                                                    $lastAttemptDate = $firstAttemptDate;
                                                    $lastAttemptRemarks = $remarks;
                                                }
                                            }
                                            $mapped_status = 'RTO In Transit';
                                            $mapped_code = 'RTI';
                                        } elseif ($j > 0 && $res->our_status != 'RTO Delivered') {
                                            $mapped_status = 'RTO In Transit';
                                            $mapped_code = 'RTI';
                                        } else {
                                            $mapped_status = $res->our_status;
                                            $mapped_code = $res->our_codes;
                                        }
                                    }
                                } else {
                                    $mapped_status = "Others";
                                    $mapped_code = 'OTH';
                                }

                                if ($remarks == 'Recipient unavailable.Establishment closed' && $order->rto_initiated == 1) {
                                    $mapped_status = "RTO Undelivered";
                                    $mapped_code = 'RNDR';
                                }

                                if ($mapped_status == 'Undelivered') {

                                    $res = OrderUpdate::where('order_id', $order->id)->where('current_status', 'Undelivered')->count();

                                    if ($res) {
                                        $res2 = OrderUpdate::where('order_id', $order->id)->where('current_status', 'Undelivered')->latest()->first();
                                        $lastRecordDate = \Carbon\Carbon::parse($res2->created_at)->toDateString();
                                        $currentRecordDate = \Carbon\Carbon::parse(trim($val['time']))->toDateString();
                                        if ($lastRecordDate != $currentRecordDate && $order->no_of_attempts == 1) {
                                            $secondAttemptDate = $currentRecordDate;
                                            if ($remarks == '77') {
                                                $secondAttemptRemarks = 'Address Incomplete';
                                            } else if ($remarks == '84') {
                                                $secondAttemptRemarks = 'Door step delivery not attempted';
                                            } else if ($remarks == '81') {
                                                $secondAttemptRemarks = 'Customer wants future delivery';
                                            } else if ($remarks == '70') {
                                                $secondAttemptRemarks = 'Customer Refused To Accept';
                                            } else {
                                                $secondAttemptRemarks = $remarks;
                                            }
                                            $numberOfAttempts = 2;
                                            $lastAttemptDate = $secondAttemptDate;
                                            $lastAttemptRemarks = $remarks;
                                        } elseif ($lastRecordDate != $currentRecordDate && $order->no_of_attempts == 2) {
                                            $thirdAttemptDate = $currentRecordDate;
                                            if ($remarks == '77') {
                                                $thirdAttemptRemarks = 'Address Incomplete';
                                            } else if ($remarks == '84') {
                                                $thirdAttemptRemarks = 'Door step delivery not attempted';
                                            } else if ($remarks == '81') {
                                                $thirdAttemptRemarks = 'Customer wants future delivery';
                                            } else if ($remarks == '70') {
                                                $thirdAttemptRemarks = 'Customer Refused To Accept';
                                            } else {
                                                $thirdAttemptRemarks = $remarks;
                                            }
                                            $numberOfAttempts = 3;
                                            $lastAttemptDate = $thirdAttemptDate;
                                            $lastAttemptRemarks = $remarks;
                                        } elseif ($lastRecordDate != $currentRecordDate && $order->no_of_attempts >= 3) {
                                            $numberOfAttempts = $order->no_of_attempts + 1;
                                            $lastAttemptDate = $currentRecordDate;
                                            if ($remarks == '77') {
                                                $lastAttemptRemarks = 'Address Incomplete';
                                            } else if ($remarks == '84') {
                                                $lastAttemptRemarks = 'Door step delivery not attempted';
                                            } else if ($remarks == '81') {
                                                $lastAttemptRemarks = 'Customer wants future delivery';
                                            } else if ($remarks == '70') {
                                                $lastAttemptRemarks = 'Customer Refused To Accept';
                                            } else {
                                                $lastAttemptRemarks = $remarks;
                                            }
                                        }
                                    } else {
                                        $firstAttemptDate = \Carbon\Carbon::parse(trim($val['time']))->toDateString();
                                        if ($remarks == '77') {
                                            $firstAttemptRemarks = 'Address Incomplete';
                                        } else if ($remarks == '84') {
                                            $firstAttemptRemarks = 'Door step delivery not attempted';
                                        } else if ($remarks == '81') {
                                            $firstAttemptRemarks = 'Customer wants future delivery';
                                        } else if ($remarks == '70') {
                                            $firstAttemptRemarks = 'Customer Refused To Accept';
                                        } else {
                                            $firstAttemptRemarks = $remarks;
                                        }
                                        $numberOfAttempts = 1;
                                        $lastAttemptDate = $firstAttemptDate;
                                        $lastAttemptRemarks = $remarks;
                                    }
                                }

                                if ($mapped_status == 'Delivered') {
                                    $numberOfAttempts = $order->no_of_attempts + 1;
                                    $deliveredOn = \Carbon\Carbon::parse(trim($val['time']))->toDateString();
                                    // $lastAttemptDate = \Carbon\Carbon::parse(trim($val['time']))->toDateString();
                                    // $lastAttemptRemarks = $remarks;
                                }

                                if ($mapped_status == 'In Transit' && $order->intransit_on == null) {
                                    $intransitOn = \Carbon\Carbon::parse(trim($val['time']))->toDateString();
                                }

                                $orderUpdate = new orderUpdate();
                                $orderUpdate->createUntouched([
                                    'order_id' => $order->id,
                                    'location' => trim($val['location']),
                                    'last_updated_by' => $order->delivery_partner,
                                    'current_status' => $mapped_status,
                                    'remarks' => $remarks,
                                    'created_at' => trim($val['time']),
                                    'updated_at' => trim($val['time']),
                                    'actual_updated_time' => \Carbon\Carbon::now()
                                ]);
                                $order->updateUntouched([
                                    'last_updated_on' => \Carbon\Carbon::parse(trim($val['time']))->toDateString(),
                                    'last_updated_by' => $order->delivery_partner,
                                    'current_status' => $mapped_status,
                                    'mapped_status' => $mapped_status,
                                    'mapped_codes' => $mapped_code,
                                    'remarks' => $remarks,
                                    'prev_status' => '',
                                    'first_attempt_date' => $firstAttemptDate,
                                    'first_attempt_remarks' => $firstAttemptRemarks,
                                    'second_attempt_date' => $secondAttemptDate,
                                    'second_attempt_remarks' => $secondAttemptRemarks,
                                    'third_attempt_date' => $thirdAttemptDate,
                                    'third_attempt_remarks' => $thirdAttemptRemarks,
                                    'last_attempt_date' => $lastAttemptDate,
                                    'last_attempt_remarks' => $lastAttemptRemarks,
                                    'no_of_attempts' => $numberOfAttempts,
                                    'undelivered_reason' => ($mapped_status == 'Undelivered') ? $order->undelivered_reason . $remarks . "|" : $order->undelivered_reason,
                                    'delivered_on' => $deliveredOn,
                                    'intransit_on' => $intransitOn,
                                    'updated_at' => trim($val['time']),
                                    'actual_updated_time' => \Carbon\Carbon::now()
                                ]);

                                //echo $order->no_of_attempts." | ".$order->updated_at;die("faraz");
                            }
                        }
                    }
                }

                //tracking api success code ends here
            } // End of foreach($orders as $order)
        } // End of if(!$orders->isEmpty())
        else {
            echo "no records found. At - " . \Carbon\Carbon::now() . "\r\n\r\n";
        } // End of if(!$orders->isEmpty()) ELSE

        //print_r($tmps);

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "$k records processed and $i records synced. This script took $seconds seconds to execute at " . \Carbon\Carbon::now() . "\r\n\r\n";
    }
}
