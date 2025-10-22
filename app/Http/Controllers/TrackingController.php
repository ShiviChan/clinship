<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Order;
use App\OrderUpdate;
use App\ReverseConsignment;
use App\Drs;
use Auth;
use DB;
use Excel;
use GuzzleHttp\Client;

class TrackingController extends Controller
{


    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        //
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }

    public function consignment(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if ($request->isMethod('post')) {

            //$trackingdata = explode(',', $request->trackingdata); 
            //$trackingdata  = preg_split('/\s*,\s*/', trim($request->trackingdata));
            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

            // print_r($trackingdata); die;
            switch ($request->trackingtype) {
                case '0':
                    $consignments = Consignment::select('id', 'awb', 'created_at', 'customer_name', 'consignee', 'destination_city', 'transport_type', 'branch', 'last_updated_by', 'current_status', 'rto_bag_id', 'updated_at')->whereIn('awb', $trackingdata)->with('rtobags:id,bag_code')->orderBy('updated_at', 'desc')->get();
                    break;
                case '1':
                    $consignments = Consignment::select('id', 'awb', 'created_at', 'customer_name', 'consignee', 'destination_city', 'transport_type', 'branch', 'last_updated_by', 'current_status', 'rto_bag_id', 'updated_at')->whereIn('order_id', $trackingdata)->with('rtobags:id,bag_code')->orderBy('updated_at', 'desc')->get();
                    break;
                case '2':
                    $consignments = Consignment::select('id', 'awb', 'created_at', 'customer_name', 'consignee', 'destination_city', 'transport_type', 'branch', 'last_updated_by', 'current_status', 'rto_bag_id', 'updated_at')->whereIn('mobile', $trackingdata)->with('rtobags:id,bag_code')->orderBy('updated_at', 'desc')->get();
                    break;
                default:
                    break;
            }
            if (!$consignments->isEmpty()) {

                return view('tracking.consignment', compact('consignments'));
            } else {
                \Session::flash('error_message', "No Consignment Found with Search Data : $request->trackingdata");
            }
        }

        return view('tracking.consignment');
    }

    public function order(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if ($request->isMethod('post')) {

            //$trackingdata = explode(',', $request->trackingdata); 
            //$trackingdata  = preg_split('/\s*,\s*/', trim($request->trackingdata));
            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

            // print_r($trackingdata); die;
            switch ($request->trackingtype) {
                case '0':
                    $consignments = Order::whereIn('delivery_partner_awb', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;
                case '1':
                    $consignments = Order::whereIn('order_id', $trackingdata)->orderBy('updated_at', 'desc')->get();
                    break;
                case '2':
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

        return view('tracking.consignment');
    }

    public function exportExcel(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '1536M');
        /*
        print_r($request->all()); die;

        if(Input::get('date_from')){
            $date_from = Input::get('date_from');
        }else{
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        //
        if(Input::get('date_to')){
            $date_to = Input::get('date_to');
        }else{
            $date_to = \Carbon\Carbon::today()->toDateString();
        }
        */

        $columns = [
            'awb',
            'order_id',
            'item_description',
            'weight',
            'pcs',
            'pincode',
            'payment_mode',
            'collectable_value',
            'price',
            DB::raw('"" as shipper_name'),
            'consignee',
            'consignee_address',
            'mobile',
            'branch',
            'destination_city',
            'lwh',
            'transport_type',
            'created_at',
            'current_status',
            'updated_at',
            'last_updated_on',
            'first_attempt_date',
            'remarks',
            'received_by',
            'delivered_date_time',
            'bag_code',
            'no_of_attempts',
            'rto_awb',
            DB::raw('"" as rto_status'),
            'undelivered_reason',
            'packet_updation_location',
            'rto_reason',
            DB::raw('"" as comment'),
            DB::raw('"" as rto_awb_date'),
            'shipment_type',
            'pickup_date',
            'inscan_date',
            'inscan_by',
            'rto_date',
            'pickup_location_name',
            'pickup_location_contact_number',
            'pickup_location_address',
            'pickup_location_pincode',
            'vol_weight',
            'cod_payment_response',
            'bag_verified_date',
            'shipment_received_at_branch_date',
            'drs_id'
        ];


        if ($request->isMethod('post')) {

            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

            switch ($request->trackingtype) {
                case '0':
                    # code...
                    $results = Consignment::whereIn('awb', $trackingdata)->orderBy('updated_at', 'desc');
                    break;
                case '1':
                    # code...
                    $results = Consignment::whereIn('order_id', $trackingdata)->orderBy('updated_at', 'desc');
                    break;
                case '2':
                    # code...
                    $results = Consignment::whereIn('mobile', $trackingdata)->orderBy('updated_at', 'desc');
                    break;
                default:
                    # code...
                    break;
            }

            $data = $results->get($columns)->toArray();
        }
        //var_dump($data);die;
        foreach ($data as &$value) {
            //var_dump($value);die;
            $transId = json_decode(trim($value["cod_payment_response"]), true);
            if ($transId != null) {
                if (array_key_exists("OriginalBankRRN", $transId)) {
                    $value["cod_payment_response"] = $transId["OriginalBankRRN"];
                } elseif (array_key_exists("BankRRN", $transId)) {
                    $value["cod_payment_response"] = $transId["BankRRN"];
                }
            }


            $drs = Drs::where('id', $value['drs_id'])->first();
            if (!empty($drs)) {
                $value["rider_name"] = $drs->delivery_boy;
                $value["rider_mobile"] = $drs->mobile;
                unset($value['drs_id']);
            } else {
                $value["rider_name"] = '';
                $value["rider_mobile"] = '';
            }

            //var_dump($value);die;
            # code...
        }

        //echo "<pre>";print_r($data);die;

        /*
        $results = Consignment::whereDate('updated_at', '>=' ,$date_from)->whereDate('updated_at', '<=' ,$date_to); 
        // no query executed, just give us a builder


        if($request->has('branch'))
             $results = $results->where('branch', $request->input('branch'))->orderBy('updated_at', 'desc');

        if($request->has('customer_name'))
             $results = $results->where('customer_name', $request->input('customer_name'))->orderBy('updated_at', 'desc');

        if($request->has('current_status'))
             $results = $results->where('current_status', $request->input('current_status'))->orderBy('updated_at', 'desc');

        $data = $results->get($columns)->toArray();

*/

        return Excel::create('consignments_data', function ($excel) use ($data) {
            $excel->sheet('data', function ($sheet) use ($data) {
                //$sheet->fromArray($data);

                $sheet->fromArray($data, null, 'A1', false, false);
                // Add before first row

                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Reference No',
                    'Item Description',
                    'Weight(kg)',
                    'Quantity',
                    'Pincode',
                    'Payment Type',
                    'COD Amount',
                    'Declared Value',
                    'Shipper ( Client Name )',
                    'Consignee Name',
                    'Consignee Address',
                    'Consignee Contact',
                    'Branch',
                    'Destination City',
                    'LWH',
                    'Transport Type',
                    'Data Received Date And Time',
                    'Status',
                    'Updated Date & Time',
                    'Updated Date',
                    'First Attempt Date',
                    'Remarks',
                    'Received by',
                    'Delivery Date & Time',
                    'Bag Code',
                    'No Of Attempt',
                    'RTO AWB Number',
                    'RTO Status',
                    'Undelivered Reason',
                    'Packet Updated Location',
                    'RTO Reason',
                    'Comment',
                    'RTO AWB',
                    'Shipment Type',
                    'Pickup Date',
                    'In-Scan HUB Date',
                    'In Scanned By',
                    'Rto Initiated At',
                    'Pickup Location Name',
                    'Pickup Location Contact Number',
                    'Pickup Location Address',
                    'Pickup Location Pincode',
                    'Volumetric Weight',
                    'Transaction ID',
                    'Bag Verified At Branch Date',
                    'Shipment Recieved At Branch Date',
                    'Rider Name',
                    'Rider Mobile',

                ));

                $sheet->cells('A1:AW1', function ($cells) {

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
        })->download('xlsx');
    }



    public function reverse_consignments_export(Request $request)
    {
        /*
        print_r($request->all()); die;

        if(Input::get('date_from')){
            $date_from = Input::get('date_from');
        }else{
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        //
        if(Input::get('date_to')){
            $date_to = Input::get('date_to');
        }else{
            $date_to = \Carbon\Carbon::today()->toDateString();
        }
        */

        $columns = [
            'awb',
            'order_number',
            'item_description',
            'actual_weight',
            'pcs',
            'collectable_value',
            'customer_name',
            'consignee',
            'consignee_address',
            'mobile',
            'branch',
            'data_received_date',
            'current_status',
            'updated_at',
            'remarks',
            'received_by',
            'reverse_bag_code',
            'no_of_attempts',
            'first_attempt_date',
            'pickup_date_time',
        ];


        if ($request->isMethod('post')) {

            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

            switch ($request->trackingtype) {
                case '0':
                    # code...
                    $consignments = ReverseConsignment::whereIn('awb', $trackingdata)->orderBy('updated_at', 'desc');
                    //$merged = $consignments->merge($reverse_consignments); 
                    //$merged = $merged->sortByDesc('updated_at');
                    break;
                case '1':
                    # code...
                    $consignments = ReverseConsignment::whereIn('order_number', $trackingdata)->orderBy('updated_at', 'desc');
                    //$merged = $consignments->merge($reverse_consignments); 
                    //$merged = $merged->sortByDesc('updated_at');
                    break;
                case '2':
                    # code...
                    $results = Consignment::whereIn('mobile', $trackingdata)->where('branch', ucfirst(Auth::user()->branch))->orderBy('updated_at', 'desc');
                    break;
                default:
                    # code...
                    break;
            }

            $data = $consignments->get($columns)->toArray();
        }

        Excel::create('revconsignments_data', function ($excel) use ($data) {
            $excel->sheet('data', function ($sheet) use ($data) {
                //$sheet->fromArray($data);

                $sheet->fromArray($data, null, 'A1', false, false);
                // Add before first row

                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Reference No',
                    'Item Description',
                    'Weight(kg)',
                    'Quantity',
                    'COD Amount',
                    'Shipper ( Client Name )',
                    'Consignee Name',
                    'Consignee Address',
                    'Consignee Contact',
                    'Branch',
                    'Process Date',
                    'Status',
                    'Updated Date',
                    'Remarks',
                    'Received by',
                    'Bag Code',
                    'No Of Attempt',
                    'First Attempt Date',
                    'Pickup Date',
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
