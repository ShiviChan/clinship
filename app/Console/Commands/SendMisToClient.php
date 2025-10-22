<?php

namespace App\Console\Commands;

use Mail;
use Excel;
use Carbon\Carbon;
use App\Consignment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;



class SendMisToClient extends Command
{

    protected $signature = 'command:sendMis';

    protected $description = 'Command will send Mis to client through email';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {

        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        $executionStartTime = microtime(true);

        // $date = '2021-10-11';

        $columns = [
            'awb',
            'order_id',
            'current_status',
            'remarks',
            'undelivered_reason',
            'no_of_attempts',
            'payment_mode',
            'collectable_value',
            'pincode',
            'mobile',
            'weight',
            'created_at',
            'pickup_date',
            'inscan_date',
            'inscan_by',
            'first_attempt_date',
            'updated_at',
            'last_updated_by'
        ];

        $date = \Carbon\Carbon::now()->subDays(90)->toDateString();

        $consignments = Consignment::select(
            'awb',
            'order_id',
            'current_status',
            'remarks',
            'undelivered_reason',
            'no_of_attempts',
            'payment_mode',
            'collectable_value',
            'pincode',
            'mobile',
            'weight',
            'created_at',
            DB::raw('DATE(pickup_date) AS pickup_date'),
            DB::raw('DATE(inscan_date) AS inscan_date'),
            'inscan_by',
            'first_attempt_date',
            'updated_at',
            'last_updated_by'
        )->whereDate('updated_at', '>=', $date)->where('customer_name', 'Nykaa-D');

        $datas = $consignments->get($columns)->toArray();


        foreach ($datas as $key => $question) {
            $createdAt = Carbon::parse($question['created_at']);
            $datas[$key]['created_at'] = $createdAt->format('Y-m-d');
        }

        $todayItems = DB::table('consignments')->whereDate('updated_at', \Carbon\Carbon::now()->toDateString())->where('customer_name', 'Nykaa-D')->get();

        $delivered = "0";
        $undelivered = "0";
        $ofd = "0";
        $rto = "0";

        foreach ($todayItems as $items) {
            if ($items->current_status == 'Delivered') {
                $delivered = $delivered + 1;
            } else if ($items->current_status == 'Undelivered') {
                $undelivered = $undelivered + 1;
            } else if ($items->current_status == 'Out for Delivery') {
                $ofd = $ofd + 1;
            } else if ($items->current_status == 'Process to be rto') {
                $rto = $rto + 1;
            }
        }

        // echo "<pre>";
        // print_r($datas);
        // die;


        Excel::create('MIS-Nykaa-D', function ($excel) use ($datas) {
            $excel->setTitle('MIS-Nykaa-D');
            $excel->sheet('MIS-Nykaa-D', function ($sheet) use ($datas) {
                $sheet->prependRow(1, array(
                    'AWB',
                    'Order Id',
                    'Current Status',
                    'Remarks',
                    'Undelivered Reason',
                    'No Of Attempts',
                    'Payment Mode',
                    'Cod',
                    'Pincode',
                    'Mobile',
                    'Weight',
                    'Soft Data Uploaded Date',
                    'Pickup Date',
                    'Inscan Date',
                    'Inscan By',
                    'First Attempt Date',
                    'Updated Date and Time',
                    'Last Updated By'
                ));

                $sheet->setColumnFormat(array(
                    'B' => '0',
                    'D' => '0.00',
                    'M' => '@',
                    'L' => 'yyyy-mm-dd',
                    'M' => 'yyyy-mm-dd',
                ));

                $sheet->cells('A1:R1', function ($cells) {
                    $cells->setFont(array(
                        'family'     => 'Calibri',
                        'size'       => '11',
                        'bold'       =>  true,
                        'background' => 'blue'
                    ));
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });
                $sheet->fromArray($datas, null, 'A2', false, false);
            });
        })->store('xlsx', public_path('storage/mis'));

        echo "hi";
        die();
        $today = \Carbon\Carbon::now()->toDateString();

        $data["email"] = "nykaadlogistics@nykaa.com";
        $data["title"] = "MIS-Report of $today ";
        $data["body"] = "Kindly find the attachment for last 90 day's MIS";
        $data["delivered"] = $delivered;
        $data["undelivered"] = $undelivered;
        $data["ofd"] = $ofd;
        $data["today"] = $date;
        $data["total"] =  $delivered + $undelivered + $ofd + $rto;
        $data["delivery"] = $this->get_percentage($data["total"], $delivered) . '%';

        $files = [
            public_path('storage/mis/MIS-Nykaa-D.xlsx'),
        ];

        Mail::send('email_nykaa_d_mis', $data, function ($message) use ($data, $files) {
            $message->to($data["email"], $data["email"])
                ->cc(['ujwall@asnmcare.com', 'sushant.kumar@nykaa.com', 'abhijit.ghadge@nykaa.com', 'jaspal.singh@nykaa.com', 'shruti.srivastava@nykaa.com', 'sujata.patil@nykaa.com', 'ruksana.sayyed@nykaa.com', 'devender@nykaa.com', 'shubham.pant@nykaa.com', 'himanshu1@nykaa.com', 'sandeep.kushwaha@nykaa.com', 't.someshwar@nykaa.com', 'rakesh.singhal@nykaa.com'])
                ->subject("MIS-Report Asnm Care<>Nykaa-D");

            foreach ($files as $file) {
                $message->attach($file);
            }
        });

        dd('Mail sent successfully');
    }
    function get_percentage($total, $number)
    {
        if ($total > 0) {
            return round(($number * 100) / $total, 2);
        } else {
            return 0;
        }
    }
}
