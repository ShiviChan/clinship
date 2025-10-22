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

class DelhiveryStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:delhiveryStatusSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of orders sent to Delhivery delivery partner';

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
        $orders = Order::where('delivery_partner', 'Delhivery')->whereNotIn('mapped_status', ["Delivered", "RTO Delivered", "Soft Data Upload", "Lost"])->whereDate('created_at', '>=', $date)->get();

        // $orders = Order::where('delivery_partner', 'Delhivery')->whereIn('awb', ['HSB14748','HSB14849','HSB14870','HSB14879','HSB14898','HSB14939','HSB14940','HSB14959','HSB14960','HSB14962','HSB14963','HSB14964','HSB14967','HSB14970','HSB14971','HSB14972','HSB14973','HSB14975','HSB14990','HSB14993','HSB15002','HSB15007','HSB15016','HSB15024','HSB15025','HSB15027','HSB15045','HSB15049','HSB15061','HSB15064','HSB15074','HSB15082','HSB15088','HSB15094','HSB15124','HSM18952','HSM18993','HSM19009','HSM19010','HSM19012','HSM19013','HSM19014','HSM19015','HSM19017','HSM19018','HSM19023','HSM19026','HSM19052','HSM19062','HSM19076','HSM19094','HSM19096','HSM19104','HSM19112','HSM19114','HSM19133','HSM19139','HSM19175','HSM19179','HSM19181','HSM19182','HSM19195','HSM19229','HSM19244'])->get();

        $k = $orders->count();
        if (!$orders->isEmpty()) {
            foreach ($orders as $order) {
                $client = new Client();
                $res = $client->get('https://track.delhivery.com/api/v1/packages/json?waybill=' . trim($order->delivery_partner_awb) . '&token=65065038dbe27ed885f39aa3bfb744749f9a570e');

                $finalResults = json_decode($res->getBody(), true);

                if (array_key_exists("Error", $finalResults)) {
                    echo "Tracking API error in " . $order->delivery_partner_awb . ". Error message - " . $finalResults['Error'] . "\r\n";
                } else {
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
                    $updatedAt = \Carbon\Carbon::parse($finalResults['ShipmentData'][0]['Shipment']['Status']['StatusDateTime'])->toDateTimeString();

                    if ($updatedAt > $order->updated_at) {
                        //die("inside");
                        $scans = $finalResults['ShipmentData'][0]['Shipment']['Scans'];
                        $i = $i + 1;
                        foreach ($scans as $scan) {
                            $updatedAt = \Carbon\Carbon::parse($scan['ScanDetail']['ScanDateTime'])->toDateTimeString();

                            if ($updatedAt > $order->updated_at) {
                                $rto_initiated = $order->rto_initiated;
                                $remarks = trim($scan['ScanDetail']['Instructions']);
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
                                } elseif ($remarks == 'Deferred Date has been set' || $remarks == 'Whatsapp verified cancellation') {
                                    $mapped_status = 'Undelivered';
                                    $mapped_code = 'NDR';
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

                                if ($mapped_status == 'In Transit' && $order->intransit_on == null) {
                                    $intransitOn = \Carbon\Carbon::parse($updatedAt)->toDateString();
                                }

                                $orderUpdate = new orderUpdate();
                                $orderUpdate->createUntouched([
                                    'order_id' => $order->id,
                                    'location' => trim($scan['ScanDetail']['ScannedLocation']),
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
                    //die("Outside");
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
