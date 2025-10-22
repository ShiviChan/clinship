<?php

namespace App\Console\Commands;

use App\Consignment;
use App\ConsignmentUpdate;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Mail;

class RtoTat extends Command
{

    protected $signature = 'command:rtoTat';

    protected $description = 'Command description';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');

        $rtoItems = array();
        $finalRtoAgg = array();
        $status = array('Process to be RTO', 'RTO Bag Created', 'RTO Bag Transit To HUB', 'RTO Bag Verified At HUB', 'RTO - Received By HUB', 'RTO OFD');
        $created_at = '2022-02-01';
        $consignments =  Consignment::whereIn('current_status', $status)->whereNotIn('customer_name', array('GRWSLE'))->whereDate('created_at', '>=', $created_at)->get();

        foreach ($consignments as $item) {
            $updates = ConsignmentUpdate::where('consignment_id', $item->id)->get();
            foreach ($updates as $update) {
                if ($update->current_status == 'Process to be RTO') {
                    $rtoItems[] = ['awb' => $item->awb, 'current_status' => $item->current_status, 'rto_date' => $update->created_at, 'client_name' => $item->customer_name, 'branch' => $item->branch];
                }
            }
        }
        $today = Carbon::now();
        foreach ($rtoItems as $items) {
            if ($today->diffInHours($items['rto_date'], true) > 48) {
                $finalRtoAgg[] = ['awb' => $items['awb'], 'current_status' => $items['current_status'], 'rto_date' => $items['rto_date'], 'ageing' => $today->diffInDays($items['rto_date'], true), 'client_name' => $items['client_name'], 'branch' => $items['branch']];
            }
        }


        usort($finalRtoAgg, function ($a, $b) {
            return $a['client_name'] <=> $b['client_name'];
        });

        $rtoDatewise = array_count_values(array_column($finalRtoAgg, 'ageing'));

        usort($rtoDatewise, function ($a, $b) {
            return $a['ageing'] <=> $b['ageing'];
        });

        $data["email"] = "ujwall@asnmcare.com";
        $data["title"] = "Rto Alert - Client, Branch, Ageing Report";
        $data["body"] = "Rto Alert";
        $data["finalRtoAgg"] = $finalRtoAgg;
        $data["rtoDatewise"] = $rtoDatewise;

        // print_r($rtoDatewise1);die;

        Mail::send('email_temp_rto', $data, function ($message) use ($data) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'kam@asnmcare.com', 'pritam.das@asnmcare.com', 'riteshsr@asnmcare.com', 'vivek@asnmcare.com', 'vikas.sharma@asnmcare.com', 'devansh@asnmcare.com'])
                ->subject("Rto Alert");
        });

        die('Mail sent successfully');
    }
}
