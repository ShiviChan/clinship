<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Order;
use App\CodRemittance;
use App\DeliveryPartner;
use App\OrderUpdate;
use App\User;
use App\Warehouse;
use App\StatusMapping;
use Excel;
use Illuminate\Support\Facades\Log;
use Auth;
use DB;
use Illuminate\Support\Facades\Input;
use PhpParser\Node\Expr\FuncCall;

class CodRemittanceController extends Controller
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
        $clients = User::select('id', 'username', 'name')->where('is_aggr', 1)->where('is_active', 1)->where('account','!=','')->where('user_type', 5)->orderBy('name')->get();
        $bank_details = null;

        if (Input::get('order_date')) {
            $order_date = Input::get('order_date');
        } else {
            $order_date = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('delivered_date')) {
            $delivered_date = Input::get('delivered_date');
        } else {
            $delivered_date = \Carbon\Carbon::today()->toDateString();
        }

        $results = Order::where('mapped_status', 'Delivered')->whereNull('cod_remittance_id')->where('payment_mode', 'like', 'COD')->whereDate('created_at', '>=', $order_date)->whereDate('updated_at', '<=', $delivered_date)->orderBy('created_at');

        if ($request->has('customer_name')) {
            $custName = User::findOrFail($request->customer_name);
            $results = $results->where('customer_name', $custName->username)->orderBy('created_at');
            $bank_details = $custName;
        }
        $consignments = $results->paginate(500);
        return view('cod-remit.index', compact('consignments', 'clients', 'bank_details'));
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
        if (isset($request->receipt)) {
            $fileName = time() . '-' . $request->customer_name  . '.' . $request->receipt->extension();
            $request->receipt->move(public_path('uploads'), $fileName);
        } else {
            $fileName = null;
        }

        $data = [
            'user_id' => $request->customer_name,
            'transaction_id' => trim($request->transaction_id),
            'amount' => trim($request->actual_remit),
            'custom_amount' => trim($request->remit_amt),
            'deposit_slip' => $fileName,
            'sys_gen_trans_id' => time() . '-' . $request->customer_name,
            'status' => 0,
            'remittance_created_date' => $request->remit_date
        ];
        $id = CodRemittance::create($data)->id;
        $orders = Order::whereIn('id', $request->doRemit)->get();
        foreach ($orders as $order) {
            $order->updateUntouched([
                'cod_remittance_id' => $id
            ]);
        }
        return redirect('cod-remit');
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

    public function listCodRemit(Request $request)
    {
        $clients = User::select('id', 'username', 'name')->where('is_aggr', 1)->where('is_active', 1)->where('account','!=','')->where('user_type', 5)->orderBy('name')->get();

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

        $results = CodRemittance::whereDate('remittance_created_date', '>=', $date_from)->whereDate('remittance_created_date', '<=', $date_to)->with(['user', 'cod_remittances_orders'])->orderBy('remittance_created_date');

        if ($request->has('customer_name')) {
            $results = $results->where('user_id', $request->customer_name);
        }
        // echo "<pre>";
        // print_r($results->get()->toArray());
        // die;
        $codRemits = $results->paginate(500);
        return view('cod-remit.list', compact('codRemits', 'clients'));
    }

    public function showBankDetails()
    {
        $clients = User::where('is_aggr', 1)->where('is_active', 1)->where('user_type', 5)->where('account','!=','')->orderBy('name')->paginate(10);
        return view('cod-remit.bank', compact('clients'));
    }

    public function editBankDetails($id)
    {
        $bankDetail = User::findOrFail($id);
        return view('cod-remit.editbank', compact('bankDetail'));
    }

    public function updateBankDetails(Request $request, $id)
    {
        $bankDetail = User::findorFail($id);
        $bankDetail->updateUntouched([
            'bank' => trim($request->bank),
            'account' => trim($request->account),
        ]);
        return redirect('show-bank-details');
    }

    public function exportCodRemit($id)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');

        $results = Order::where('cod_remittance_id', $id)->with('cod_remittances');
        return Excel::create('cod_remittance_data', function ($excel) use ($results) {
            $excel->sheet('data', function ($sheet) use ($results) {
                $sheet->prependRow(1, array(
                    'AWB',
                    'Client Name',
                    'COD Amount',
                    'Remitted Amount',
                    'Status',
                    'Order Date',
                    'Delivered Date',
                    'Transaction ID',
                    'Sys Generated Trans ID',
                    'Remitted Date'
                ));
                $results->chunk(50, function ($rows) use ($sheet) {
                    // echo "<pre>";
                    // print_r($rows->toArray());
                    // die;
                    // $temps = $rows->get('id');
                    foreach ($rows as $row) {
                        $sheet->appendRow(array(
                            $row->awb, $row->customer_name, $row->collectable_value, $row->collectable_value, $row->mapped_status, \Carbon\Carbon::parse($row->created_at)->toDateString(), \Carbon\Carbon::parse($row->updated_at)->toDateString(), $row->cod_remittances->transaction_id, $row->cod_remittances->sys_gen_trans_id, \Carbon\Carbon::parse($row->cod_remittances->remittance_created_date)->toDateString()
                        ));
                    } // foreach ($rows as $row) ends here.
                }); // $results->chunk(50, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:AS1', function ($cells) {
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

        })->download('csv');
    }

    public function listPendingCodRemit(Request $request)
    {

        $clients = User::select('id', 'username', 'name')->where('is_aggr', 1)->where('is_active', 1)->where('account','!=','')->where('user_type', 5)->orderBy('name')->get();



        if (Input::get('order_date')) {
            $order_date = Input::get('order_date');
        } else {
            $order_date = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('delivered_date')) {
            $delivered_date = Input::get('delivered_date');
        } else {
            $delivered_date = \Carbon\Carbon::today()->toDateString();
        }



        if (!$request->has('customer_name') || ($request->has('customer_name') && $request->customer_name == 'All') || $request->has('customer_name')) {
            $results = Order::where('mapped_status', 'Delivered')->whereNull('cod_remittance_id')->where('payment_mode', 'like', 'COD')->whereDate('created_at', '>=', $order_date)->whereDate('updated_at', '<=', $delivered_date)->orderBy('created_at');
        }

        if ($request->has('customer_name') && $request->customer_name != 'All') {
            $custName = User::findOrFail($request->customer_name);
            $results = $results->where('customer_name', $custName->username)->orderBy('created_at');
        }
        // print_r($results->get());
        // die;
        $codRemits = $results->paginate(500);
        return view('cod-remit.listPending', compact('codRemits', 'clients'));
    }

    public function exportExcelCodRemitPending(Request $request)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');

        if (Input::get('order_date')) {
            $order_date = Input::get('order_date');
        } else {
            $order_date = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('delivered_date')) {
            $delivered_date = Input::get('delivered_date');
        } else {
            $delivered_date = \Carbon\Carbon::today()->toDateString();
        }
        
        if (!$request->has('customer_name') || ($request->has('customer_name') && $request->customer_name == 'All') || $request->has('customer_name')) {
            $results = Order::where('mapped_status', 'Delivered')->whereNull('cod_remittance_id')->where('payment_mode', 'like', 'COD')->whereDate('created_at', '>=', $order_date)->whereDate('updated_at', '<=', $delivered_date)->orderBy('created_at');
        }

        if ($request->has('customer_name') && $request->customer_name != 'All') {
            $custName = User::findOrFail($request->customer_name);
            $results = $results->where('customer_name', $custName->username)->orderBy('created_at');
        }
        
        return Excel::create('pending_cod_remit_data', function ($excel) use ($results) {
            $excel->sheet('data', function ($sheet) use ($results) {
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Delivery Partner AWB',
                    'Delivery Partner',
                    'Payment Mode',
                    'COD Amount',
                    'Client Name',
                    'Mapped Status',
                    'Destination City',
                    'Order Date',
                    'Delivered Date'
                ));
                $results->chunk(5000, function ($rows) use ($sheet) {
                    
                    foreach ($rows as $row) {
                        $sheet->appendRow(array(
                            $row->awb, $row->delivery_partner_awb, $row->delivery_partner, $row->payment_mode, $row->collectable_value, $row->customer_name,
                            $row->mapped_status, $row->destination_city, \Carbon\Carbon::parse($row->created_at)->toDateString(), \Carbon\Carbon::parse($row->updated_at)->toDateString()
                        ));
                    } // foreach ($rows as $row) ends here.
                }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:J1', function ($cells) {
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
                    'B'     =>  30,
                    'C'     =>  30,
                    'D'     =>  20,
                    'E'     =>  20,
                    'F'     =>  20,
                    'G'     =>  20,
                    'H'     =>  20,
                    'I'     =>  20,
                    'J'     =>  20,
                ));
            }); // $excel->sheet('consignments', function($sheet) use ($results) ends here.
        })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.

    }
}
