<?php

namespace App\Console\Commands\clinship_command;

use Illuminate\Console\Command;
use Mail;
use Excel;
use Carbon\Carbon;
use App\Order;
use Illuminate\Support\Facades\DB;

class SendMisToSavana extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:sendMisToSavana';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send MIS report to client Savana through email thrice daily (6AM, 12PM, 6PM) with data from current time to 45 days back';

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
            'delivery_partner_awb',
            'order_id',
            'created_at',
            'payment_mode',
            'intransit_on',
            'rto_initiated_on',
            'customer_name',
            'consignee',
            'mobile',
            'destination_city',
            'pincode',
            'item_description',
            'weight',
            'price',
            'collectable_value',
            'mapped_status',
            'remarks',
            'updated_at',
            'first_attempt_date',
            'first_attempt_remarks',
            'second_attempt_date',
            'second_attempt_remarks',
            'third_attempt_date',
            'third_attempt_remarks',
            'no_of_attempts',
            'delivered_on',
        ];

        // Determine the data range based on current time
        $now = Carbon::now();
        $currentHour = $now->hour;

        // Always process data from 45 days back to current time
        $startDate = $now->copy()->subDays(45)->startOfDay();
        $endDate = $now->copy();

        // Determine report type based on execution time for naming and scheduling
        if ($currentHour >= 5 && $currentHour < 11) {
            $reportType = 'Morning';
        } elseif ($currentHour >= 11 && $currentHour < 17) {
            $reportType = 'Afternoon';
        } else {
            $reportType = 'Evening';
        }

        $results = Order::whereBetween('created_at', [$startDate, $endDate])
                       ->whereIn('customer_name', ['savana', 'SAVANA'])
                       ->get($columns)
                       ->toArray();

        $fileName = 'MIS-SAVANA-' . $reportType . '-' . $now->format('Y-m-d-H');
        $sheetTitle = 'SAVANA-' . $reportType; // Max 31 chars for Excel

        Excel::create($fileName, function ($excel) use ($results, $fileName, $sheetTitle) {
            $excel->setTitle($sheetTitle);
            $excel->sheet($sheetTitle, function ($sheet) use ($results) {

                foreach ($results as &$val) {
                    // Format dates to show only date part
                    if ($val['created_at']) {
                        $tmp = explode(" ", $val['created_at']);
                        $val['created_at'] = $tmp[0];
                    }
                    if ($val['updated_at']) {
                        $tmp = explode(" ", $val['updated_at']);
                        $val['updated_at'] = $tmp[0];
                    }
                    if ($val['first_attempt_date']) {
                        $tmp = explode(" ", $val['first_attempt_date']);
                        $val['first_attempt_date'] = $tmp[0];
                    }
                    if ($val['second_attempt_date']) {
                        $tmp = explode(" ", $val['second_attempt_date']);
                        $val['second_attempt_date'] = $tmp[0];
                    }
                    if ($val['third_attempt_date']) {
                        $tmp = explode(" ", $val['third_attempt_date']);
                        $val['third_attempt_date'] = $tmp[0];
                    }
                    if ($val['delivered_on']) {
                        $tmp = explode(" ", $val['delivered_on']);
                        $val['delivered_on'] = $tmp[0];
                    }

                    // Encrypt mobile number
                    if ($val['mobile']) {
                        $val['mobile'] = $this->encryptMobile($val['mobile']);
                    }

                    // Set default remarks for booked orders
                    $val['remarks'] = ($val['mapped_status'] == "Booked") ? "Order booked" : $val['remarks'];
                }

                $sheet->fromArray($results, null, 'A1', false, false);

                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Order Date',
                    'Payment Mode',
                    'Pickup Date',
                    'RTO Initiated Date',
                    'Client Name',
                    'Consignee Name',
                    'Consignee Contact (Encrypted)',
                    'Destination City',
                    'Pincode',
                    'Product Name',
                    'Weight(kg)',
                    'Amount',
                    'COD Amount',
                    'Current Status',
                    'Remarks',
                    'Updated Date',
                    'First Attempt Date',
                    'First Attempt Remarks',
                    'Second Attempt Date',
                    'Second Attempt Remarks',
                    'Third Attempt Date',
                    'Third Attempt Remarks',
                    'No of Attempts',
                    'Delivered On',
                ));

                $sheet->cells('A1:X1', function ($cells) {
                    $cells->setFont(array(
                        'family' => 'Calibri',
                        'size' => '11',
                        'bold' => true,
                        'background' => 'blue'
                    ));

                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });

                $sheet->setColumnFormat(array(
                    'C' => 'yyyy-mm-dd',    // Order Date
                    'P' => 'yyyy-mm-dd',    // Updated Date
                    'Q' => 'yyyy-mm-dd',    // First Attempt Date
                    'S' => 'yyyy-mm-dd',    // Second Attempt Date
                    'U' => 'yyyy-mm-dd',    // Third Attempt Date
                    'X' => 'yyyy-mm-dd',    // Delivered On
                ));
            });
        })->store('xlsx', public_path('storage/mis/SAVANA'));

        $today = $now->toDateString();
        $reportTime = $now->format('H:i');

        $data["title"] = "MIS Report - Savana ($reportType) - $today at $reportTime (45 Days Data)";
        $data["date"] = "$today";
        $data["report_type"] = $reportType;
        $data["time_range"] = $startDate->format('Y-m-d H:i:s') . ' to ' . $endDate->format('Y-m-d H:i:s');

        $files = [
            public_path("storage/mis/SAVANA/$fileName.xlsx"),
        ];

        Mail::send('email_mis_savana', $data, function ($message) use ($files, $today, $reportType, $reportTime) {
            $message->to(['lm@urbanic.com','rishi.gaurav@urbanic.com']) // UPDATE WITH ACTUAL SAVANA EMAIL
            // $message->to(['vivek.jadon@asnmcare.com']) // UPDATE WITH ACTUAL SAVANA EMAIL
                ->cc(['jyotsna.saxena@asnmcare.com','it@asnmcare.com','piyush@asnmcare.com','riteshsr@asnmcare.com','ravi.kaul@asnmcare.com','vivek.jadon@asnmcare.com']) // UPDATE WITH YOUR TEAM EMAILS
                // ->bcc(['i.farazkhan@gmail.com'])  // UPDATE WITH ADMIN EMAILS
                ->subject("Savana MIS Report ($reportType) - $today at $reportTime (45 Days Data)");

            foreach ($files as $file) {
                $message->attach($file);
            }
        });

        $executionEndTime = microtime(true);
        $seconds = $executionEndTime - $executionStartTime;

        echo "Savana MIS ($reportType) mail sent successfully with 45 days data. This script took $seconds seconds to execute at " . Carbon::now() . "\r\n\r\n";
    }

    /**
     * Encrypt mobile number for privacy
     *
     * @param string $mobile
     * @return string
     */
    private function encryptMobile($mobile)
    {
        if (empty($mobile) || strlen($mobile) < 3) {
            return $mobile;
        }

        // Show first and last digit, mask 8 digits in between
        $length = strlen($mobile);
        if ($length <= 2) {
            return str_repeat('*', $length);
        }

        $firstDigit = substr($mobile, 0, 1);
        $lastDigit = substr($mobile, -1);
        $masked = $firstDigit . str_repeat('*', 8) . $lastDigit;

        return $masked;
    }
}