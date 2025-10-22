<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Order;
use App\DeliveryPartner;
use App\OrderUpdate;
use App\User;
use Illuminate\Support\Facades\Input;
use Excel;
use Illuminate\Support\Facades\Log;
use Auth;

class OrderController extends Controller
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

        $results = Order::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to);

        if ($request->has('del_partner'))
            $results = $results->whereIn('delivery_partner', explode(',', $del_partner))->orderBy('created_at', 'desc');

        if ($request->has('customer_name'))
            $results = $results->whereIn('customer_name', explode(',', $customer_name))->orderBy('created_at', 'desc');

        if ($request->has('current_status'))
            $results = $results->whereIn('current_status', explode(',', $current_status))->orderBy('created_at', 'desc');

        $consignments = $results->paginate(10);
        //dd(DB::getQueryLog());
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

        $data = [
            "awb" => strtoupper(trim($request->awb)),
            "order_id" => strtoupper(trim($request->order_id)),
            "customer_name" => strtoupper(trim($request->customer_name)),
            "item_description" => trim($request->item_description),
            "consignee" => ucwords(strtolower(trim($request->awb))),
            "consignee_address" => ucwords(
                strtolower(trim($request->consignee_address))
            ),
            "destination_city" => ucwords(
                strtolower(trim($request->destination_city))
            ),
            "pincode" => trim($request->pincode),
            "state" => ucwords(
                strtolower(trim($request->state))
            ),
            "mobile" => trim($request->mobile),
            "payment_mode" => $request->payment_mode,
            "collectable_value" => trim($request->collectable_value),
            "price" => trim($request->price),
            "pcs" => trim($request->pcs),
            "weight" => trim($request->weight),
            "length" => trim($request->length),
            "width" => trim($request->width),
            "height" => trim($request->height),
            "current_status" => 'Soft Data Upload',
            "last_updated_by" => Auth::user()->username,
            "last_updated_on" =>
            \Carbon\Carbon::now()->toDateString(),
        ];

        Order::create($data);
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
        //DB::enableQueryLog();
        $consignment = Order::with(array('order_updates' => function ($query) {
            $query->select('order_id', 'current_status', 'created_at', 'location', 'last_updated_by', 'remarks');
        }))->where('id', $id)->first();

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
        //echo "faraz";die;
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');
        $executionStartTime = microtime(true);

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
        // DB::enableQueryLog();
        $results = Order::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<=', $date_to);

        if ($request->has('del_partner'))
            $results = $results->whereIn('delivery_partner', explode(',', $request->input('del_partner')))->orderBy('created_at', 'desc');

        if ($request->has('customer_name'))
            $results = $results->whereIn('customer_name', explode(',', $request->input('customer_name')))->orderBy('created_at', 'desc');

        if ($request->has('current_status'))
            $results = $results->whereIn('current_status', explode(',', $request->input('current_status')))->orderBy('created_at', 'desc');
        //$results->get();
        //dd(DB::getQueryLog());
        return Excel::create('orders_data', function ($excel) use ($results, $executionStartTime, $request) {
            $excel->sheet('consignments', function ($sheet) use ($results, $request) {
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Delivery Partner AWB',
                    'Delivery Partner',
                    'Weight(kg)',
                    'Payment Mode',
                    'COD Amount',
                    'Declared Value',
                    'Client Name',
                    'Consignee Name',
                    'Destination City',
                    'Pincode',
                    'Consignee Contact',
                    'Current Status',
                    'Soft Data Upload Date',
                    'Updated Date & Time',
                    'Updated Date',
                    'Remarks',
                    'Lst Updated By'
                ));
                $results->chunk(5000, function ($rows) use ($sheet, $request) {
                    foreach ($rows as $row) {
                        $sheet->appendRow(array(
                            $row->awb, $row->order_id, $row->delivery_partner_awb, $row->delivery_partner, $row->weight, $row->payment_mode, $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->pincode, $row->mobile, $row->current_status, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->remarks, $row->last_updated_by
                        ));
                    } // foreach ($rows as $row) ends here.
                }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:S1', function ($cells) {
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
            Log::info('Export order script took ' . $seconds . ' secs to execute.');
        })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.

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
}
