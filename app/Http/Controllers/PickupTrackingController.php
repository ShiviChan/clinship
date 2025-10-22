<?php

namespace App\Http\Controllers;

use App\User;
use App\PickupOrder;
use App\PickupOrderDetails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use App\Prs;
use Maatwebsite\Excel\Facades\Excel;

class PickupTrackingController extends Controller
{

    public function index(Request $request)
    {

        // return $request->all();
        if ($request->date_from != '') {
            $date_from = $request->date_from;
        } else {
            $date_from = \Carbon\Carbon::now()->toDateString();
        }

        if ($request->date_to != '') {
            $date_to = $request->date_to;
        } else {
            $date_to = \Carbon\Carbon::now()->toDateString();
        }

        $branches = User::where('user_type', 4)->get();
        $customers = User::where('user_type', 5)->get();
        DB::enableQueryLog();
        $results = PickupOrder::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<=', $date_to);

        if ($request->pickuptype == '' || $request->pickuptype == '0') {
            $results = $results->where('pickup_type', 'seller');
        } else if ($request->pickuptype == '1') {
            $results = $results->where('pickup_type', 'customer');
        }
        if ($request->branch != '') {
            $results = $results->whereIn('branch', $request->branch);
        }
        if ($request->current_status != '') {
            $results = $results->whereIn('current_status', $request->current_status);
        }
        if ($request->customer_name != '') {
            $results = $results->whereIn('client_name', $request->customer_name);
        }


        $pickupOrders = $results->paginate(30);
        // dd(DB::getQueryLog());
        return view('pickup-tracking.index', compact('pickupOrders', 'branches', 'customers'));
    }


    public function create()
    {
    }


    public function store(Request $request)
    {
    }


    public function show($id)
    {
        $consignment = PickupOrder::with('PickupOrder_updates')->where('id', $id)->first();
        $orderDetails = PickupOrderDetails::where('pickup_order_id', $id)->get();
        return view('pickup-tracking.show', compact('consignment', 'orderDetails'));
    }


    public function edit($id)
    {
    }


    public function update(Request $request, $id)
    {
    }


    public function destroy($id)
    {
    }
    public function consignment(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if ($request->isMethod('post')) {
            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));
            switch ($request->trackingtype) {
                case '0':
                    # code...
                    $consignments = PickupOrder::whereIn('awb', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;

                default:
                    # code...
                    break;
            }
            if (!$consignments->isEmpty()) {
                return view('pickup-tracking.consignment', compact('consignments'));
            } else {
                \Session::flash('error_message', "No Consignment Found with Search Data : $request->trackingdata");
            }
        }
        return view('pickup-tracking.consignment');
    }

       public function exportPickupExcel(Request $request)
    {

        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');


        $date_from = $request->date_from;
        $date_to = $request->date_to;
        if ($request->pickuptype == '0') {
            //for Seller
            $columns = [
                'awb',
                'order_id',
                'client_name',
                'seller_name',
                'seller_address',
                'seller_contact_number',
                'seller_pincode',
                'branch',
                'current_status',
                'remarks',
                'manifest_count',
                'recieved_count',
                'po_count',
                'pickup_date',
                'prs_code',
                'message_ofp_response',
                'unpickable_reason',
                'check_list',
                'pickup_type',
                'pickup_delivered_date',
                'last_updated_on',
                'created_at',
                'updated_at',


            ];

            if ($request->date_from != '') {
                $date_from = $request->date_from;
            } else {
                $date_from = \Carbon\Carbon::now()->toDateString();
            }

            if ($request->date_to != '') {
                $date_to = $request->date_to;
            } else {
                $date_to = \Carbon\Carbon::now()->toDateString();
            }

            $branches = User::where('user_type', 4)->get();
            $customers = User::where('user_type', 5)->get();
            DB::enableQueryLog();
            $results = PickupOrder::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<=', $date_to);

            if ($request->pickuptype == '0') {
                $results = $results->where('pickup_type', 'seller');
            } else if ($request->pickuptype == '1') {
                $results = $results->where('pickup_type', 'customer');
            }

            if ($request->branch != '') {
                $branchs = explode(",", $request->branch);
                $results = $results->whereIn('branch', $branchs);
            }
            if ($request->current_status != '') {
                $currentStatus = explode(",", $request->current_status);
                $results = $results->whereIn('current_status', $currentStatus);
            }
            if ($request->customer_name != '') {
                $customerName = explode(",", $request->customer_name);
                $results = $results->whereIn('client_name', $customerName);
            }

            $data = $results->get($columns)->toArray();

            foreach ($data as $key => $value) {
                if (strtolower($data[$key]['client_name']) == strtolower('paytm-r')) {
                    $data[$key]['check_list'] = preg_replace('/[^0-9]/', '', $data[$key]['check_list']);;
                }
                $data[$key]['created_at'] = date('d-m-Y h:m:s', strtotime($data[$key]['created_at']));
                $data[$key]['updated_at'] = date('d-m-Y h:m:s', strtotime($data[$key]['updated_at']));
                if ($data[$key]['last_updated_on'] != '') {
                    $data[$key]['last_updated_on'] = date('d-m-Y', strtotime($data[$key]['last_updated_on']));
                }

                if ($data[$key]['pickup_delivered_date'] != '') {
                    $data[$key]['pickup_delivered_date'] = date('d-m-Y', strtotime($data[$key]['pickup_delivered_date']));
                }
                if ($data[$key]['pickup_date'] != '') {
                    $data[$key]['pickup_date'] = date('d-m-Y', strtotime($data[$key]['pickup_date']));
                }
                if ($value['prs_code'] != null || $value['prs_code'] != '') {
                    $prs = Prs::where('prs_code', $value['prs_code'])->first();
                    $data[$key]['Delivery Boy'] = $prs->delivery_boy;
                    $data[$key]['Rider Mobile'] = $prs->mobile;
                } else {
                    $data[$key]['Delivery Boy'] = 'No Delivery Boy';
                    $data[$key]['Rider Mobile'] = '';
                }
            }


            Excel::create('Pickup_data', function ($excel) use ($data) {
                $excel->sheet('data', function ($sheet) use ($data) {
                    //$sheet->fromArray($data);

                    $sheet->fromArray($data, null, 'A1', false, false);
                    // Add before first row

                    $sheet->prependRow(1, array(
                        'Air waybill No',
                        'Order Id',
                        'Customer Name',
                        'Consignee Name',
                        'Consignee Address',
                        'Consignee Contact',
                        'Consignee Pincode',
                        'Branch',
                        'Current Status',
                        'Remarks',
                        'Manifest Mentioned Count',
                        'Recieved Count',
                        'Po Count',
                        'Pickup Date',
                        'Prs Code',
                        'Message Ofp Response',
                        'Unpickable Reason',
                        'Check List',
                        'Pickup Type',
                        'Pickup Delivered Date',
                        'last_updated_on',
                        'Created At',
                        'Updated At',
                        'Delivery Boy',
                        'Rider Mobile'
                    ));


                    $sheet->cells('A1:AH1', function ($cells) {

                        $cells->setFont(array(
                            'family'     => 'Calibri',
                            'size'       => '11',
                            'bold'       =>  true,
                            'background' => 'blue'
                        ));

                        $cells->setBorder('solid', 'none', 'none', 'solid');
                    });
                });
            })->download('xls');
        } else {

            //for Customer
            $columns = [
                'awb',
                'order_id',
                'client_name',
                'seller_name',
                'seller_address',
                'seller_contact_number',
                'seller_pincode',
                'branch',
                'current_status',
                'remarks',
                'pickup_date',
                'prs_code',
                'message_ofp_response',
                'unpickable_reason',
                'check_list',
                'pickup_type',
                'pickup_delivered_date',
                'last_updated_on',
                'created_at',
                'updated_at',


            ];

            if ($request->date_from != '') {
                $date_from = $request->date_from;
            } else {
                $date_from = \Carbon\Carbon::now()->toDateString();
            }

            if ($request->date_to != '') {
                $date_to = $request->date_to;
            } else {
                $date_to = \Carbon\Carbon::now()->toDateString();
            }

            $branches = User::where('user_type', 4)->get();
            $customers = User::where('user_type', 5)->get();
            DB::enableQueryLog();
            $results = PickupOrder::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<=', $date_to);

            if ($request->pickuptype == '0') {
                $results = $results->where('pickup_type', 'seller');
            } else if ($request->pickuptype == '1') {
                $results = $results->where('pickup_type', 'customer');
            }

            if ($request->branch != '') {
                $branchs = explode(",", $request->branch);
                $results = $results->whereIn('branch', $branchs);
            }
            if ($request->current_status != '') {
                $currentStatus = explode(",", $request->current_status);
                $results = $results->whereIn('current_status', $currentStatus);
            }
            if ($request->customer_name != '') {
                $customerName = explode(",", $request->customer_name);
                $results = $results->whereIn('client_name', $customerName);
            }

            $data = $results->get($columns)->toArray();

            foreach ($data as $key => $value) {
                if (strtolower($data[$key]['client_name']) == strtolower('paytm-r')) {
                    $data[$key]['check_list'] = preg_replace('/[^0-9]/', '', $data[$key]['check_list']);;
                }
                $data[$key]['created_at'] = date('d-m-Y h:m:s', strtotime($data[$key]['created_at']));
                $data[$key]['updated_at'] = date('d-m-Y h:m:s', strtotime($data[$key]['updated_at']));
                if ($data[$key]['last_updated_on'] != '') {
                    $data[$key]['last_updated_on'] = date('d-m-Y', strtotime($data[$key]['last_updated_on']));
                }

                if ($data[$key]['pickup_delivered_date'] != '') {
                    $data[$key]['pickup_delivered_date'] = date('d-m-Y', strtotime($data[$key]['pickup_delivered_date']));
                }
                if ($data[$key]['pickup_date'] != '') {
                    $data[$key]['pickup_date'] = date('d-m-Y', strtotime($data[$key]['pickup_date']));
                }
                if ($value['prs_code'] != null || $value['prs_code'] != '') {
                    $prs = Prs::where('prs_code', $value['prs_code'])->first();
                    $data[$key]['Delivery Boy'] = $prs->delivery_boy;
                    $data[$key]['Rider Mobile'] = $prs->mobile;
                } else {
                    $data[$key]['Delivery Boy'] = 'No Delivery Boy';
                    $data[$key]['Rider Mobile'] = '';
                }
            }


            Excel::create('Pickup_data', function ($excel) use ($data) {
                $excel->sheet('data', function ($sheet) use ($data) {
                    //$sheet->fromArray($data);

                    $sheet->fromArray($data, null, 'A1', false, false);
                    // Add before first row

                    $sheet->prependRow(1, array(
                        'Air waybill No',
                        'Order Id',
                        'Customer Name',
                        'Consignee Name',
                        'Consignee Address',
                        'Consignee Contact',
                        'Consignee Pincode',
                        'Branch',
                        'Current Status',
                        'Remarks',
                        'Pickup Date',
                        'Prs Code',
                        'Message Ofp Response',
                        'Unpickable Reason',
                        'Check List',
                        'Pickup Type',
                        'Pickup Delivered Date',
                        'last_updated_on',
                        'Created At',
                        'Updated At',
                        'Delivery Boy',
                        'Rider Mobile'

                    ));


                    $sheet->cells('A1:AH1', function ($cells) {

                        $cells->setFont(array(
                            'family'     => 'Calibri',
                            'size'       => '11',
                            'bold'       =>  true,
                            'background' => 'blue'
                        ));

                        $cells->setBorder('solid', 'none', 'none', 'solid');
                    });
                });
            })->download('xls');
        }
    }

    public function exportExcel(Request $request)
    {

        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');

        $columns = [
            'awb',
            'client_name',
            'seller_name',
            'seller_address',
            'seller_contact_number',
            'seller_pincode',
            'branch',
            'current_status',
            'remarks',
            'pickup_date',
            'prs_code',
            'message_ofp_response',
            'unpickable_reason',
            'check_list',
            'pickup_type',
            'pickup_delivered_date',
            'last_updated_on',
            'created_at',
            'updated_at',
        ];



        DB::enableQueryLog();
        if ($request->isMethod('post')) {

            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

            switch ($request->trackingtype) {
                case '0':
                    # code...
                    $results = PickupOrder::whereIn('awb', $trackingdata)->orderBy('updated_at', 'desc');
                    break;

                default:
                    # code...
                    break;
            }

            $data = $results->get($columns)->toArray();
        }


        foreach ($data as $key => $value) {
            if (strtolower($data[$key]['client_name']) == strtolower('paytm')) {
                $data[$key]['check_list'] = preg_replace('/[^0-9]/', '', $data[$key]['check_list']);;
            }
        }


        Excel::create('Pickup_data', function ($excel) use ($data) {
            $excel->sheet('data', function ($sheet) use ($data) {
                //$sheet->fromArray($data);

                $sheet->fromArray($data, null, 'A1', false, false);
                // Add before first row

                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Customer Name',
                    'Consignee Name',
                    'Consignee Address',
                    'Consignee Contact',
                    'Consignee Pincode',
                    'Branch',
                    'Current Status',
                    'Remarks',
                    'Pickup Date',
                    'Prs Code',
                    'Message Ofp Response',
                    'Unpickable Reason',
                    'Check List',
                    'Pickup Type',
                    'pickup Delivered Date',
                    'Last Updated On',
                    'Created At',
                    'Updated At',

                ));


                $sheet->cells('A1:AH1', function ($cells) {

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
            });
        })->download('xls');
    }
}