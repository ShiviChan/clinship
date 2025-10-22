<?php

namespace App\Console\Commands;

use Mail;
use Excel;
use ZipArchive;
use Carbon\Carbon;
use App\Consignment;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use File;

class NykaaDailyMisReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:nykaaDailyMisReport';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command sends daily MIS report to Nykaa through email at 9 am';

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
        ini_set('memory_limit', '-1');
        //$executionStartTime = microtime(true);

        $from_date = \Carbon\Carbon::now()->subDays(2)->toDateString();
        $from_datetime =  $from_date . ' 10:00:00';
        $to_date = \Carbon\Carbon::now()->subDays(1)->toDateString();
        $to_datetime =  $to_date . ' 06:00:00';

        $back_date = \Carbon\Carbon::now()->subDays(45)->toDateString();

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
            'rto_date',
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
            'destination_city',
            'pincode',
            'weight',
            'created_at',
            'inscan_date',
            'inscan_by',
            'rto_date',
            'first_attempt_date',
            'updated_at',
            'delivered_date_time'
        )->whereDate('inscan_date', '>=', $back_date)->where('customer_name', 'Nyka');
        $datas = $consignments->get($columns)->toArray();

        $delivered = Consignment::whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'Nyka')->where('current_status', 'Delivered')->get();
        $undelivered = Consignment::whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'Nyka')->where('current_status', 'Undelivered')->get();
        $ofd = Consignment::whereBetween('inscan_date', [$from_datetime, $to_datetime])->where('customer_name', 'Nyka')->where('current_status', 'Out for Delivery')->get();

        $total_count = count($delivered) + count($undelivered) + count($ofd);
        $date  = \Carbon\Carbon::now()->toDateString();
        $fileName = 'MIS-Nykaa-' . $date;
        Excel::create($fileName, function ($excel) use ($datas) {
            $excel->setTitle('MIS-Nykaa');
            $excel->sheet('MIS-Nykaa', function ($sheet) use ($datas) {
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
                    'Destination City',
                    'Pincode',
                    'Weight(kg)',
                    'Data Uploaded Date & Time',
                    'Pickup Date & Time',
                    'Inscan By',
                    'Rto Initiated At',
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
        })->store('xlsx', public_path('storage/misnyka'));

        echo "faraz";
        die();

        $data["email"] = "vishal.shirke@nykaa.com";
        $data["title"] = "MIS-Report of $to_date";
        $data["body"] = "Kindly click on the below link for last 45 days MIS report";
        $data["delivered"] = $delivered;
        $data["undelivered"] = $undelivered;
        $data["ofd"] = $ofd;
        $data["today"] = $to_date;
        $data["total"] =  $total_count;
        $data["sdd"] = $this->get_percentage($total_count, count($delivered)) . '%';
        $files = [
            public_path("storage/misnyka/$fileName.xlsx"),
        ];

        $misFile = "https://hub.asnmcare.com/public/storage/misnyka/$fileName.xlsx";
        $data["mis"] = $misFile;
        Mail::send('dailymisnykaa', $data, function ($message) use ($data, $files) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'vikas.sharma@asnmcare.com', 'aarti.talye@nykaa.com', 'vinesh.gavit@nykaa.com', 'ruksana.sayyed@nykaa.com', 'ashraf.sayyed@nykaa.com', 'sandeep.nirhalee@nykaa.com', 'teja.kamble@nykaa.com', 'uday.Jaiswal@nykaa.com'])
                ->subject("Daily MIS-Report - Asnm Care<>Nykaa");

            // foreach ($files as $file) {
            //     $message->attach($file);
            // }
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
