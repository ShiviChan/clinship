<?php

namespace App\Console\Commands;

use Carbon\Carbon;
use App\Consignment;
use App\Drs;
use Illuminate\Console\Command;
use DB;
use Mail;
use Excel;

class GsSddMis extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:gsSddMis';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command sends branchwise performance reports of Grow Simplee to internal team on every two hours';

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

        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        //$executionStartTime = microtime(true);

        $from_date = \Carbon\Carbon::now()->subDays(1)->toDateString();
        $from_datetime =  $from_date . ' 11:50:00';
        $to_date = \Carbon\Carbon::now()->toDateString();
        $to_datetime =  $to_date . ' 11:50:00';

        echo $from_datetime;
        echo $to_datetime;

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
            'destination_city',
            'pincode',
            'weight',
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
            'otp',
            'remarks',
            'undelivered_reason',
            'no_of_attempts',
            'payment_mode',
            'collectable_value',
            'price',
            'destination_city',
            'pincode',
            'weight',
            'created_at',
            'inscan_date',
            'inscan_by',
            'first_attempt_date',
            'updated_at',
            'delivered_date_time'
        )->whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'GRWSLE');
        $datas = $consignments->get($columns)->toArray();

        $delivered = Consignment::whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'GRWSLE')->where('current_status', 'Delivered')->get();
        $undelivered = Consignment::whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'GRWSLE')->where('current_status', 'Undelivered')->get();
        $ofd = Consignment::whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'GRWSLE')->where('current_status', 'Out for Delivery')->get();

        $total_count = count($datas);

        Excel::create('MIS-Gs', function ($excel) use ($datas) {
            $excel->setTitle('MIS-Gs');
            $excel->sheet('MIS-Gs', function ($sheet) use ($datas) {
                $sheet->prependRow(1, array(
                    'AWB',
                    'Order Id',
                    'Current Status',
                    'OTP',
                    'Remarks',
                    'Undelivered Reason',
                    'No Of Attempts',
                    'Payment Mode',
                    'Cod',
                    'Declared Value',
                    'Destination City',
                    'Pincode',
                    'Weight(kg)',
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

        $data["email"] = "amey@growsimplee.com";
        $data["title"] = "MIS-Report of $to_date";
        $data["body"] = "Kindly find the attachment for MIS report";
        $data["delivered"] = $delivered;
        $data["undelivered"] = $undelivered;
        $data["ofd"] = $ofd;
        $data["today"] = $to_date;
        $data["total"] =  $total_count;
        $data["sdd"] = $this->get_percentage($total_count, count($delivered)) . '%';
        $files = [
            public_path('storage/mis/MIS-Gs.xlsx'),
        ];

        Mail::send('dailymisnykaa', $data, function ($message) use ($data, $files) {
            $message->to($data["email"], $data["email"])
                ->cc(['iqbal@growsimplee.com', 'akshay@growsimplee.com', 'ajay.verma@growsimplee.com', 'abbas.chaudhary@growsimplee.com', 'sanjay@growsimplee.com', 'it@asnmcare.com',  'vikas.sharma@asnmcare.com', 'rahul.yadav@asnmcare.com', 'kam@asnmcare.com', 'pritam.das@asnmcare.com', 'riteshsr@asnmcare.com'])
                ->subject("Daily MIS-Report - Asnm Care<>Grow Simplee");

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
