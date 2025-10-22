<?php

namespace App\Console\Commands;

use App\Drs;
use Carbon\Carbon;
use App\Consignment;
use Illuminate\Console\Command;
use Mail;

class OverallDeliveryPerformance extends Command
{
    protected $signature = 'command:overallDelivery';

    protected $description = 'This command will share report of Overall Delivered';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        ini_set('memory_limit', '-1');
        $today = Carbon::today()->toDateString();
        // $today = '2021-12-01';

        $deliveredNyka = Consignment::where('current_status', 'Delivered')->where('customer_name', 'NYKA')->whereDate('updated_at', $today)->get();
        $undeliveredNyka = Consignment::where('current_status', 'Undelivered')->where('customer_name', 'NYKA')->whereDate('updated_at', $today)->get();

        $deliveredGS = Consignment::where('current_status', 'Delivered')->where('customer_name', 'GRWSLE')->whereDate('updated_at', $today)->get();
        $undeliveredGS = Consignment::where('current_status', 'Undelivered')->where('customer_name', 'GRWSLE')->whereDate('updated_at', $today)->get();

        $deliveredShcs = Consignment::where('current_status', 'Delivered')->where('customer_name', 'SHCS')->whereDate('updated_at', $today)->get();
        $undeliverShcs = Consignment::where('current_status', 'Undelivered')->where('customer_name', 'SHCS')->whereDate('updated_at', $today)->get();

        $deliveredNykaad = Consignment::where('current_status', 'Delivered')->where('customer_name', 'NYKAA-D')->whereDate('updated_at', $today)->get();
        $undeliverNykaad = Consignment::where('current_status', 'Undelivered')->where('customer_name', 'NYKAA-D')->whereDate('updated_at', $today)->get();



        $data["deliveredNyka"] = $deliveredNyka;
        $data["undeliveredNyka"] = $undeliveredNyka;
        $data["totalNyka"] = count($deliveredNyka) + count($undeliveredNyka);
        $totalNyka = count($deliveredNyka) + count($undeliveredNyka);
        $data["dsrNyka"] = count($deliveredNyka) /  $totalNyka * 100;

        $data["deliveredGS"] = $deliveredGS;
        $data["undeliveredGS"] = $undeliveredGS;
        $data["totalGs"] = count($deliveredGS) + count($undeliveredGS);
        $totalGs = count($deliveredGS) + count($undeliveredGS);
        if ($totalGs == '' || $totalGs == '0') {
            $data["dsrGs"] = '0';
        } else {
            $data["dsrGs"] = count($deliveredGS) / $totalGs * 100;
        }

        $data["deliveredShcs"] = $deliveredShcs;
        $data["undeliverShcs"] = $undeliverShcs;
        $data["totalShcs"] = count($deliveredShcs) + count($undeliverShcs);
        $totalShcs = count($deliveredShcs) + count($undeliverShcs);
        $data["dsrShcs"] = count($deliveredShcs) / $totalShcs * 100;

        $data["deliveredNykaad"] = $deliveredNykaad;
        $data["undeliverNykaad"] = $undeliverNykaad;
        $data["totalNykaad"] = count($deliveredNykaad) + count($undeliverNykaad);
        $totalNykaad = count($deliveredNykaad) + count($undeliverNykaad);
        $data["dsrNykaad"] = count($deliveredNykaad) / $totalNykaad * 100;




        $overallDeliveredTotal = count($deliveredNyka) + count($deliveredGS) + count($deliveredShcs) + count($deliveredNykaad);
        $overallUndeliveredTotal = count($undeliveredNyka) + count($undeliveredGS) + count($undeliverShcs) + count($undeliverNykaad);
        $dsrTotal = $overallDeliveredTotal + $overallUndeliveredTotal;
        $overallDsrTotal = $overallDeliveredTotal / $dsrTotal * 100;
        $data["overallDeliveredTotal"] = $overallDeliveredTotal;
        $data["overallUndeliveredTotal"] = $overallUndeliveredTotal;
        $data["dsrTotal"] = $dsrTotal;
        $data["overallDsrTotal"] = $overallDsrTotal;


        $data["email"] = "namit.kumar@asnmcare.com";
        $data["title"] = "Client wise Today's Performance";

        Mail::send('overalldeliveryperformance', $data, function ($message) use ($data) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'vikas.sharma@asnmcare.com', 'rahul.yadav@asnmcare.com', 'kam@asnmcare.com', 'pritam.das@asnmcare.com', 'rohit@asnmcare.com', 'riteshsr@asnmcare.com'])
                ->subject("Overall Today's Performance");
        });

        echo "Mail sent successfully";
    }
}
