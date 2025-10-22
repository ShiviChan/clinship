<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Consignment;
use App\Drs;
use Illuminate\Console\Command;
use DB;
use Mail;
use Excel;
use Mockery\Undefined;

class ShcsMis extends Command
{

    protected $signature = 'command:shcsMis';

    protected $description = 'This command will send mis to shopclouse';

    public function __construct()
    {
        parent::__construct();
    }
    public function handle()
    {

        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        //$executionStartTime = microtime(true);

        $date = Carbon::now()->toDateString();

        $columns = [
            'awb',
            'order_id',
            'current_status',
            'remarks',
            'undelivered_reason',
            'no_of_attempts',
            'payment_mode',
            'collectable_value',
            'price',
            'pincode',
            'created_at',
            'inscan_date',
            'inscan_by',
            'first_attempt_date',
            'updated_at',
            'delivered_date_time'
        ];

        $consignments = Consignment::select(
            'awb',
            'order_id',
            'current_status',
            'remarks',
            'undelivered_reason',
            'no_of_attempts',
            'payment_mode',
            'collectable_value',
            'price',
            'pincode',
            'created_at',
            'inscan_date',
            'inscan_by',
            'first_attempt_date',
            'updated_at',
            'delivered_date_time'
        )->whereDate('updated_at', $date)->where('customer_name', 'SHCS');
        $datas = $consignments->get($columns)->toArray();
        $delivered = 0;
        $undelivered = 0;
        $ofd = 0;

        foreach ($datas as $item) {
            if ($item['current_status'] == 'Delivered') {
                $delivered = $delivered + 1;
            } elseif ($item['current_status'] == 'Out for Delivery') {
                $ofd = $ofd + 1;
            } elseif ($item['current_status'] == 'Undelivered') {
                $undelivered =  $undelivered + 1;
            }
        }



        $total_count = $ofd + $delivered + $undelivered;

        Excel::create('MIS-SHCS', function ($excel) use ($datas) {
            $excel->setTitle('MIS-SHCS');
            $excel->sheet('MIS-SHCS', function ($sheet) use ($datas) {
                $sheet->prependRow(1, array(
                    'AWB',
                    'Order Id',
                    'Current Status',
                    'Remarks',
                    'Undelivered Reason',
                    'No Of Attempts',
                    'Payment Mode',
                    'Cod',
                    'Declared Value',
                    'Pincode',
                    'Data Uploaded Date & Time',
                    'Pickup Date & Time',
                    'Inscan By',
                    'First Attempt Date',
                    'Updated Date & Time',
                    'Delivered Date & Time',
                ));

                $sheet->setColumnFormat(array(
                    'B' => '0',
                    'D' => '0.00',
                    'M' => '@',
                    'L' => 'yyyy-mm-dd',
                    'M' => 'yyyy-mm-dd',
                ));

                $sheet->cells('A1:S1', function ($cells) {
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

        $data["email"] = "shalini.Kumari@momoe.in";
        $data["title"] = "MIS-Report of $date";
        $data["body"] = "Kindly find the attachment for MIS report";
        $data["delivered"] = $delivered;
        $data["undelivered"] = $undelivered;
        $data["ofd"] = $ofd;
        $data["today"] = $date;
        $data["total"] =  $total_count;
        $data["sdd"] = $this->get_percentage($total_count, $delivered) . '%';
        $files = [
            public_path('storage/mis/MIS-SHCS.xlsx'),
        ];

        Mail::send('shcs', $data, function ($message) use ($data, $files) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'sunny.dev@momoe.in','kundan.kumar@asnmcare.com','malti.singh@momoe.in', 'gaganK.kalra@momoe.in','vijender.ahluwalia@qxpress.in','vikas.sharma@asnmcare.com', 'vivek@asnmcare.com','prashant.thainua@qxpress.in'])
                ->subject("Daily MIS-Report - Asnm Care<>SHCS");
            foreach ($files as $file) {
                $message->attach($file);
            }
        });

        echo 'Mail sent successfully';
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
