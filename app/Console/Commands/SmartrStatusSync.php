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

class SmartrStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:smartrStatusSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of orders sent to Smartr delivery partner';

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
        $orders = Order::where('delivery_partner', 'Smartr')->whereNotIn('mapped_status', ["Delivered", "RTO Delivered", "Soft Data Upload", "Lost"])->whereDate('created_at', '>=', $date)->get();

        // $orders = Order::where('delivery_partner', 'Smartr')->whereIn('awb', ['HSR00000110','RHD0435','RHD0436','RHD0437','RHD0448','RHD0449','RHD0450','HSR00000119','RHD0453','HSR00000120','RHD0455','RHD0457','RHD0460','RHD0461','RHD0462','RHD0465','RHD0466','RHD0468','RHD0478','RHD0497','RHD0498'])->get();
        $k = $orders->count();
        if (!$orders->isEmpty()) {
            $client = new Client();
            $res = $client->post('https://api.smartr.in/api/v1/get-token/', [
                \GuzzleHttp\RequestOptions::JSON => ['username' => 'GGNJANGOES001', 'password' => 'KizDfXx8VAIgaZkQYxgM']
            ]);
            $finalResults = json_decode($res->getBody(), true);
            if ($finalResults['success']) {
                foreach ($orders as $order) {
                    $client2 = new Client();
                    $res2 = $client2->get('https://api.smartr.in/api/v1/tracking/?awb=' . trim($order->delivery_partner_awb), [
                        'headers' => [
                            'Authorization' => 'Bearer ' . $finalResults['data']['access_token']
                        ]
                    ]);

                    $finalResults2 = json_decode($res2->getBody(), true);

                    if ($finalResults2['success']) {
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

                        $updatedAt = \Carbon\Carbon::parse(current($finalResults2['data'][0]['shipmentStatus'])['eventDate'])->toDateTimeString();
                        if ($updatedAt > $order->updated_at) {
                            $i = $i + 1;
                            foreach (array_reverse($finalResults2['data'][0]['shipmentStatus']) as $val) {
                                //echo $val['eventDate'];
                                $updatedAt = \Carbon\Carbon::parse($val['eventDate'])->toDateTimeString();

                                if ($updatedAt > $order->updated_at) {
                                    $remarks =  trim($val['statusDescription']);
                                    $res = StatusMapping::where('dp_status', $remarks)->first();

                                    if ($res) {
                                        if ($remarks == 'Shipment Undelivered' && trim($val['remarks']) != '') {
                                            $remarks =  trim($val['remarks']);
                                        }
                                        $mapped_status = $res->our_status;
                                        $mapped_code = $res->our_codes;
                                    } else {
                                        $mapped_status = "Others";
                                        $mapped_code = 'OTH';
                                    }

                                    if ($remarks == 'RTO Locked') {
                                        $order->updateUntouched([
                                            'rto_initiated' => 1,
                                            'rto_initiated_on' => \Carbon\Carbon::parse($updatedAt)->toDateString()
                                        ]);
                                        if ($order->no_of_attempts == '0') {
                                            $numberOfAttempts = '1';
                                            $firstAttemptDate = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                            $firstAttemptRemarks = $remarks;
                                            $lastAttemptDate = $firstAttemptDate;
                                            $lastAttemptRemarks = $remarks;
                                        }
                                    }

                                    if ($mapped_status == 'Undelivered') {

                                        $res = OrderUpdate::where('order_id', $order->id)->where('current_status', 'Undelivered')->count();
                                        if ($res) {
                                            $res2 = OrderUpdate::where('order_id', $order->id)->where('current_status', 'Undelivered')->latest()->first();
                                            $lastRecordDate = \Carbon\Carbon::parse($res2->created_at)->toDateString();
                                            $currentRecordDate = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                            if ($lastRecordDate != $currentRecordDate && $order->no_of_attempts == 1) {
                                                $secondAttemptDate = $currentRecordDate;
                                                $secondAttemptRemarks = $remarks;
                                                $numberOfAttempts = 2;
                                                $lastAttemptDate = $secondAttemptDate;
                                                $lastAttemptRemarks = $remarks;
                                            } elseif ($lastRecordDate != $currentRecordDate && $order->no_of_attempts == 2) {
                                                $thirdAttemptDate = $currentRecordDate;
                                                $thirdAttemptRemarks = $remarks;
                                                $numberOfAttempts = 3;
                                                $lastAttemptDate = $thirdAttemptDate;
                                                $lastAttemptRemarks = $remarks;
                                            } elseif ($lastRecordDate != $currentRecordDate && $order->no_of_attempts >= 3) {
                                                $numberOfAttempts = $order->no_of_attempts + 1;
                                                $lastAttemptDate = $currentRecordDate;
                                                $lastAttemptRemarks = $remarks;
                                            }
                                        } else {
                                            $firstAttemptDate = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                            $firstAttemptRemarks = $remarks;
                                            $numberOfAttempts = 1;
                                            $lastAttemptDate = $firstAttemptDate;
                                            $lastAttemptRemarks = $remarks;
                                        }
                                    }

                                    if ($mapped_status == 'Delivered') {
                                        $numberOfAttempts = $order->no_of_attempts + 1;
                                        $deliveredOn = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                        // $lastAttemptDate = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                        // $lastAttemptRemarks = $remarks;
                                    }

                                    //echo $mapped_status . ' , ' . $order->intransit_on;
                                    //die;

                                    if ($mapped_status == 'In Transit' && $order->intransit_on == null) {
                                        $intransitOn = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                    }


                                    $orderUpdate = new orderUpdate();
                                    $orderUpdate->createUntouched([
                                        'order_id' => $order->id,
                                        'location' => trim($val['eventLocation']),
                                        'last_updated_by' => $order->delivery_partner,
                                        'current_status' => $mapped_status,
                                        'remarks' => $remarks,
                                        'created_at' => $updatedAt,
                                        'updated_at' => $updatedAt,
                                        'actual_updated_time' => \Carbon\Carbon::now()
                                    ]);
                                    $order->updateUntouched([
                                        'last_updated_on' => \Carbon\Carbon::parse($updatedAt)->toDateString(),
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
                                        'updated_at' => $updatedAt,
                                        'actual_updated_time' => \Carbon\Carbon::now()
                                    ]);
                                }
                            }
                        }
                    } else {
                        //echo $order->awb . ", " . $order->delivery_partner_awb;
                        echo "Tracking API error in " . $order->delivery_partner_awb . ". Error message - " . $finalResults2['error'] . "\r\n";
                    }
                }
            } else {
                echo "Token generation API error. " . $finalResults['message'] . "\r\n";
            }
        } // End of if(!$orders->isEmpty())
        else {
            echo "no records found. At - " . \Carbon\Carbon::now() . "\r\n";
        } // End of if(!$orders->isEmpty()) ELSE

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "$k records processed and $i records synced. This script took $seconds seconds to execute at " . \Carbon\Carbon::now() . "\r\n\r\n";
    }
}
