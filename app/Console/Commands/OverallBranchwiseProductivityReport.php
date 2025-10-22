<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\Consignment;
use App\Drs;
use Mail;

class OverallBranchwiseProductivityReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:overallbranchwiseproductivityreport';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command sends branchwise DA performance reports of all 3pl clients to internal team on every two hours';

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

        //DB::enableQueryLog();

        $unique_branches = Consignment::distinct('branch')->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereDate('updated_at', $from_date)->get(['branch']);
        //dd(DB::getQueryLog());

        $total_shipments = 0;
        foreach ($unique_branches as $branch) {
            //DB::enableQueryLog();
            $total_cons = Consignment::where('branch', $branch->branch)->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereDate('updated_at', $from_date)->count();

            $total_drs = Consignment::distinct('drs_id')->where('branch', $branch->branch)->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereDate('updated_at', $from_date)->count();

            $ofds = Consignment::where('branch', $branch->branch)->where('current_status', \Config::get('constants.outScanbranch'))->whereDate('updated_at', $from_date)->count();

            $delivered = Consignment::where('branch', $branch->branch)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereDate('updated_at', $from_date)->count();

            $undelivered = Consignment::where('branch', $branch->branch)->where('current_status', \Config::get('constants.deliveryStatus3'))->whereDate('updated_at', $from_date)->count();
            $branch_details[] = [
                'branch_name' => $branch->branch,
                'total_drs' => $total_drs,
                'total_cons' => $total_cons,
                'total_ofds' => $ofds,
                'total_delivered' => $delivered,
                'total_undelivered' => $undelivered,
                'others' => $total_cons - ($ofds + $delivered + $undelivered),
            ];
        }

        $data["branch_details"] = $branch_details;
        $data["email"] = "i.farazkhan@gmail.com";
        $data["title"] = "Branchwise Performance Report - Internal";

        Mail::send('dailybranchwiseinternal', $data, function ($message) use ($data) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'ujwall@asnmcare.com'])
                ->subject("Nykaa SDD-Report - Internal");
        });

        echo "Mail sent successfully";
    }
}
