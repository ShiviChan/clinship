<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Mail;
use Excel;
use Carbon\Carbon;
use App\Order;
use Illuminate\Support\Facades\DB;

class SendMisToCmpind extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:sendMisToCmpind';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send MIS report to client CAMP INDIA through email';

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
        ini_set('max_execution_time', 6000);
        ini_set('memory_limit', '1536M');
        $executionStartTime = microtime(true);

        $columns = [
            'awb',
            'order_id',
            'created_at',
            'payment_mode',
            'customer_name',
            'consignee',
            'destination_city',
            'mobile',
            'mapped_status',
            'delivered_on',
            'mapped_codes',
            'remarks',
            'updated_at',
        ];


        //DB::enableQueryLog();
        $date = \Carbon\Carbon::now()->subDays(30)->toDateString();

        $results = Order::whereDate('created_at', '>=', $date)->where('customer_name', 'CMPIND')->get($columns)->toArray();

        Excel::create('MIS-CMPIND', function ($excel) use ($results) {
            $excel->setTitle('MIS-CMPIND');
            $excel->sheet('MIS-CMPIND', function ($sheet) use ($results) {

                foreach ($results as &$val) {
                    $tmp = explode(" ", $val['created_at']);
                    $val['created_at'] = $tmp[0];
                    $tmp = explode(" ", $val['updated_at']);
                    $val['updated_at'] = $tmp[0];
                    if ($val['mapped_status'] == "Delivered") {
                        $val['delivered_on'] = $val['updated_at'];
                    } else {
                        $val['delivered_on'] = '';
                    }
                    $val['remarks'] = ($val['mapped_status'] == "Booked") ? "Order booked" : $val['remarks'];
                    //echo $val['created_at'];die;
                }

                $sheet->fromArray($results, null, 'A1', false, false);
                // Add before first row

                $sheet->prependRow(
                    1,
                    array(
                        'Air waybill No',
                        'Order No',
                        'Order Date',
                        'Payment Mode',
                        'Client Name',
                        'Consignee Name',
                        'Destination City',
                        'Consignee Contact',
                        'Current Status',
                        'Delivery Date',
                        'Status Code',
                        'Remarks',
                        'Updated Date',
                    )
                );


                $sheet->cells('A1:M1', function ($cells) {

                    // manipulate the range of cells

                    // Set font
                    $cells->setFont(
                        array(
                            'family' => 'Calibri',
                            'size' => '11',
                            'bold' => true,
                            'background' => 'blue'
                        )
                    );

                    // Set all borders (top, right, bottom, left)
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });

                $sheet->setColumnFormat(
                    array(
                        'L' => 'yyyy-mm-dd',
                        'M' => 'yyyy-mm-dd',
                    )
                );
            });
        })->store('xlsx', public_path('storage/mis/CMPIND'));

        $results = Order::whereDate('created_at', '>=', $date)->where('customer_name', 'BHAANE')->get($columns)->toArray();

        Excel::create('MIS-BHAANE', function ($excel) use ($results) {
            $excel->setTitle('MIS-BHAANE');
            $excel->sheet('MIS-BHAANE', function ($sheet) use ($results) {

                foreach ($results as &$val) {
                    $tmp = explode(" ", $val['created_at']);
                    $val['created_at'] = $tmp[0];
                    $tmp = explode(" ", $val['updated_at']);
                    $val['updated_at'] = $tmp[0];
                    if ($val['mapped_status'] == "Delivered") {
                        $val['delivered_on'] = $val['updated_at'];
                    } else {
                        $val['delivered_on'] = '';
                    }
                    $val['remarks'] = ($val['mapped_status'] == "Booked") ? "Order booked" : $val['remarks'];
                    //echo $val['created_at'];die;
                }

                $sheet->fromArray($results, null, 'A1', false, false);
                // Add before first row

                $sheet->prependRow(
                    1,
                    array(
                        'Air waybill No',
                        'Order No',
                        'Order Date',
                        'Payment Mode',
                        'Client Name',
                        'Consignee Name',
                        'Destination City',
                        'Consignee Contact',
                        'Current Status',
                        'Delivery Date',
                        'Status Code',
                        'Remarks',
                        'Updated Date',
                    )
                );


                $sheet->cells('A1:M1', function ($cells) {

                    // manipulate the range of cells

                    // Set font
                    $cells->setFont(
                        array(
                            'family' => 'Calibri',
                            'size' => '11',
                            'bold' => true,
                            'background' => 'blue'
                        )
                    );

                    // Set all borders (top, right, bottom, left)
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });

                $sheet->setColumnFormat(
                    array(
                        'L' => 'yyyy-mm-dd',
                        'M' => 'yyyy-mm-dd',
                    )
                );
            });
        })->store('xlsx', public_path('storage/mis/BHAANE'));
        // echo "faraz";
        // die();

        $today = \Carbon\Carbon::now()->toDateString();

        //$data["email"] = "jitender.kumar@camp.in";
        $data["title"] = "MIS-Report of $today";
        $data["date"] = "$today";

        $files = [
            public_path('storage/mis/CMPIND/MIS-CMPIND.xlsx'),
            public_path('storage/mis/BHAANE/MIS-BHAANE.xlsx'),
        ];

        // echo "<pre>";
        // print_r($files);
        // die;

        Mail::send('email_mis', $data, function ($message) use ($data, $files, $today) {
            $message->to(['jitender.kumar@camp.in', 'vandana@camp.in'])
                ->cc(['ashok.chahar@camp.in'])
                ->bcc(['sales@jangoes.com'])
                ->subject("MIS Report - $today");

            foreach ($files as $file) {
                $message->attach($file);
            }
        });

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "Mail sent successfully. This script took $seconds seconds to execute at " . \Carbon\Carbon::now() . "\r\n\r\n";
    }
}
