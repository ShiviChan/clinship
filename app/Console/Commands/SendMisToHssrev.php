<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Mail;
use Excel;
use Carbon\Carbon;
use App\Order;
use Illuminate\Support\Facades\DB;

class SendMisToHssrev extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:sendMisToHssrev';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send MIS report to client HSS Apparel Reverse through email';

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
            'delivery_partner_awb',
            'price',
            'consignee',
            'consignee_address',
            'destination_city',
            'state',
            'pincode',
            'mobile',
            'item_description',
            'updated_item_description',
            'pcs',
            'current_status',
            'mapped_status',
            'updated_at',
            'created_at',
            'delivered_on',
            'intransit_on',
            'remarks'
        ];


        //DB::enableQueryLog();
        $date = \Carbon\Carbon::now()->subDays(30)->toDateString();

        $results = Order::whereDate('created_at', '>=', $date)->where('customer_name', 'HSSREV')->where('payment_mode', 'Reverse')->get($columns)->toArray();

        Excel::create('MIS-HSSREV', function ($excel) use ($results) {
            $excel->setTitle('MIS-HSSREV');
            $excel->sheet('MIS-HSSREV', function ($sheet) use ($results) {

                foreach ($results as &$val) {
                    $tmp = explode(" ", $val['created_at']);
                    $val['created_at'] = $tmp[0];
                    // $val['updated_date_time'] = $val['updated_at'];
                    $tmp = explode(" ", $val['updated_at']);
                    $val['updated_at'] = $tmp[0];
                    if ($val['mapped_status'] == "Delivered") {
                        $val['delivered_on'] = $val['updated_at'];
                    } else {
                        $val['delivered_on'] = '';
                    }
                    $val['remarks'] = ($val['mapped_status'] == "Booked") ? "Order booked" :  $val['remarks'];
                    //echo $val['created_at'];die;
                }

                $sheet->fromArray($results, null, 'A1', false, false);
                // Add before first row

                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Delivery Partner AWB',
                    'Declared Value',
                    'Consignee Name',
                    'Consignee Address',
                    'Consignee City',
                    'Consignee State',
                    'Consignee Pincode',
                    'Consignee Contact',
                    'Item Description',
                    'Updated Item Description',
                    'Quantity',
                    'Current Status',
                    'Mapped Status',
                    'Soft Data Upload Date',
                    // 'Updated Date & Time',
                    'Updated Date',
                    'Delivered On',
                    'In Transit On',
                    'Remarks'
                ));


                $sheet->cells('A1:U1', function ($cells) {

                    // manipulate the range of cells

                    // Set font
                    $cells->setFont(array(
                        'family'     => 'Calibri',
                        'size'       => '11',
                        'bold'       =>  true,
                        'background' => 'blue'
                    ));

                    // Set all borders (top, right, bottom, left)
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });

                $sheet->setColumnFormat(array(
                    'L' => 'yyyy-mm-dd',
                    'M' => 'yyyy-mm-dd',
                ));
            });
        })->store('xlsx', public_path('storage/mis/HSSREV'));
        // echo "faraz";
        // die();

        $today = \Carbon\Carbon::now()->toDateString();

        $data["email"] = "sales@jangoes.com";
        // $data["email"] = "i.farzkhan@gmail.com";
        $data["title"] = "MIS-Report of $today";
        $data["date"] = "$today";

        $files = [
            public_path('storage/mis/HSSREV/MIS-HSSREV.xlsx'),
        ];

        // echo "<pre>";
        // print_r($files);
        // die;

        Mail::send('email_mis', $data, function ($message) use ($data, $files, $today) {
            $message->to($data["email"])
                ->cc(['i.farazkhan@gmail.com'])
                ->subject("MIS Report Reverse - $today");

            foreach ($files as $file) {
                $message->attach($file);
            }
        });

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "Mail sent successfully. This script took $seconds seconds to execute at " . \Carbon\Carbon::now() . "\r\n\r\n";
    }
}
