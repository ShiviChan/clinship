<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Order;
use App\OrderUpdate;
use App\StatusMapping;
use GuzzleHttp\Client;

class JangoesStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:jangoesStatusSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of orders sent to Jangoes delivery partner';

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
        $orders = Order::where('delivery_partner', 'Jangoes')->whereNotIn('mapped_status', ["Delivered", "RTO Delivered", "Soft Data Upload", "Lost"])->whereDate('created_at', '>=', $date)->get();
        //print_r($orders->toArray());die;
        $orders = Order::where('delivery_partner', 'like', 'Jangoes')->whereIn('awb', ['HS79843'])->orderBy('id')->get();

        /*
         UPDATE `orders` SET `mapped_status` = NULL, `remarks` = NULL, `first_attempt_date` = NULL, `first_attempt_remarks` = NULL, `second_attempt_date` = NULL, `second_attempt_remarks` = NULL, `third_attempt_date` = NULL, `third_attempt_remarks` = NULL, `last_attempt_date` = NULL, `last_attempt_remarks` = NULL, `no_of_attempts` = NULL, `undelivered_reason` = NULL, `intransit_on` = NULL, `delivered_on` = NULL, `rto_initiated` = 0, `rto_initiated_on` = NULL, `updated_at` = `created_at` WHERE `awb` IN ('awb');

         DELETE FROM `order_updates` WHERE `order_id` in (SELECT `id` FROM `orders` WHERE `awb` IN ('awb')) and current_status NOT IN ('Soft Data Upload', 'Booked');

         SELECT `id`, `awb`, `delivery_partner_awb`, `delivery_partner`, `mapped_status`, `remarks`, `first_attempt_date`, `first_attempt_remarks`, `second_attempt_date`, `second_attempt_remarks`, `third_attempt_date`, `third_attempt_remarks`, `last_attempt_date`, `last_attempt_remarks`, `no_of_attempts`, `undelivered_reason`, `intransit_on`, `delivered_on`, `rto_initiated`, `rto_initiated_on`, `created_at`, `updated_at`, `actual_updated_time` FROM `orders` WHERE `awb` IN ('awb') ORDER BY `id`; 
         */


        $k = $orders->count();
        if (!$orders->isEmpty()) {
            foreach ($orders as $order) {
                $client = new Client();
                $res = $client->get('https://hub.jangoes.com/api/getaconsignment/' . $order->delivery_partner_awb);

                $finalResults = json_decode($res->getBody(), true);
                //print_r($finalResults);
                //die;
                if (array_key_exists("data", $finalResults)) {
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
                    $updatedAt = $finalResults['data']['last_updated_at'];
                    if ($updatedAt > $order->updated_at) {
                        //die("inside");
                        $scans = $finalResults['data']['history'];
                        $i = $i + 1;
                        foreach (array_reverse($scans) as $scan) {
                            // print_r($scan);
                            // die;
                            $updatedAt = $scan['date'];
                            // var_dump($updatedAt);
                            // die;

                            if ($updatedAt > $order->updated_at) {

                                $remarks =  trim($scan['remarks']);

                                $res = StatusMapping::where('dp_status', $remarks)->first();

                                if ($res) {
                                    $mapped_status = $res->our_status;
                                    $mapped_code = $res->our_codes;
                                } else {
                                    $mapped_status = "Others";
                                    $mapped_code = 'OTH';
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
                                    /* $lastAttemptDate = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                    $lastAttemptRemarks = $remarks; */
                                }

                                if ($mapped_status == 'In Transit' && $order->intransit_on == null) {
                                    $intransitOn = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                }

                                $orderUpdate = new orderUpdate();
                                $orderUpdate->createUntouched([
                                    'order_id' => $order->id,
                                    'location' => trim($scan['location']),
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
                                    'updated_at' => trim($updatedAt),
                                    'actual_updated_time' => \Carbon\Carbon::now()
                                ]);
                            }
                        }
                    }
                } else {
                    die("not found");
                }
            } // End of foreach($orders as $order)

        } // End of if(!$orders->isEmpty())
        else {
            echo "no records found. At - " . \Carbon\Carbon::now() . "\r\n";
        } // End of if(!$orders->isEmpty()) ELSE

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "$k records processed and $i records synced. This script took $seconds seconds to execute at " . \Carbon\Carbon::now() . "\r\n\r\n";
    }
}
