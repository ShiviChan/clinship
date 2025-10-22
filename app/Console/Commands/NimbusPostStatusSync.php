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

class NimbusPostStatusSync extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:nimbusPostStatusSync';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will sync status of orders sent to Nimbus Post delivery partner';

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
        $orders = Order::where('delivery_partner', 'like', 'Nimbus Post%')->whereNotIn('mapped_status', ["Delivered", "RTO Delivered", "Soft Data Upload", "Lost"])->whereDate('created_at', '>=', $date)->get();

        // $orders = Order::where('delivery_partner', 'like', 'Nimbus Post%')->whereIn('awb', ['HSP00001504'])->orderBy('id')->get();
        $k = $orders->count();
        if (!$orders->isEmpty()) {

            $client = new Client();
            $res = $client->post('https://api.nimbuspost.com/v1/users/login', [
                \GuzzleHttp\RequestOptions::JSON => ['email' => 'Manoj@jangoes.com', 'password' => 'Manoj@12345']
            ]);
            $finalResults = json_decode($res->getBody(), true);
            if ($finalResults['status'] == false) {
                echo $finalResults['message'] . "\r\n";
            } else {
                //tracking api success code starts here
                //$tmps = [];
                foreach ($orders as $order) {
                    $client = new Client();
                    $res = $client->get('https://api.nimbuspost.com/v1/shipments/track/' . trim($order->delivery_partner_awb), [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Bearer ' . $finalResults['data']
                        ]
                    ]);

                    $finalResults2 = json_decode($res->getBody(), true);
                    if ($finalResults2['status'] == false) {
                        echo $finalResults2['message'] . "\r\n";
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
                        if (current($finalResults2['data']['history'])['event_time'] > $order->updated_at) {
                            //$tmps[] = $order->awb;
                            $i = $i + 1;
                            foreach (array_reverse($finalResults2['data']['history']) as $val) {
                                if ($val['event_time'] > $order->updated_at) {
                                    $rto_initiated = $order->rto_initiated;
                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'consignee unavailable') {
                                        $remarks = 'Consignee Unavailable Reverse';
                                    } else {
                                        $remarks = trim($val['message']);
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'call placed to consignee') {
                                        $remarks = 'Call placed to consignee Reverse';
                                    } else {
                                        $remarks = trim($val['message']);
                                    }

                                    if (trim($val['message']) == '') {
                                        $remarks = 'Shipment not received from client';
                                    } else {
                                        $remarks = trim($val['message']);
                                    }

                                    $res = StatusMapping::where('dp_status', $remarks)->first();

                                    if ($res) {
                                        if ($order->delivery_partner == 'Nimbus Post - Xpressbees' && $remarks == 'Pending') {
                                            $res->our_status = 'Pickup Pending';
                                        }
                                        if ($remarks == 'Consignee Unavailable Reverse') {
                                            $remarks = trim($val['message']);
                                        }
                                        if ($remarks == 'Call placed to consignee Reverse') {
                                            $remarks = trim($val['message']);
                                        }
                                        if ($rto_initiated == 1 && $res->our_status != 'RTO Delivered') {
                                            $mapped_status = 'RTO In Transit';
                                            $mapped_code = 'RTI';
                                        } else {
                                            if ($remarks == 'Code verified cancellation' || $remarks == 'No client instructions to Reattempt' || $remarks == 'Returned as per Security Instructions' || $remarks == 'Returned. Ageing limit crossed' || $remarks == 'Return Center Changed' || $remarks == 'Returned as per Client Instructions' || $remarks == 'Status Changed' || $remarks == 'IVR verified cancellation' || $remarks == 'Dispatched for RTO' || $remarks == 'Return To Origin' || $res->our_status == 'RTO In Transit' && $res->our_status != 'RTO Delivered') {
                                                $j = $j + 1;
                                                if ($j == 1) {
                                                    $order->updateUntouched([
                                                        'rto_initiated' => 1,
                                                        'rto_initiated_on' => \Carbon\Carbon::parse(trim($val['event_time']))->toDateString()
                                                    ]);
                                                    if ($order->no_of_attempts == '0') {
                                                        $numberOfAttempts = '1';
                                                        $firstAttemptDate = \Carbon\Carbon::parse(trim($val['event_time']))->toDateString();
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
                                    } elseif ($order->delivery_partner == 'Nimbus Post - Xpressbees' && $remarks == 'Pickup Not Done') {
                                        $mapped_status = 'Not Picked Up';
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
                                            $currentRecordDate = \Carbon\Carbon::parse(trim($val['event_time']))->toDateString();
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
                                            $firstAttemptDate = \Carbon\Carbon::parse(trim($val['event_time']))->toDateString();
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
                                        $deliveredOn = \Carbon\Carbon::parse(trim($val['event_time']))->toDateString();
                                        // $lastAttemptDate = \Carbon\Carbon::parse(trim($val['event_time']))->toDateString();
                                        // $lastAttemptRemarks = $remarks;
                                    }

                                    if ($mapped_status == 'In Transit' && $order->intransit_on == null) {
                                        $intransitOn = \Carbon\Carbon::parse(trim($val['event_time']))->toDateString();
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'return accepted') {
                                        $mapped_status = 'RVP Delivered';
                                        $mapped_code = 'RVDV';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'dispatched for rto') {
                                        $mapped_status = 'RVP Out for Delivery';
                                        $mapped_code = 'RVOFD';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'consignee unavailable') {
                                        $mapped_status = 'RVP Pickup Pending';
                                        $mapped_code = 'RVPP';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'pickup scheduled') {
                                        $mapped_status = 'RVP Pickup scheduled';
                                        $mapped_code = 'RVPS';
                                    }


                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'yet to pickup') {
                                        $mapped_status = 'RVP Booked';
                                        $mapped_code = 'RVBK';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'out for pickup') {
                                        $mapped_status = 'RVP Out for pickup';
                                        $mapped_code = 'RVOFP';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'pickup completed') {
                                        $mapped_status = 'RVP Pickup Done';
                                        $mapped_code = 'RVPD';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'call placed to consignee') {
                                        $mapped_status = 'RVP Out for pickup';
                                        $mapped_code = 'RVOFP';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'pickup rescheduled by customer') {
                                        $mapped_status = 'RVP Pickup Pending';
                                        $mapped_code = 'RVPP';
                                    }

                                    if (strtolower(trim($finalResults2['data']['payment_type'])) == 'reverse' && strtolower(trim($val['message'])) == 'agent remark verified') {
                                        $mapped_status = 'RVP Pickup Pending';
                                        $mapped_code = 'RVPP';
                                    }

                                    $orderUpdate = new orderUpdate();
                                    $orderUpdate->createUntouched([
                                        'order_id' => $order->id,
                                        'location' => trim($val['location']),
                                        'last_updated_by' => $order->delivery_partner,
                                        'current_status' => $mapped_status,
                                        'remarks' => $remarks,
                                        'created_at' => trim($val['event_time']),
                                        'updated_at' => trim($val['event_time']),
                                        'actual_updated_time' => \Carbon\Carbon::now()
                                    ]);
                                    $order->updateUntouched([
                                        'last_updated_on' => \Carbon\Carbon::parse(trim($val['event_time']))->toDateString(),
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
                                        'updated_at' => trim($val['event_time']),
                                        'actual_updated_time' => \Carbon\Carbon::now()
                                    ]);

                                    //echo $order->no_of_attempts." | ".$order->updated_at;die("faraz");
                                }
                            }
                        }
                    }

                    //tracking api success code ends here
                } // End of foreach($orders as $order)
            }
        } // End of if(!$orders->isEmpty())
        else {
            echo "no records found. At - " . \Carbon\Carbon::now() . "\r\n";
        } // End of if(!$orders->isEmpty()) ELSE

        //print_r($tmps);

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "$k records processed and $i records synced. This script took $seconds seconds to execute at " . \Carbon\Carbon::now() . "\r\n\r\n";
    }
}
