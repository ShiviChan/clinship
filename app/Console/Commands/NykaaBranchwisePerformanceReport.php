<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Consignment;
use App\Drs;
use Illuminate\Console\Command;
use DB;
use Mail;

class NykaaBranchwisePerformanceReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:nykaabranchwiseperformancereport';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command sends branchwise performance reports of NYKAA to internal team on every two hours';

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

        $from_date = \Carbon\Carbon::now()->subDays(1)->toDateString();
        $from_datetime =  $from_date . ' 10:00:00';
        $to_date = \Carbon\Carbon::now()->toDateString();
        $to_datetime =  $to_date . ' 07:00:00';
        //die("farazk");
        //DB::enableQueryLog();
        $nddBranch = array('Lucknow');
        $unique_branches = Consignment::distinct('branch')->where('customer_name', 'NYKA')->whereNotIn('branch', $nddBranch)->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['branch']);
        //dd(DB::getQueryLog());
        $total_nykaa_shipments = 0;
        $overall_ofds = $overall_delivered = $overall_undelivered = 0;

        foreach ($unique_branches as $branch) {

            $total_cons = Consignment::where('branch', $branch->branch)->where('customer_name', 'Nyka')->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

            $total_drs = Consignment::distinct('drs_id')->where('branch', $branch->branch)->where('customer_name', 'Nyka')->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['drs_id']);

            $total_nykaa_shipments = $total_nykaa_shipments + $total_cons;
            $total_ofd = $total_delivered = $total_undelivered = 0;
            $rider_details = array();
            foreach ($total_drs as $drs) {

                $rider = DRS::where('id', $drs['drs_id'])->first();
                $rider_name = ucwords(strtolower(trim($rider->delivery_boy)));
                $rider_mobile = trim($rider->mobile);
                $ofds = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.outScanbranch'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $delivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.deliveryStatus1'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $undelivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.deliveryStatus3'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $total_ofd = $total_ofd + $ofds;
                $total_delivered = $total_delivered + $delivered;
                $total_undelivered = $total_undelivered + $undelivered;
                $rider_details[] = [
                    'rider_name' => $rider_name,
                    'rider_mobile' => $rider_mobile,
                    'ofds' => $ofds,
                    'delivered' => $delivered,
                    'undelivered' => $undelivered,
                ];
                $overall_ofds = $overall_ofds + $ofds;
                $overall_delivered = $overall_delivered + $delivered;
                $overall_undelivered = $overall_undelivered + $undelivered;
            } // foreach ($total_drs as $drs) ends

            $branch_details[] = [
                'branch_name' => $branch->branch,
                'total_drs' => count($total_drs),
                'total_cons' => $total_cons,
                'total_ofds' => $total_ofd,
                'total_delivered' => $total_delivered,
                'total_undelivered' => $total_undelivered,
                'rider_details' => $rider_details,
                'others' => $total_cons - ($total_ofd + $total_delivered + $total_undelivered),
            ];
        } // foreach ($unique_branches as $branch) ends

        if (isset($branch_details)) {
            $data["branch_details"] = $branch_details;
        } else {
            $data["branch_details"] = array();
        }
        $data["overall_ofds"] = $overall_ofds;
        $data["overall_delivered"] = $overall_delivered;
        $data["overall_undelivered"] = $overall_undelivered;
        $data["overall_count"] = $total_nykaa_shipments;
        $data["email"] = "namit.kumar@asnmcare.com";
        $data["title"] = "Nykaa SDD-Report - Internal";

        Mail::send('dailysddnykaa', $data, function ($message) use ($data) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'vikas.sharma@asnmcare.com', 'rahul.yadav@asnmcare.com', 'kam@asnmcare.com', 'pritam.das@asnmcare.com', 'riteshsr@asnmcare.com'])
                ->subject("Nykaa SDD-Report - Internal");
        });

        echo "Mail sent successfully";
    }
}
