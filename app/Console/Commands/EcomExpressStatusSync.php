<?php

namespace App\Console\Commands;

use App\Order;
use Carbon\Carbon;
use App\OrderUpdate;
use GuzzleHttp\Client;
use App\StatusMapping;
use App\DpStatusCode;

use Illuminate\Console\Command;

class EcomExpressStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:ecomExpressStatusSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of orders sent to Ecom Express delivery partner';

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
        $orders = Order::where('delivery_partner', 'like', 'ECOM Express%')->whereNotIn('mapped_status', ["Delivered", "RTO Delivered", "Soft Data Upload"])->whereDate('created_at', '>=', $date)->get();
        $k = $orders->count();
        if (!$orders->isEmpty()) {
            //tracking api success code starts here
            foreach ($orders as $order) {
                //die($order->delivery_partner_awb);
                $client = new Client();
                $res = $client->get('https://plapi.ecomexpress.in/track_me/api/mawbd/?username=JANGOESCARELLP-EGS720385&password=Rq5XVqvSuX&awb=' . $order->delivery_partner_awb);

                // $res = $client->get('https://clbeta.ecomexpress.in/track_me/api/mawbd/?username=internaltest_staging&password=@^2%d@xhH^=9xK4U&awb=' . $order->delivery_partner_awb);

                $finalResults = simplexml_load_string($res->getBody());
                if (isset($finalResults->object)) {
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
                    $updatedAt = \Carbon\Carbon::parse($finalResults->object->field[20][0])->toDateTimeString();
                    if ($updatedAt > $order->updated_at) {
                        $scans = $finalResults->object->field[count($finalResults->object->field) - 1];
                        $count = count($scans->object) - 1;
                        $i = $i + 1;

                        for ($j = $count; $j >= 0; $j--) {
                            //print_r($scans->object[$j]->field[0]);
                            $date = trim($scans->object[$j]->field[0][0]);
                            $date = str_replace(',', '', $date);
                            $updated_at = \Carbon\Carbon::parse($date)->toDateTimeString();
                            $status = trim($scans->object[$j]->field[1][0]);
                            $reason_code_number = trim($scans->object[$j]->field[3][0]);
                            $location_city = trim($scans->object[$j]->field[6][0]);

                            if ($updated_at > $order->updated_at) {

                                $remarks = DpStatusCode::where('code', ltrim($reason_code_number, '0'))->where('dp_name', 'ECOMEX')->first();

                                if ($remarks) {
                                    if ($remarks->code == '230') {
                                        $remarks = str_replace(" ECOM's", "", $remarks->description);
                                    } else {
                                        $remarks = str_replace(" Ecom", "", $remarks->description);
                                    }
                                } else {
                                    $remarks =  "No data found for code - " . $reason_code_number;
                                }

                                $res = StatusMapping::where('dp_status', ltrim($reason_code_number, '0'))->first();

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
                                    'location' => $location_city,
                                    'last_updated_by' => $order->delivery_partner,
                                    'current_status' => $mapped_status,
                                    'remarks' => $remarks,
                                    'created_at' => $updated_at,
                                    'updated_at' => $updated_at,
                                    'actual_updated_time' => \Carbon\Carbon::now()
                                ]);

                                $order->updateUntouched([
                                    'last_updated_on' => \Carbon\Carbon::parse($updated_at)->toDateString(),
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
                                    'updated_at' => $updated_at,
                                    'actual_updated_time' => \Carbon\Carbon::now()
                                ]);
                            }
                        }
                    }
                }
                //tracking api success code ends here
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
