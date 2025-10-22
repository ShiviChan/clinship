<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Order;
use App\DeliveryPartner;
use App\OrderUpdate;
use App\User;
use App\Warehouse;
use App\StatusMapping;
use App\UserAddress;
use Illuminate\Support\Facades\Input;
use Excel;
use Illuminate\Support\Facades\Log;
use Auth;
use DB;
use Gate;
use Barryvdh\DomPDF\Facade as PDF;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use App\CodRemittance;

class OrderController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }


    /**
     * Get sender address information
     */
    private function getSenderAddressInfo($order)
    {
        // Use user address if available, otherwise use order fields
        if (isset($order->users) && isset($order->users->user_address)) {
            return [
                'address' => trim($order->users->user_address->address ?? ''),
                'city' => trim($order->users->user_address->city ?? ''),
                'state' => trim($order->users->user_address->state ?? ''),
                'pincode' => trim($order->users->user_address->pincode ?? '')
            ];
        }

        return [
            'address' => $order->sender_address ?? '',
            'city' => $order->sender_city ?? '',
            'state' => $order->sender_state ?? '',
            'pincode' => $order->sender_pincode ?? ''
        ];
    }

    /**
     * Get COD remittance information
     */
    private function getCodRemittanceInfo($order)
    {
        if (isset($order->cod_remittances) && $order->cod_remittances && !empty($order->cod_remittances->remittance_created_date)) {
            return [
                'is_remitted' => 'Yes',
                'date' => \Carbon\Carbon::parse($order->cod_remittances->remittance_created_date)->toDateString(),
                'transaction_id' => trim($order->cod_remittances->transaction_id ?? ''),
                'sys_gen_trans_id' => trim($order->cod_remittances->sys_gen_trans_id ?? '')
            ];
        }

        return [
            'is_remitted' => 'No',
            'date' => '',
            'transaction_id' => '',
            'sys_gen_trans_id' => ''
        ];
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $customer_name = $request->input('customer_name') ? implode(',', $request->input('customer_name')) : "";
        $current_status = $request->input('current_status') ? implode(',', $request->input('current_status')) : "";
        $customers = User::select('name', 'username')->where('user_type', '5')->where('is_active', '1')->orderBy('name')->get();
        $del_partners = Order::select('delivery_partner')->distinct()->get();
        $del_partner = $request->input('del_partner') ? implode(',', $request->input('del_partner')) : "";

        if (Input::get('date_from')) {
            $date_from = Input::get('date_from');
        } else {
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('date_to')) {
            $date_to = Input::get('date_to');
        } else {
            $date_to = \Carbon\Carbon::today()->toDateString();
        }
        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();

        //echo ''. $date_from .', '. $date_to;die;

        $results = Order::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to);

        if ($request->has('del_partner'))
            $results = $results->whereIn('delivery_partner', explode(',', $del_partner))->orderBy('created_at', 'desc');

        if ($request->has('customer_name')) {
            if (in_array('1', $request->input('customer_name'))){
                // die("khan");
                $results = $results->where('is_walk_in', 1)->orderBy('created_at', 'desc');
            } else {
                $results = $results->whereIn('customer_name', explode(',', $customer_name))->orderBy('created_at', 'desc');
            }
        }

        if ($request->has('current_status'))
            $results = $results->whereIn('current_status', explode(',', $current_status))->orderBy('created_at', 'desc');

        if ($request->has('isWalkIn'))
            $results = $results->where('is_walk_in', 1)->orderBy('created_at', 'desc');
        // DB::enableQueryLog();
        $consignments = $results->paginate(10);
        // dd(DB::getQueryLog());
        return view('orders.index', compact('consignments', 'customers', 'del_partners'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $customers = User::select('name', 'username')->where('user_type', '5')->where('is_active', '1')->orderBy('name')->get();
        return view('orders.create', compact('customers'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        if (trim($request->awb) == '') {
            if ($request->payment_mode == 'COD') {
                $awb = 'JNGC' . substr(hexdec(uniqid()), 0, 8);
            } else if ($request->payment_mode == 'Reverse') {
                $awb = 'JNGR' . substr(hexdec(uniqid()), 0, 8);
            } else {
                $awb = 'JNGP' . substr(hexdec(uniqid()), 0, 8);
            }
        } else {
            $awb = strtoupper(trim($request->awb));
        }
        $data = [
            "awb" => $awb,
            "order_id" => strtoupper(trim($request->order_id)),
            "customer_name" => trim($request->sender_name),
            "item_description" => trim($request->item_description),
            "sender_name" => ucwords(strtolower(trim($request->sender_name))),
            "sender_address" => ucwords(strtolower(trim($request->sender_address))),
            "sender_city" => ucwords(strtolower(trim($request->sender_city))),
            "sender_pincode" => trim($request->sender_pincode),
            "sender_state" => ucwords(strtolower(trim($request->sender_state))),
            "sender_mobile" => trim($request->sender_mobile),
            "consignee" => ucwords(strtolower(trim($request->consignee))),
            "consignee_address" => ucwords(strtolower(trim($request->consignee_address))),
            "destination_city" => ucwords(strtolower(trim($request->destination_city))),
            "pincode" => trim($request->pincode),
            "state" => ucwords(strtolower(trim($request->state))),
            "mobile" => trim($request->mobile),
            "payment_mode" => $request->payment_mode,
            "collectable_value" => ($request->payment_mode == 'COD') ? trim($request->collectable_value) : '0',
            "is_walk_in" => ($request->sender_type == 'Walk In') ? 1 : 0,
            "price" => trim($request->price),
            "pcs" => trim($request->pcs),
            "weight" => trim($request->weight),
            "length" => trim($request->length),
            "width" => trim($request->width),
            "height" => trim($request->height),
            "current_status" => 'Soft Data Upload',
            "mapped_status" => 'Soft Data Upload',
            "mapped_codes" => 'PENP',
            "last_updated_by" => Auth::user()->username,
            "last_updated_on" => \Carbon\Carbon::now()->toDateString(),
        ];

        Order::create($data);
        $date_from = \Carbon\Carbon::today()->toDateString();
        $date_to = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();
        if ($request->sender_type === 'Walk In')
            return redirect('orders?date_from=' . $date_from . '&date_to=' . $date_to . '&customer_name%5B%5D=1');
        else
            return redirect('orders');
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //\DB::enableQueryLog();
        $consignment = Order::with(
            array(
                'order_updates' => function ($query) {
                    $query->select('order_id', 'current_status', 'created_at', 'location', 'last_updated_by', 'remarks');
                }
            )
        )->with('warehouse')->with(
                array(
                    'users' => function ($query) {
                        $query->select('name', 'username', 'id')->with('user_address');
                    }
                )
            )->where('id', $id)->first();

        //dd(\DB::getQueryLog());

        // echo "<pre>";
        // print_r($consignment->toArray());
        // die;

        return view('orders.show', compact('consignment'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $consignment = Order::findorFail($id);

        //return "done";
        return view('orders.edit', compact('consignment'));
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
        // echo '<pre>';
        // print_r($request->all());
        // die;
        $consignment = Order::findorFail($id);
        $consignment->updateUntouched($request->all());
        return redirect('orders');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $order = Order::findorFail($id);
        $order->order_updates()->forceDelete();
        $order->forceDelete();
        return redirect('orders');
    }

    public function exportExcel(Request $request)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '2G'); // Set reasonable limit instead of unlimited
        $executionStartTime = microtime(true);

        // Add temporary logging
        Log::info('Export Excel started');

        try {
            // Use consistent input handling
            $date_from = $request->input('date_from', \Carbon\Carbon::today()->toDateString());
            $date_to = $request->input('date_to', \Carbon\Carbon::today()->toDateString());

            // Build optimized query with specific column selection and eager loading
            $results = Order::whereDate('created_at', '>=', $date_from)
                ->whereDate('created_at', '<=', $date_to)
                ->with([
                    'warehouse',
                    'users' => function ($query) {
                        $query->with('user_address');
                    },
                    'cod_remittances'
                ])
                ->select([
                    'id', 'awb', 'order_id', 'delivery_partner_awb', 'delivery_partner',
                    'weight', 'length', 'width', 'height', 'payment_mode', 'collectable_value',
                    'price', 'customer_name', 'sender_address', 'sender_city', 'sender_state',
                    'sender_pincode', 'consignee', 'consignee_address', 'destination_city',
                    'state', 'pincode', 'mobile', 'item_description', 'intransit_on', 'pcs', 'current_status',
                    'mapped_status', 'mapped_codes', 'created_at', 'updated_at', 'delivered_on',
                    'remarks', 'rto_initiated', 'first_attempt_date', 'first_attempt_remarks',
                    'second_attempt_date', 'second_attempt_remarks', 'third_attempt_date',
                    'third_attempt_remarks', 'no_of_attempts', 'last_updated_by', 'warehouse_id', 'user_id', 'cod_remittance_id', 'rto_initiated_on'
                ]);

            // Apply filters if present (Laravel 5.4 compatible)
            if ($request->has('del_partner') && !empty($request->input('del_partner'))) {
                $results->whereIn('delivery_partner', explode(',', $request->input('del_partner')));
            }

            if ($request->has('customer_name') && !empty($request->input('customer_name'))) {
                $customerNames = explode(',', $request->input('customer_name'));
                if (in_array('1', $customerNames)) {
                    $results->where('is_walk_in', 1);
                } else {
                    $results->whereIn('customer_name', $customerNames);
                }
            }

            if ($request->has('current_status') && !empty($request->input('current_status'))) {
                $results->whereIn('current_status', explode(',', $request->input('current_status')));
            }

            // Apply ordering and get count
            $results->orderBy('created_at', 'desc');
            $count = $results->count();

            if ($count == 0) {
                Log::info('Export Excel: No records found');
                return response()->json(['message' => 'No records found for export'], 404);
            }

            Log::info('Export Excel: Found ' . $count . ' records, creating Excel file');

        return Excel::create('orders_data', function ($excel) use ($results, $executionStartTime, $request, $count) {
            Log::info('Excel creation started');
            $excel->sheet('data', function ($sheet) use ($results, $request) {
                $sheet->prependRow(
                    1,
                    array(
                        'AWB No',
                        'Order No',
                        'Updated Date & Time',
                        'Delivered On',
                        'Current Status',
                        'Attempt Count',
                        'Is RTO',
                        'Remarks',
                        'Consignee Pincode',
                        'Pickup Date',
                        'RTO Initiated Date',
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
                        'Consignee Address',
                        'Consignee City',
                        'Consignee State',
                        'Consignee Contact',
                        'Item Description',
                        'Quantity',
                        'Soft Data Upload Date',
                        // 'Remit Date',
                        // 'Transaction ID',
                        // 'Sys Generated Trans ID',
                        '1st Attempt Date',
                        '1st Attempt Reason',
                        '2nd Attempt Date',
                        '2nd Attempt Reason',
                        '3rd Attempt Date',
                        '3rd Attempt Reason',
                        'Last Updated By'
                    )
                );
                Log::info('Starting to process data chunks');

                $results->chunk(1000, function ($rows) use ($sheet, $request) {
                    Log::info('Processing chunk with ' . count($rows) . ' rows');

                    foreach ($rows as $row) {
                        try {
                            // Get helper data
                            $senderInfo = $this->getSenderAddressInfo($row);
                            $codInfo = $this->getCodRemittanceInfo($row);

                            // Build row data with proper relationships
                            $rowData = [
                                $row->delivery_partner_awb ?? '',                                        // AWB No
                                $row->order_id ?? '',                                   // Order No
                                $row->updated_at ? $row->updated_at->format('Y-m-d H:i:s') : '', // Updated Date & Time
                                $row->delivered_on ?? '',                               // Delivered On
                                $row->mapped_status ?? '',                             // Current Status
                                $row->no_of_attempts ?? 0,                              // Attempt Count
                                $row->rto_initiated ? 'Yes' : 'No',                     // Is RTO
                                $row->remarks ?? '',                                    // Remarks
                                $row->pincode ?? '',                                    // Consignee Pincode
                                $row->intransit_on ?? '',
                                $row->rto_initiated_on ?? '',                                   // Consignee Pincode
                                $row->delivery_partner ?? '',                           // Delivery Partner
                                $row->weight ?? 0,                                      // Weight(kg)
                                $row->length ?? 0,                                      // Length
                                $row->width ?? 0,                                       // Width
                                $row->height ?? 0,                                      // Height
                                $row->payment_mode ?? '',                               // Payment Mode
                                $row->collectable_value ?? 0,                           // COD Amount
                                $row->price ?? 0,                                       // Declared Value
                                $row->customer_name ?? '',                              // Client Name
                                $row->consignee ?? '',                                  // Consignee Name
                                $row->consignee_address ?? '',                          // Consignee Address
                                $row->destination_city ?? '',                           // Consignee City
                                $row->state ?? '',                                      // Consignee State
                                $row->mobile ?? '',                                     // Consignee Contact
                                $row->item_description ?? '',                           // Item Description
                                $row->pcs ?? 0,                               // Mapped Code
                                $row->created_at ? $row->created_at->format('Y-m-d') : '', // Soft Data Upload Date
                                // $codInfo['date'],                                        // Remit Date
                                // $codInfo['transaction_id'],                              // Transaction ID
                                // $codInfo['sys_gen_trans_id'],                            // Sys Generated Trans ID
                                $row->first_attempt_date ?? '',                         // 1st Attempt Date
                                $row->first_attempt_remarks ?? '',                      // 1st Attempt Reason
                                $row->second_attempt_date ?? '',                        // 2nd Attempt Date
                                $row->second_attempt_remarks ?? '',                     // 2nd Attempt Reason
                                $row->third_attempt_date ?? '',                         // 3rd Attempt Date
                                $row->third_attempt_remarks ?? '',                      // 3rd Attempt Reason
                                $row->last_updated_by ?? ''                             // Last Updated By
                            ];

                            $sheet->appendRow($rowData);

                        } catch (\Exception $rowError) {
                            Log::error('Row processing error: ' . $rowError->getMessage());
                        }
                    }

                    Log::info('Finished processing chunk');
                }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:AO1', function ($cells) {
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

                // Sets all borders
                $sheet->setAllBorders('thin');

                // Set width for multiple cells (updated for current column structure)
                $sheet->setWidth(
                    array(
                        'A' => 20,  // AWB No
                        'B' => 20,  // Order No
                        'C' => 30,  // Remarks
                        'D' => 20,  // Current Status
                        'E' => 15,  // Attempt Count
                        'F' => 20,  // Delivery Partner
                        'G' => 15,  // Weight(kg)
                        'H' => 15,  // Length
                        'I' => 15,  // Width
                        'J' => 15,  // Height
                        'K' => 20,  // Payment Mode
                        'L' => 20,  // COD Amount
                        'M' => 20,  // Declared Value
                        'N' => 25,  // Client Name
                        'O' => 25,  // Consignee Name
                        'P' => 35,  // Consignee Address
                        'Q' => 20,  // Consignee City
                        'R' => 20,  // Consignee State
                        'S' => 15,  // Consignee Pincode
                        'T' => 20,  // Consignee Contact
                        'U' => 30,  // Item Description
                        'V' => 15,  // Quantity
                        'W' => 20,  // Mapped Status
                        'X' => 15,  // Mapped Code
                        'Y' => 20,  // Soft Data Upload Date
                        'Z' => 25,  // Updated Date & Time
                        'AA' => 20, // Delivered On
                        'AB' => 15, // Is RTO
                        'AC' => 20, // Is COD Remitted
                        'AD' => 20, // Remit Date
                        'AE' => 25, // Transaction ID
                        'AF' => 25, // Sys Generated Trans ID
                        'AG' => 20, // 1st Attempt Date
                        'AH' => 30, // 1st Attempt Reason
                        'AI' => 20, // 2nd Attempt Date
                        'AJ' => 30, // 2nd Attempt Reason
                        'AK' => 20, // 3rd Attempt Date
                        'AL' => 30, // 3rd Attempt Reason
                        'AM' => 20, // Last Attempt Date
                        'AN' => 30, // Last Attempt Reason
                        'AO' => 20  // Last Updated By
                    )
                );
            }); // $excel->sheet('consignments', function($sheet) use ($results) ends here.
            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
            //Log::info('Export order script took ' . $seconds . ' secs to execute.');
            $logMsg = $count . ' orders exported. List order export script took ' . $seconds . ' secs to execute.';
            $log = [$logMsg];
            $orderLog = new Logger('Orders');
            $orderLog->pushHandler(new StreamHandler(storage_path('app/logs/list_order_export.log')), Logger::INFO);
            $orderLog->info('Orders Export', $log);
        })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.

        } catch (\Exception $e) {
            Log::error('Export Excel Error: ' . $e->getMessage());
            Log::error('Export Excel Stack Trace: ' . $e->getTraceAsString());
            Log::error('Export Excel File: ' . $e->getFile());
            Log::error('Export Excel Line: ' . $e->getLine());

            $logMsg = 'Export failed: ' . $e->getMessage() . ' | Line: ' . $e->getLine() . ' | File: ' . $e->getFile();
            $log = [$logMsg];
            $orderLog = new Logger('Orders');
            $orderLog->pushHandler(new StreamHandler(storage_path('app/logs/list_order_export.log')), Logger::ERROR);
            $orderLog->error('Orders Export Failed', $log);

            return response()->json([
                'error' => 'Export failed. Please try again.',
                'debug' => $e->getMessage(),
                'line' => $e->getLine(),
                'file' => basename($e->getFile())
            ], 500);
        }
    }

    public function bulkDelete()
    {
        return view('orders.bulkDelete');
    }

    public function doBulkDelete(Request $request)
    {
        //die("faraz");
        $deletedata = preg_split("/\r\n|\n|\r/", trim($request->deletedata));
        foreach ($deletedata as $data) {

            $order = Order::where('awb', $data)->first();

            if ($order) {
                $order->order_updates()->forceDelete();
                $order->forceDelete();
            }
        }
        //die("khan");
        return redirect()->back()->with('success_message', 'All Deleted!!');
    }

    public function listManifest(Request $request)
    {

        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $del_partners = Order::select('delivery_partner')->distinct()->where('current_status', 'Booked')->whereDate('created_at', '>=', $date)->get();
        $warehouses = Warehouse::where('is_active', 1)->get();
        $results = Order::where('current_status', 'Booked')->with('warehouse')->whereDate('created_at', '>=', $date);

        if ($request->has('del_partner'))
            $results = $results->where('delivery_partner', $request->del_partner)->orderBy('updated_at', 'desc');
        if ($request->has('warehouse'))
            $results = $results->where('warehouse_id', $request->warehouse)->orderBy('updated_at', 'desc');

        $consignments = $results->paginate(1000);
        //dd(DB::getQuyteryLog());
        return view('orders.manifest', compact('consignments', 'del_partners', 'warehouses'));
    }

    public function doPrintManifest(Request $request)
    {
        //print_r($request->all());
        // echo $request->action;
        // die;

        if ($request->action === 'Print') {
            //die("faraz");
            if (isset($request->dpAssign)) {
                $orders = Order::whereIn('id', $request->dpAssign)->get();

                foreach ($orders as &$val) {
                    if (strpos($val->delivery_partner, 'Nimbus Post - ') !== false) {
                        $val->delivery_partner = str_replace("Nimbus Post - ", "", $val->delivery_partner);
                    }
                }
                $data['orders'] = $orders;

                $customPaper = array(0, 0, 867.00, 583.80);

                $pdf = PDF::loadView('orders.my-manifest-view', $data)->setPaper($customPaper, 'landscape');

                //$pdf->setOption(['dpi' => 150, 'defaultFont' => 'sans-serif']);

                return $pdf->download('manifest.pdf');
            } else {
                return "no order were selected";
            }
        } else {

            if (isset($request->dpAssign)) {
                $columns = [
                    'awb',
                    'delivery_partner_awb',
                    'delivery_partner',
                    'created_at',
                    // 'payment_mode',
                    // 'price',
                    // 'item_description',
                    // 'weight',
                    // 'destination_city'
                ];

                $data = Order::whereIn('id', $request->dpAssign)->get($columns)->toArray();


                // echo "<pre>";
                // print_r($data);
                // die;

                $i = 1;

                foreach ($data as &$val) {
                    $temp = array('S.No.' => $i);
                    $val = $temp + $val;
                    if (strpos($val['delivery_partner'], 'Nimbus Post - ') !== false) {
                        $val['delivery_partner'] = str_replace("Nimbus Post - ", "", $val['delivery_partner']);
                    }
                    $val['created_at'] = \Carbon\Carbon::parse($val['created_at'])->format('d-m-Y');
                    $i++;
                }

                // echo "<pre>";
                // print_r($data);
                // die;

                return Excel::create('manifest_data', function ($excel) use ($data) {
                    $excel->sheet('data', function ($sheet) use ($data) {
                        //$sheet->fromArray($data);

                        $sheet->fromArray($data, null, 'A2', false, false);

                        $now = \Carbon\Carbon::now()->format('d-m-Y');
                        // Add before first row
                        $sheet->prependRow(
                            1,
                            array(
                                "Jangoes Manifest Generated on: $now"
                            )
                        );
                        $sheet->mergeCells('A1:G1');
                        $sheet->setHeight(1, 50);

                        $sheet->cells('A1:D1', function ($cells) {

                            // manipulate the range of cells

                            // Set font
                            $cells->setFont(
                                array(
                                    'family' => 'Arial',
                                    'size' => '16',
                                    'bold' => true,
                                    'background' => 'blue'
                                )
                            );

                            $cells->setAlignment('center');
                            $cells->setValignment('center');

                            // Set all borders (top, right, bottom, left)
                            $cells->setBorder('solid', 'none', 'none', 'solid');
                        });

                        $sheet->appendRow(
                            2,
                            array(
                                'S.No.',
                                'AWB',
                                'DP AWB',
                                'Courier Name',
                                'Date',
                                //'Payment Mode',
                                // 'Amount',
                                // 'Contents',
                                // 'Weight',
                                // 'Destination City'

                            )
                        );

                        $sheet->cells('A2:E2', function ($cells) {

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
                    });
                })->download('xlsx');
            } else {
                return "no order were selected";
            }
        }
    }

    public function orderStatusUpdate(Request $request)
    {
        if ($request->isMethod('post')) {
            //echo "<pre>";print_r($request->all());die;
            $awbs = array_map("trim", preg_split("/(\r\n|\n|\r)/", $request->awbs));
            $success = $notfounds = $errorMsgs = array();
            foreach ($awbs as $awb) {
                $statuses = [];
                $order = Order::where('awb', $awb)->with([
                    'order_updates' => function ($query) {
                        $query->select('order_id', 'current_status');
                    }
                ])->first();
                if ($order) {
                    foreach ($order->order_updates as $order_update) {
                        $statuses[] = $order_update->current_status;
                    }
                    $statuses = array_unique($statuses);
                    switch ($request->status) {
                        case 'Booked':
                            # code...                            
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => Auth::user()->username,
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'Booked',
                                'remarks' => 'Order booked',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'Booked',
                                'mapped_status' => 'Booked',
                                'mapped_codes' => 'PENP',
                                'remarks' => 'Order booked',
                                'no_of_attempts' => '0',
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';
                            break;
                        case 'Not Picked/Not Handed Over':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => Auth::user()->username,
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'Not Picked/Not Handed Over',
                                'remarks' => 'Not Picked/Not Handed Over',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'Not Picked/Not Handed Over',
                                'mapped_status' => 'Not Picked/Not Handed Over',
                                'mapped_codes' => 'PENP',
                                'remarks' => 'Not Picked/Not Handed Over',
                                'no_of_attempts' => '0',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'In Transit':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => Auth::user()->username,
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'In Transit',
                                'remarks' => 'In Transit',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'In Transit',
                                'mapped_status' => 'In Transit',
                                'mapped_codes' => 'IT',
                                'remarks' => 'In Transit',
                                'no_of_attempts' => '0',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Out For Delivery':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Out For Delivery',
                                'remarks' => 'Out For Delivery',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Out For Delivery',
                                'mapped_status' => 'Out For Delivery',
                                'mapped_codes' => 'OFD',
                                'remarks' => 'Out For Delivery',
                                'no_of_attempts' => '0',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Delivered':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Delivered',
                                'remarks' => 'Delivered',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Delivered',
                                'mapped_status' => 'Delivered',
                                'mapped_codes' => 'DLVD',
                                'remarks' => 'Delivered',
                                'no_of_attempts' => '1',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Undelivered':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Undelivered',
                                'remarks' => 'Undelivered',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Undelivered',
                                'mapped_status' => 'Undelivered',
                                'mapped_codes' => 'NDR',
                                'remarks' => 'Undelivered',
                                'no_of_attempts' => '1',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RTO In Transit':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RTO In Transit',
                                'remarks' => 'RTO In Transit',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RTO In Transit',
                                'mapped_status' => 'RTO In Transit',
                                'mapped_codes' => 'RTI',
                                'remarks' => 'RTO In Transit',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RTO Delivered':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RTO Delivered',
                                'remarks' => 'RTO Delivered',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RTO Delivered',
                                'mapped_status' => 'RTO Delivered',
                                'mapped_codes' => 'RTD',
                                'remarks' => 'RTO Delivered',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Lost':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Lost',
                                'remarks' => 'Lost',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Lost',
                                'mapped_status' => 'Lost',
                                'mapped_codes' => 'LOST',
                                'remarks' => 'Lost',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Damaged':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Damaged',
                                'remarks' => 'Damaged',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Damaged',
                                'mapped_status' => 'Damaged',
                                'mapped_codes' => 'DMGD',
                                'remarks' => 'Damaged',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Unclaimed Goods':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Unclaimed Goods',
                                'remarks' => 'Unclaimed Goods',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Unclaimed Goods',
                                'mapped_status' => 'Unclaimed Goods',
                                'mapped_codes' => 'UNCG',
                                'remarks' => 'Unclaimed Goods',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Pickup Done':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Done',
                                'remarks' => 'RVP Pickup Done',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Done',
                                'mapped_status' => 'RVP Pickup Done',
                                'mapped_codes' => 'RVPD',
                                'remarks' => 'RVP Pickup Done',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Pickup Not Ready':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Not Ready',
                                'remarks' => 'RVP Pickup Not Ready',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Not Ready',
                                'mapped_status' => 'RVP Pickup Not Ready',
                                'mapped_codes' => 'RVPNR',
                                'remarks' => 'RVP Pickup Not Ready',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Pickup Rescheduled by Customer':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Rescheduled by Customer',
                                'remarks' => 'RVP Pickup Rescheduled by Customer',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Rescheduled by Customer',
                                'mapped_status' => 'RVP Pickup Rescheduled by Customer',
                                'mapped_codes' => 'RVPR',
                                'remarks' => 'RVP Pickup Rescheduled by Customer',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Pickup Pending':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Pending',
                                'remarks' => 'RVP Pickup Pending',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Pickup Pending',
                                'mapped_status' => 'RVP Pickup Pending',
                                'mapped_codes' => 'RVPP',
                                'remarks' => 'RVP Pickup Pending',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Cancelled By Customer':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Cancelled By Customer',
                                'remarks' => 'RVP Cancelled By Customer',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Cancelled By Customer',
                                'mapped_status' => 'RVP Cancelled By Customer',
                                'mapped_codes' => 'RVCN',
                                'remarks' => 'RVP Cancelled By Customer',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Delivered':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Delivered',
                                'remarks' => 'RVP Delivered',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Delivered',
                                'mapped_status' => 'RVP Delivered',
                                'mapped_codes' => 'RVDL',
                                'remarks' => 'RVP Delivered',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Non Serviceable':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Non Serviceable',
                                'remarks' => 'RVP Non Serviceable',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Non Serviceable',
                                'mapped_status' => 'RVP Non Serviceable',
                                'mapped_codes' => 'RVNS',
                                'remarks' => 'RVP Non Serviceable',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Reached Maximum Attempt Count':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Reached Maximum Attempt Count',
                                'remarks' => 'RVP Reached Maximum Attempt Count',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Reached Maximum Attempt Count',
                                'mapped_status' => 'RVP Reached Maximum Attempt Count',
                                'mapped_codes' => 'RVMA',
                                'remarks' => 'RVP Reached Maximum Attempt Count',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Not Picked Up':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Not Picked Up',
                                'remarks' => 'RVP Not Picked Up',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Not Picked Up',
                                'mapped_status' => 'RVP Not Picked Up',
                                'mapped_codes' => 'RVPKD',
                                'remarks' => 'RVP Not Picked Up',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'RVP Cancelled':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Cancelled',
                                'remarks' => 'RVP Cancelled',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'RVP Cancelled',
                                'mapped_status' => 'RVP Cancelled',
                                'mapped_codes' => 'RVCN',
                                'remarks' => 'RVP Cancelled',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Customer Not Responding / Not Reachable':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Customer Not Responding / Not Reachable',
                                'remarks' => 'Customer Not Responding / Not Reachable',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Customer Not Responding / Not Reachable',
                                'mapped_status' => 'Customer Not Responding / Not Reachable',
                                'mapped_codes' => 'RVCNR',
                                'remarks' => 'Customer Not Responding / Not Reachable',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        case 'Wrong Number / Switched Off':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Wrong Number / Switched Off',
                                'remarks' => 'Wrong Number / Switched Off',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Wrong Number / Switched Off',
                                'mapped_status' => 'Wrong Number / Switched Off',
                                'mapped_codes' => 'RVWN',
                                'remarks' => 'Wrong Number / Switched Off',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;
                        
                        case 'Pincode Non Serviceable':
                            # code...
                            $orderUpdate = new orderUpdate();
                            $orderUpdate->createUntouched([
                                'order_id' => $order->id,
                                'location' => $order->destination_city,
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Pincode Non Serviceable',
                                'remarks' => 'Pincode Non Serviceable',
                                'created_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'updated_at' => \Carbon\Carbon::parse($request->delivered_date_time)->toDateTimeString(),
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $order->updateUntouched([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => $order->destination_city,
                                'current_status' => 'Pincode Non Serviceable',
                                'mapped_status' => 'Pincode Non Serviceable',
                                'mapped_codes' => 'RVPNS',
                                'remarks' => 'Pincode Non Serviceable',
                                'updated_at' => $request->delivered_date_time,
                                'actual_updated_time' => \Carbon\Carbon::now()
                            ]);
                            $success[$awb] = 'Status updated';

                            break;    
                        default:
                        # code...                            break;
                    }
                } else {
                    $notfounds[$awb] = 'Not Found';
                }
            }
            return view('order-updates.index', compact('success', 'notfounds', 'errorMsgs'));
        }
        return view('order-updates.index');
    }

    public function showOrderHistory($id)
    {
        if (Gate::allows('isMaster')) {
            $consignment = Order::with('order_updates')->findorFail($id);
            return view('orders.showOrderHistory', compact('consignment'));
        }

        if (Gate::denies('isMaster', Auth::user())) {
            return "Sorry, you are not authorized to view this page.";
        }
    }

    public function editOrderHistory($id)
    {
        if (Gate::allows('isMaster', Auth::user())) {
            $consignment = OrderUpdate::with('order')->findorFail($id);
            $statuses = StatusMapping::distinct()->orderBy('our_status')->get(['our_status']);
            //$remarks = StatusMapping::distinct()->orderBy('dp_status')->get(['dp_status']);
            $remarks = DB::select("SELECT DISTINCT dp_status FROM status_mappings WHERE dp_status NOT REGEXP '[0-9]+' order by dp_status");
            return view('orders.editOrderHistory', compact('consignment', 'statuses', 'remarks'));
        }

        if (Gate::denies('isMaster', Auth::user())) {
            return "Sorry, you are not authorized to view this page.";
        }
    }

    public function updateOrderHistory(Request $request, $id)
    {
        //echo "<pre>";print_r($id);die;
        $consignment = OrderUpdate::with('order')->findorFail($id);
        $orderUpdates = OrderUpdate::where('order_id', $consignment->order_id)->latest('id')->first();
        //die($orderUpdates->current_status);
        if ($orderUpdates->id == $id) {
            $mapped_code = StatusMapping::where('our_status', $request->current_status)->first();
            if ($mapped_code) {
                $mapped_code = $mapped_code->our_codes;
            } else {
                $mapped_code = 'OTH';
            }
            $consignment->order->updateUntouched([
                'current_status' => $request->current_status,
                'mapped_status' => $request->current_status,
                'mapped_codes' => $mapped_code,
                'last_updated_by' => $request->last_updated_by,
                'remarks' => $request->remarks,
            ]);
        }
        $consignment->updateUntouched($request->all());
        return redirect('/show-order-history/' . $consignment->order_id)->with('success', 'Record Updated Successfully!!');
    }

    public function createWalkinOrder()
    {
        $customers = User::select('name', 'username')->where('user_type', '5')->where('is_active', '1')->where('is_searchable', '1')->where('is_aggr', '1')->orderBy('name')->get();
        return view('orders.createWalkIn', compact('customers'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function storeWalkinOrder(Request $request)
    {
        if (trim($request->awb) == '') {
            if ($request->payment_mode == 'COD') {
                $awb = 'JNGC' . substr(hexdec(uniqid()), 0, 8);
            } else {
                $awb = 'JNGP' . substr(hexdec(uniqid()), 0, 8);
            }
        } else {
            $awb = strtoupper(trim($request->awb));
        }
        $data = [
            "awb" => $awb,
            "order_id" => strtoupper(trim($request->order_id)),
            "customer_name" => 'Walk-In',
            "item_description" => trim($request->item_description),
            "sender_name" => ucwords(strtolower(trim($request->sender))),
            "sender_address" => ucwords(strtolower(trim($request->sender_address))),
            "sender_city" => ucwords(strtolower(trim($request->sender_city))),
            "sender_pincode" => trim($request->sender_pincode),
            "sender_state" => ucwords(strtolower(trim($request->sender_state))),
            "sender_mobile" => trim($request->sender_mobile),
            "consignee" => ucwords(strtolower(trim($request->consignee))),
            "consignee_address" => ucwords(strtolower(trim($request->consignee_address))),
            "destination_city" => ucwords(strtolower(trim($request->destination_city))),
            "pincode" => trim($request->pincode),
            "state" => ucwords(strtolower(trim($request->state))),
            "mobile" => trim($request->mobile),
            "payment_mode" => $request->payment_mode,
            "collectable_value" => ($request->payment_mode == 'COD') ? trim($request->collectable_value) : '0',
            "price" => trim($request->price),
            "pcs" => trim($request->pcs),
            "weight" => trim($request->weight),
            "length" => trim($request->length),
            "width" => trim($request->width),
            "height" => trim($request->height),
            "current_status" => 'Soft Data Upload',
            "last_updated_by" => Auth::user()->username,
            "last_updated_on" => \Carbon\Carbon::now()->toDateString(),
        ];

        Order::create($data);
        return redirect('orders?customer_name%5B%5D=Walk-In');
    }

    public function doPrintWalkinReceipt(Request $request)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');

        if (isset($request->conId)) {
            $order = Order::findOrFail($request->conId);
            $data['order'] = $order;
            $customPaper = array(0, 0, 867.00, 583.80);
            $pdf = PDF::loadView('orders.walkinOrderReceipt', $data)->setPaper($customPaper, 'landscape');
            //$pdf->setOption(['dpi' => 150, 'defaultFont' => 'sans-serif']);
            return $pdf->download('walkin_order_receipt.pdf');
        } else {
            return "no order were selected";
        }
    }
}
