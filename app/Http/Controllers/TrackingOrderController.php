<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Order;
use App\OrderUpdate;
use DB;
use Excel;
use Illuminate\Support\Facades\Log;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;

class TrackingOrderController extends Controller
{
    public function order(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if ($request->isMethod('post')) {

            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));
            // print_r($trackingdata); die;
            switch ($request->trackingtype) {
                case '0':
                    $consignments = Order::whereIn('awb', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;
                case '1':
                    $consignments = Order::whereIn('delivery_partner_awb', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;
                case '2':
                    $consignments = Order::whereIn('order_id', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;
                case '3':
                    $consignments = Order::whereIn('mobile', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;
                default:
                    break;
            }
            if (!$consignments->isEmpty()) {

                return view('tracking.order', compact('consignments'));
            } else {
                \Session::flash('error_message', "No Order Found with Search Data : $request->trackingdata");
            }
        }

        return view('tracking.order');
    }

    public function exportExcel(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '1536M');
        $executionStartTime = microtime(true);
        /* 
        $columns = [
            'awb',
            'order_id',
            'delivery_partner_awb',
            'delivery_partner',
            'weight',
            'payment_mode',
            'collectable_value',
            'price',
            'customer_name',
            'consignee',
            'destination_city',
            'pincode',
            'mobile',
            'current_status',
            'mapped_status',
            'mapped_codes',
            'created_at',
            'updated_at',
            'remarks',
            'last_updated_by'
        ]; */

        $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

        switch ($request->trackingtype) {
            case '0':
                # code...
                $results = Order::whereIn('awb', $trackingdata)->orderBy('updated_at', 'desc');
                break;
            case '1':
                # code...
                $results = Order::whereIn('delivery_partner_awb', $trackingdata)->orderBy('updated_at', 'desc');
                break;
            case '2':
                # code...
                $results = Order::whereIn('order_id', $trackingdata)->orderBy('updated_at', 'desc');
                break;
            case '3':
                # code...
                $results = Order::whereIn('mobile', $trackingdata)->orderBy('updated_at', 'desc');
                break;
            default:
                # code...
                break;
        }
        $count = $results->count();
        //$data = $results->get($columns)->toArray();
        //var_dump($data);die;
        return Excel::create('tracking_orders_data', function ($excel) use ($results, $executionStartTime, $request, $count) {
            $excel->sheet('data', function ($sheet) use ($results, $request) {
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Delivery Partner AWB',
                    'Delivery Partner',
                    'Weight(kg)',
                    'Length',
                    'Width',
                    'Height',
                    'Payment Mode',
                    'COD Amount',
                    'Declared Value',
                    'Client Name',
                    'Consignee Name',
                    'Destination City',
                    'Pincode',
                    'Consignee Contact',
                    'Current Status',
                    'Mapped Status',
                    'Mapped Code',
                    'Soft Data Upload Date',
                    'Updated Date & Time',
                    'Updated Date',
                    'Delivered On',
                    'In Transit On',
                    'Remarks',
                    'Is RTO',
                    'RTO Lock Date',
                    '1st Attempt Date',
                    '1st Attempt Reason',
                    '2nd Attempt Date',
                    '2nd Attempt Reason',
                    '3rd Attempt Date',
                    '3rd Attempt Reason',
                    'Last Attempt Date',
                    'Last Attempt Reason',
                    'Attempt Count',
                    'Order to 1st Attempt ( Ageing )',
                    'Order To Last Attempt ( Ageing )',
                    'Inscan to 1st Attempt ( Ageing )',
                    'Inscan To Last Attempt ( Ageing )',
                    'Last Updated By',
                    'Warehouse'
                ));
                $results->chunk(5000, function ($rows) use ($sheet, $request) {
                    // echo "<pre>";
                    // print_r($rows->toArray());
                    // die;
                    foreach ($rows as $row) {
                        $orderDate = \Carbon\Carbon::parse($row->created_at)->toDateString();
                        $orderDate = \Carbon\Carbon::createFromFormat('Y-m-d', $orderDate);
                        if ($row->first_attempt_date == null && $row->mapped_status == 'Delivered') {
                            $lastAttemptDate = \Carbon\Carbon::parse($row->updated_at)->toDateString();
                            $lastAttemptDate = \Carbon\Carbon::createFromFormat('Y-m-d', $lastAttemptDate);
                            $firstAttemptAge = $lastAttemptDate->diffInDays($orderDate);
                        } elseif ($row->first_attempt_date != null) {
                            $lastAttemptDate = \Carbon\Carbon::parse($row->first_attempt_date)->toDateString();
                            $lastAttemptDate = \Carbon\Carbon::createFromFormat('Y-m-d', $lastAttemptDate);
                            $firstAttemptAge = $lastAttemptDate->diffInDays($orderDate);
                        } else {
                            $firstAttemptAge = 'N/A';
                        }

                        if ($row->last_attempt_date != null) {
                            $lastAttemptDate = \Carbon\Carbon::parse($row->last_attempt_date)->toDateString();
                            $lastAttemptDate = \Carbon\Carbon::createFromFormat('Y-m-d', $lastAttemptDate);
                            $lastAttemptAge = $lastAttemptDate->diffInDays($orderDate);
                        }else{
                            $lastAttemptAge = 'N/A';
                        }

                        if ($row->intransit_on != null && $row->first_attempt_date != null) {
                            $inTransitDate = \Carbon\Carbon::parse($row->intransit_on)->toDateString();
                            $inTransitDate = \Carbon\Carbon::createFromFormat('Y-m-d', $inTransitDate);
                            $firstAttemptDate = \Carbon\Carbon::parse($row->first_attempt_date)->toDateString();
                            $firstAttemptDate = \Carbon\Carbon::createFromFormat('Y-m-d', $firstAttemptDate);
                            $inTransitToFirstAttemptAge = $firstAttemptDate->diffInDays($inTransitDate);
                        }else{
                            $inTransitToFirstAttemptAge = 'N/A';
                        }

                        if ($row->intransit_on != null && $row->last_attempt_date != null) {
                            $inTransitDate = \Carbon\Carbon::parse($row->intransit_on)->toDateString();
                            $inTransitDate = \Carbon\Carbon::createFromFormat('Y-m-d', $inTransitDate);
                            $lastAttemptDate = \Carbon\Carbon::parse($row->last_attempt_date)->toDateString();
                            $lastAttemptDate = \Carbon\Carbon::createFromFormat('Y-m-d', $lastAttemptDate);
                            $inTransitToLastAttemptAge = $lastAttemptDate->diffInDays($inTransitDate);
                        }else{
                            $inTransitToLastAttemptAge = 'N/A';
                        }

                        if($row->rto_initiated){
                            $isRto = 'Yes';
                        }else{
                            $isRto = 'No';
                        }

                        if ($row->warehouse == '') {
                            $sheet->appendRow(array(
                                $row->awb, $row->order_id, $row->delivery_partner_awb, $row->delivery_partner, $row->weight,
                                $row->length,
                                $row->width,
                                $row->height, $row->payment_mode, $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->pincode, $row->mobile, $row->current_status,
                                $row->mapped_status,
                                $row->mapped_codes, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->delivered_on, $row->intransit_on, $row->remarks, $isRto, $row->rto_initiated_on, $row->first_attempt_date, $row->first_attempt_remarks, $row->second_attempt_date, $row->second_attempt_remarks, $row->third_attempt_date, $row->third_attempt_remarks, $row->last_attempt_date, $row->last_attempt_remarks, $row->no_of_attempts, $firstAttemptAge, $lastAttemptAge, $inTransitToFirstAttemptAge, $inTransitToLastAttemptAge, $row->last_updated_by, ''
                            ));
                        } else {
                            $sheet->appendRow(array(
                                $row->awb, $row->order_id, $row->delivery_partner_awb, $row->delivery_partner, $row->weight,
                                $row->length,
                                $row->width,
                                $row->height, $row->payment_mode, $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->pincode, $row->mobile, $row->current_status,
                                $row->mapped_status,
                                $row->mapped_codes, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->delivered_on, $row->intransit_on, $row->remarks, $isRto, $row->rto_initiated_on, $row->first_attempt_date, $row->first_attempt_remarks, $row->second_attempt_date, $row->second_attempt_remarks, $row->third_attempt_date, $row->third_attempt_remarks, $row->last_attempt_date, $row->last_attempt_remarks, $row->no_of_attempts, $firstAttemptAge, $lastAttemptAge, $inTransitToFirstAttemptAge, $inTransitToLastAttemptAge, $row->last_updated_by, $row->warehouse->warehouse_name
                            ));
                        }
                    } // foreach ($rows as $row) ends here.
                }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:Y1', function ($cells) {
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

                // Sets all borders
                $sheet->setAllBorders('thin');

                // Set width for multiple cells
                $sheet->setWidth(array(
                    'A'     =>  20,
                    'B'     =>  20,
                    'D'     =>  20,
                    'E'     =>  20,
                    'F'     =>  20,
                    'G'     =>  20,
                    'H'     =>  20,
                    'I'     =>  20,
                    'K'     =>  20,
                    'L'     =>  20,
                    'M'     =>  20,
                    'N'     =>  20,
                    'O'     =>  20,
                    'P'     =>  20,
                    'Q'     =>  20,
                    'R'     =>  20,
                    'S'     =>  20,
                    'T'     =>  20,
                    'U'     =>  50,
                    'W'     =>  28,
                    'X'     =>  20,
                    'Y'     =>  50,
                    'Z'     =>  20,
                    'AA'     =>  20,
                    'AB'     =>  20,
                    'AC'     =>  20,
                    'AD'     =>  40,
                    'AE'     =>  40,
                    'AF'     =>  40,
                    'AG'     =>  70,
                    'AH'     =>  40,
                    'AI'     =>  40,
                ));
            }); // $excel->sheet('consignments', function($sheet) use ($results) ends here.
            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
            //Log::info('Tracking export order script took ' . $seconds . ' secs to execute.');
            $logMsg = $count.' orders exported. Tracking order export script took ' . $seconds . ' secs to execute.';
            $log = [$logMsg];
            $orderLog = new Logger('Tracking');
            $orderLog->pushHandler(new StreamHandler(storage_path('app/logs/tracking_export.log')), Logger::INFO);
            $orderLog->info('Tracking Export', $log);
        })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.
    }
}
