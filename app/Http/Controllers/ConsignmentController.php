<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Customer;
use App\BranchPincode;
use App\User;
use App\Drs;
use Illuminate\Support\Facades\Input;
use DB;
use Auth;
use Excel;
use App\Events\hubEvent;
use redirect;
use Validator;
use GuzzleHttp\Client;
use Illuminate\Support\Facades\Log;


class ConsignmentController extends Controller
{

    /**
     * Create a new controller instance.
     *
     * @return void
     */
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

        if (Auth::user()->username == 'hellomanish') {

            return redirect('awbstatus');
        }

        //echo "<pre>"; print_r($request->input('branch'));die;
        $customer_name = $request->input('customer_name') ? implode(',', $request->input('customer_name')) : "";
        $branch = $request->input('branch') ? implode(',', $request->input('branch')) : "";
        $current_status = $request->input('current_status') ? implode(',', $request->input('current_status')) : "";
        $customers = User::select('name', 'username')->where('user_type', '5')->orderBy('name')->get();
        $branches = User::select('username')->where('user_type', '4')->where('is_searchable', '1')->orderBy('username', 'asc')->get();
        //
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

        if (Input::get('date_type') == null || Input::get('date_type') == 0) {
            $results = Consignment::select('id', 'awb', 'customer_name', 'payment_mode', 'collectable_value', 'pincode', 'current_status', 'last_updated_by', 'branch', 'drs_id', 'no_of_attempts', 'rto_reason', 'is_locked', 'created_at', 'updated_at')->with(array('drs' => function ($query) {
                $query->select('id', 'delivery_boy');
            }))->whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to);
        } else {
            $results = Consignment::select('id', 'awb', 'customer_name', 'payment_mode', 'collectable_value', 'pincode', 'current_status', 'last_updated_by', 'branch', 'drs_id', 'no_of_attempts', 'rto_reason', 'is_locked', 'created_at', 'updated_at')->with(array('drs' => function ($query) {
                $query->select('id', 'delivery_boy');
            }))->whereDate('inscan_date', '>=', $date_from)->whereDate('inscan_date', '<', $date_to);
        }

        if ($request->has('branch'))
            $results = $results->whereIn('branch', explode(',', $branch))->orderBy('updated_at', 'desc');

        if ($request->has('customer_name'))
            $results = $results->whereIn('customer_name', explode(',', $customer_name))->orderBy('updated_at', 'desc');

        if ($request->has('current_status'))
            $results = $results->whereIn('current_status', explode(',', $current_status))->orderBy('updated_at', 'desc');


        /*
			$results = $results->get();
			*/
        //DB::enableQueryLog();
        $consignments = $results->paginate(10);
        //dd(DB::getQueryLog());
        return view('consignments.index', compact('consignments', 'customers', 'branches'));
    }


    public function exportExcel(Request $request)
    {

        // return $request->all();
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

        if ($request->date_type == null || $request->date_type == '0') {
            $results = Consignment::select('awb', 'order_id', 'weight', 'payment_mode', 'collectable_value', 'price', 'customer_name', 'consignee', 'destination_city', 'lwh', 'transport_type', 'pincode', 'mobile', 'branch', 'current_status', 'created_at', 'updated_at', 'updated_at', 'first_attempt_date', 'no_of_attempts', 'remarks', 'undelivered_reason', 'last_updated_by', 'inscan_date', 'inscan_by', 'pickup_location_name', 'pickup_location_contact_number', 'pickup_location_address', 'pickup_location_pincode', 'drs_id', 'drs_code', 'vol_weight', 'cod_payment_response', 'bag_verified_date', 'shipment_received_at_branch_date', 'rto_date', 'shipment_type', 'pickup_date')->whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<=', $date_to)->with('drs');


            if ($request->has('branch'))
                $results = $results->whereIn('branch', explode(',', $request->input('branch')))->orderBy('updated_at', 'desc');

            if ($request->has('customer_name'))
                $results = $results->whereIn('customer_name', explode(',', $request->input('customer_name')))->orderBy('updated_at', 'desc');

            if ($request->has('current_status'))
                $results = $results->whereIn('current_status', explode(',', $request->input('current_status')))->orderBy('updated_at', 'desc');


            //$results->get();
            //dd(DB::getQueryLog());
            return Excel::create('hub_shipments_data', function ($excel) use ($results, $executionStartTime, $request) {
                $excel->sheet('consignments', function ($sheet) use ($results, $request) {
                    if ($request->has('extendedReport')) {
                        $sheet->prependRow(1, array(
                            'Air waybill No',
                            'Reference No',
                            'Weight(kg)',
                            'Payment Mode',
                            'COD Amount',
                            'Declared Value',
                            'Client Name',
                            'Consignee Name',
                            'Destination City',
                            'Pincode',
                            'Consignee Contact',
                            'Branch Name',
                            'Current Status',
                            'Status COA',
                            'Soft Data Upload Date',
                            'Updated Date & Time',
                            'Updated Date',
                            '1st Attempt Date',
                            'No Of Attempt',
                            'Remarks',
                            'Remarks COA',
                            'DRS Code',
                            'Delivery boy',
                            'Undelivered Reason',
                            'Lst Updated By',
                            'Pickup Date',
                            'In Scanned By',
                            'Pickup Location Name',
                            'Pickup Location Contact Number',
                            'Pickup Location Address',
                            'Pickup Location Pincode',
                            'Volumetric Weight(kg)',
                            'Transaction ID',
                            'Bag Verified At Branch Date',
                            'Age (Days)',
                            'Bucket Age (Hr)',
                            'Bucket Age (Days)',
                            'Tat Breached',
                            'Mandate Attempt',
                            'Future Tat',
                            'Remaining hrs to TAT',
                            'Age (Hr)',
                            'Tat',
                            'Shipment Recieved At Branch Date'
                        ));
                    } else {
                        $sheet->prependRow(1, array(
                            'Air waybill No',
                            'Reference No',
                            'Weight(kg)',
                            'Payment Mode',
                            'COD Amount',
                            'Declared Value',
                            'Client Name',
                            'Consignee Name',
                            'Destination City',
                            'LWH',
                            'Transport Type',
                            'Pincode',
                            'Consignee Contact',
                            'Branch Name',
                            'Current Status',
                            'Soft Data Upload Date',
                            'Updated Date & Time',
                            'Updated Date',
                            '1st Attempt Date',
                            'Rto Initiated At',
                            'No Of Attempt',
                            'Remarks',
                            'DRS Code',
                            'Delivery boy',
                            'Rider Mobile',
                            'Undelivered Reason',
                            'Lst Updated By',
                            'Pickup Date',
                            'Inscan Date',
                            'In Scanned By',
                            'Shipment Type',
                            'Pickup Location Name',
                            'Pickup Location Contact Number',
                            'Pickup Location Address',
                            'Pickup Location Pincode',
                            'Volumetric Weight(kg)',
                            'Transaction ID',
                            'Bag Verified At Branch Date',
                            'Shipment Recieved At Branch Date'
                        ));
                    }

                    $results->chunk(5000, function ($rows) use ($sheet, $request) {
                        foreach ($rows as $row) {
                            if ($request->has('extendedReport')) {
                                // Code By Shivam
                                $tat = DB::table('tat')
                                    ->select('tat')
                                    ->where('destination_pin_code', $row->pincode)
                                    ->where('origin', $row->inscan_by)
                                    ->get()
                                    ->toArray();

                                if ($tat != NULL) {
                                    $tat1 = $tat[0]->tat;
                                } else {
                                    $tat1 = 'NA';
                                }

                                if ($row->inscan_date != NULL) {
                                    $bucket2 = \Carbon\Carbon::parse($row->inscan_date);
                                } else {
                                    $bucket2 = 'NA';
                                }


                                // $tat1 = $tat[0]->tat;
                                $varificationtime = \Carbon\Carbon::now();
                                $pickup_date = \Carbon\Carbon::parse($row->inscan_date);
                                $bucket = \Carbon\Carbon::parse($row->updated_at);
                                $age = $pickup_date->diffInHours($varificationtime, false);
                                $bucket_age = $bucket->diffInHours($varificationtime, false);


                                if ($tat1 == 'NA') {
                                    $ss = 'NA';
                                    $ss1 = 'NA';
                                    $future_tat = 'NA';
                                    $remTime = ' ';
                                } elseif ($tat1 <= $age) {
                                    if ($row->no_of_attempts == 0) {
                                        $ss = 'Yes';
                                        $ss1 = ' ';
                                        $future_tat = ' ';
                                        $remTime = ' ';
                                    } else {
                                        $ss = ' ';
                                        $ss1 = ' ';
                                        $future_tat = ' ';
                                        $remTime = ' ';
                                    }
                                } elseif (($tat1 - $age) <= 24 && ($tat1 - $age) >= 0) {
                                    if ($row->no_of_attempts == 0) {
                                        $ss1 = 'Yes';
                                    } else {
                                        $ss1 = 'Attempted';
                                    }
                                    $ss = ' ';
                                    $future_tat = ' ';
                                    $remTime = ($tat1 - $age);
                                } else {
                                    $ss = ' ';
                                    $ss1 = ' ';
                                    if ($bucket2 == 'NA') {
                                        $future_tat = 'NA';
                                    } else {
                                        $future_tat = $bucket2->addhour($tat1);
                                        $future_tat = $future_tat->subDays(1);
                                    }
                                    $remTime = ' ';
                                }
                                // Code End By Shivam 
                            }


                            if ($row->cod_payment_response != null) {
                                $transId = json_decode(trim($row->cod_payment_response), true);
                                if ($transId != null) {
                                    if (array_key_exists("OriginalBankRRN", $transId)) {
                                        $transId = trim($transId["OriginalBankRRN"]);
                                    } else {
                                        $transId = trim($transId["BankRRN"]);
                                    }
                                }
                            } else
                                $transId = '';

                            if (strpos(strtolower(trim($row->remarks)), 'future delivery') !== false) {
                                $row->remarks = 'customer asking for future delivery';
                            }
                            if (isset($row->drs)) {
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Order Cancelled By Client') {
                                    $row->current_status = 'Cancelled';
                                }
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Shipment Lost') {
                                    $row->current_status = 'Lost';
                                }
                                /*if($row->awb == 'PRPLP62167')
                            {

                                echo \Config::get('coa.undelivered.'.strtolower(trim($row->remarks)));die;
                            }*/

                                if ($request->has('extendedReport')) {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->pincode, $row->mobile, $row->branch, $row->current_status, \Config::get('coa.status.' . strtolower(trim($row->current_status))), $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->no_of_attempts, $row->remarks, ($row->current_status == 'Undelivered') ? \Config::get('coa.undelivered.' . strtolower(trim($row->remarks))) : 'NA', $row->drs_code, $row->drs->delivery_boy, $row->undelivered_reason, $row->last_updated_by, $row->inscan_date, $row->inscan_by, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, round($age / 24), $bucket_age, round($bucket_age / 24), $ss, $ss1, $future_tat, $remTime, $age, $tat1, $row->shipment_received_at_branch_date,

                                    ));
                                } else {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->lwh, $row->transport_type, $row->pincode, $row->mobile, $row->branch, $row->current_status, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->rto_date, $row->no_of_attempts, $row->remarks, $row->drs_code, $row->drs->delivery_boy, $row->drs->mobile, $row->undelivered_reason, $row->last_updated_by, $row->pickup_date, $row->inscan_date, $row->inscan_by, $row->shipment_type, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, $row->shipment_received_at_branch_date,

                                    ));
                                }
                            } else {
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Order Cancelled By Client') {
                                    $row->current_status = 'Cancelled';
                                }
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Shipment Lost') {
                                    $row->current_status = 'Lost';
                                }
                                if ($request->has('extendedReport')) {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee,  $row->destination_city, $row->pincode, $row->mobile, $row->branch, $row->current_status, \Config::get('coa.status.' . strtolower(trim($row->current_status))), $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->no_of_attempts, $row->remarks, 'NA', $row->drs_code, 'No Delivery Boy', $row->undelivered_reason, $row->last_updated_by, $row->inscan_date, $row->inscan_by, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, round($age / 24), $bucket_age, round($bucket_age / 24), $ss, $ss1, $future_tat, $remTime, $age, $tat1, $row->shipment_received_at_branch_date,

                                    ));
                                } else {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->lwh, $row->transport_type, $row->pincode, $row->mobile, $row->branch, $row->current_status, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->rto_date, $row->no_of_attempts, $row->remarks, $row->drs_code, 'No Delivery Boy', '', $row->undelivered_reason, $row->last_updated_by, $row->pickup_date, $row->inscan_date, $row->inscan_by, $row->shipment_type, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, $row->shipment_received_at_branch_date,

                                    ));
                                }
                            } // else ends here.
                        } // foreach ($rows as $row) ends here.
                    }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                    // Add before first row
                    $sheet->cells('A1:AU1', function ($cells) {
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
                Log::info('Export consignment script took ' . $seconds . ' secs to execute.');
            })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.

        } else {
            $results = Consignment::select('awb', 'order_id', 'weight', 'payment_mode', 'collectable_value', 'price', 'customer_name', 'consignee', 'destination_city', 'lwh', 'transport_type', 'pincode', 'mobile', 'branch', 'current_status', 'created_at', 'updated_at', 'updated_at', 'first_attempt_date', 'no_of_attempts', 'remarks', 'undelivered_reason', 'last_updated_by', 'inscan_date', 'inscan_by', 'pickup_location_name', 'pickup_location_contact_number', 'pickup_location_address', 'pickup_location_pincode', 'drs_id', 'drs_code', 'vol_weight', 'cod_payment_response', 'bag_verified_date', 'shipment_received_at_branch_date', 'rto_date', 'shipment_type', 'pickup_date')->whereDate('inscan_date', '>=', $date_from)->whereDate('inscan_date', '<=', $date_to)->with('drs');


            if ($request->has('branch'))
                $results = $results->whereIn('branch', explode(',', $request->input('branch')))->orderBy('updated_at', 'desc');

            if ($request->has('customer_name'))
                $results = $results->whereIn('customer_name', explode(',', $request->input('customer_name')))->orderBy('updated_at', 'desc');

            if ($request->has('current_status'))
                $results = $results->whereIn('current_status', explode(',', $request->input('current_status')))->orderBy('updated_at', 'desc');


            //$results->get();
            //dd(DB::getQueryLog());
            return Excel::create('hub_shipments_data', function ($excel) use ($results, $executionStartTime, $request) {
                $excel->sheet('consignments', function ($sheet) use ($results, $request) {
                    if ($request->has('extendedReport')) {
                        $sheet->prependRow(1, array(
                            'Air waybill No',
                            'Reference No',
                            'Weight(kg)',
                            'Payment Mode',
                            'COD Amount',
                            'Declared Value',
                            'Client Name',
                            'Consignee Name',
                            'Destination City',
                            'Pincode',
                            'Consignee Contact',
                            'Branch Name',
                            'Current Status',
                            'Status COA',
                            'Soft Data Upload Date',
                            'Updated Date & Time',
                            'Updated Date',
                            '1st Attempt Date',
                            'No Of Attempt',
                            'Remarks',
                            'Remarks COA',
                            'DRS Code',
                            'Delivery boy',
                            'Undelivered Reason',
                            'Lst Updated By',
                            'Pickup Date',
                            'In Scanned By',
                            'Pickup Location Name',
                            'Pickup Location Contact Number',
                            'Pickup Location Address',
                            'Pickup Location Pincode',
                            'Volumetric Weight(kg)',
                            'Transaction ID',
                            'Bag Verified At Branch Date',
                            'Age (Days)',
                            'Bucket Age (Hr)',
                            'Bucket Age (Days)',
                            'Tat Breached',
                            'Mandate Attempt',
                            'Future Tat',
                            'Remaining hrs to TAT',
                            'Age (Hr)',
                            'Tat',
                            'Shipment Recieved At Branch Date'
                        ));
                    } else {
                        $sheet->prependRow(1, array(
                            'Air waybill No',
                            'Reference No',
                            'Weight(kg)',
                            'Payment Mode',
                            'COD Amount',
                            'Declared Value',
                            'Client Name',
                            'Consignee Name',
                            'Destination City',
                            'LWH',
                            'Transport Type',
                            'Pincode',
                            'Consignee Contact',
                            'Branch Name',
                            'Current Status',
                            'Soft Data Upload Date',
                            'Updated Date & Time',
                            'Updated Date',
                            '1st Attempt Date',
                            'Rto Initiated At',
                            'No Of Attempt',
                            'Remarks',
                            'DRS Code',
                            'Delivery boy',
                            'Rider Mobile',
                            'Undelivered Reason',
                            'Lst Updated By',
                            'Pickup Date',
                            'Inscan Date',
                            'In Scanned By',
                            'Shipment Type',
                            'Pickup Location Name',
                            'Pickup Location Contact Number',
                            'Pickup Location Address',
                            'Pickup Location Pincode',
                            'Volumetric Weight(kg)',
                            'Transaction ID',
                            'Bag Verified At Branch Date',
                            'Shipment Recieved At Branch Date'
                        ));
                    }

                    $results->chunk(5000, function ($rows) use ($sheet, $request) {
                        foreach ($rows as $row) {
                            if ($request->has('extendedReport')) {
                                // Code By Shivam
                                $tat = DB::table('tat')
                                    ->select('tat')
                                    ->where('destination_pin_code', $row->pincode)
                                    ->where('origin', $row->inscan_by)
                                    ->get()
                                    ->toArray();

                                if ($tat != NULL) {
                                    $tat1 = $tat[0]->tat;
                                } else {
                                    $tat1 = 'NA';
                                }

                                if ($row->inscan_date != NULL) {
                                    $bucket2 = \Carbon\Carbon::parse($row->inscan_date);
                                } else {
                                    $bucket2 = 'NA';
                                }


                                // $tat1 = $tat[0]->tat;
                                $varificationtime = \Carbon\Carbon::now();
                                $pickup_date = \Carbon\Carbon::parse($row->inscan_date);
                                $bucket = \Carbon\Carbon::parse($row->updated_at);
                                $age = $pickup_date->diffInHours($varificationtime, false);
                                $bucket_age = $bucket->diffInHours($varificationtime, false);


                                if ($tat1 == 'NA') {
                                    $ss = 'NA';
                                    $ss1 = 'NA';
                                    $future_tat = 'NA';
                                    $remTime = ' ';
                                } elseif ($tat1 <= $age) {
                                    if ($row->no_of_attempts == 0) {
                                        $ss = 'Yes';
                                        $ss1 = ' ';
                                        $future_tat = ' ';
                                        $remTime = ' ';
                                    } else {
                                        $ss = ' ';
                                        $ss1 = ' ';
                                        $future_tat = ' ';
                                        $remTime = ' ';
                                    }
                                } elseif (($tat1 - $age) <= 24 && ($tat1 - $age) >= 0) {
                                    if ($row->no_of_attempts == 0) {
                                        $ss1 = 'Yes';
                                    } else {
                                        $ss1 = 'Attempted';
                                    }
                                    $ss = ' ';
                                    $future_tat = ' ';
                                    $remTime = ($tat1 - $age);
                                } else {
                                    $ss = ' ';
                                    $ss1 = ' ';
                                    if ($bucket2 == 'NA') {
                                        $future_tat = 'NA';
                                    } else {
                                        $future_tat = $bucket2->addhour($tat1);
                                        $future_tat = $future_tat->subDays(1);
                                    }
                                    $remTime = ' ';
                                }
                                // Code End By Shivam 
                            }


                            if ($row->cod_payment_response != null) {
                                $transId = json_decode(trim($row->cod_payment_response), true);
                                if ($transId != null) {
                                    if (array_key_exists("OriginalBankRRN", $transId)) {
                                        $transId = trim($transId["OriginalBankRRN"]);
                                    } else {
                                        $transId = trim($transId["BankRRN"]);
                                    }
                                }
                            } else
                                $transId = '';

                            if (strpos(strtolower(trim($row->remarks)), 'future delivery') !== false) {
                                $row->remarks = 'customer asking for future delivery';
                            }
                            if (isset($row->drs)) {
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Order Cancelled By Client') {
                                    $row->current_status = 'Cancelled';
                                }
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Shipment Lost') {
                                    $row->current_status = 'Lost';
                                }
                                /*if($row->awb == 'PRPLP62167')
                            {

                                echo \Config::get('coa.undelivered.'.strtolower(trim($row->remarks)));die;
                            }*/

                                if ($request->has('extendedReport')) {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->pincode, $row->mobile, $row->branch, $row->current_status, \Config::get('coa.status.' . strtolower(trim($row->current_status))), $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->no_of_attempts, $row->remarks, ($row->current_status == 'Undelivered') ? \Config::get('coa.undelivered.' . strtolower(trim($row->remarks))) : 'NA', $row->drs_code, $row->drs->delivery_boy, $row->undelivered_reason, $row->last_updated_by, $row->inscan_date, $row->inscan_by, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, round($age / 24), $bucket_age, round($bucket_age / 24), $ss, $ss1, $future_tat, $remTime, $age, $tat1, $row->shipment_received_at_branch_date,

                                    ));
                                } else {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->lwh, $row->transport_type, $row->pincode, $row->mobile, $row->branch, $row->current_status, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->rto_date, $row->no_of_attempts, $row->remarks, $row->drs_code, $row->drs->delivery_boy, $row->drs->mobile, $row->undelivered_reason, $row->last_updated_by, $row->pickup_date, $row->inscan_date, $row->inscan_by, $row->shipment_type, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, $row->shipment_received_at_branch_date,

                                    ));
                                }
                            } else {
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Order Cancelled By Client') {
                                    $row->current_status = 'Cancelled';
                                }
                                if (trim($row->current_status) == \Config::get('constants.deliveryStatus3') && trim($row->remarks) == 'Shipment Lost') {
                                    $row->current_status = 'Lost';
                                }
                                if ($request->has('extendedReport')) {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee,  $row->destination_city, $row->pincode, $row->mobile, $row->branch, $row->current_status, \Config::get('coa.status.' . strtolower(trim($row->current_status))), $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->no_of_attempts, $row->remarks, 'NA', $row->drs_code, 'No Delivery Boy', $row->undelivered_reason, $row->last_updated_by, $row->inscan_date, $row->inscan_by, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, round($age / 24), $bucket_age, round($bucket_age / 24), $ss, $ss1, $future_tat, $remTime, $age, $tat1, $row->shipment_received_at_branch_date,

                                    ));
                                } else {
                                    $sheet->appendRow(array(
                                        $row->awb, $row->order_id, $row->weight, $row->payment_mode,
                                        $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->lwh, $row->transport_type, $row->pincode, $row->mobile, $row->branch, $row->current_status, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->first_attempt_date, $row->rto_date, $row->no_of_attempts, $row->remarks, $row->drs_code, 'No Delivery Boy', '', $row->undelivered_reason, $row->last_updated_by, $row->pickup_date, $row->inscan_date, $row->inscan_by, $row->shipment_type, $row->pickup_location_name, $row->pickup_location_contact_number, $row->pickup_location_address, $row->pickup_location_pincode, $row->vol_weight, $transId, $row->bag_verified_date, $row->shipment_received_at_branch_date,

                                    ));
                                }
                            } // else ends here.
                        } // foreach ($rows as $row) ends here.
                    }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                    // Add before first row
                    $sheet->cells('A1:AU1', function ($cells) {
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
                Log::info('Export consignment script took ' . $seconds . ' secs to execute.');
            })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.
        }
    }
    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
        return view('consignments.create');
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
        Consignment::create($request->all());
        return redirect('consignments');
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
        $consignment = Consignment::select('id', 'awb', 'consignee', 'mobile', 'consignee_address', 'transport_type', 'item_description', 'payment_mode', 'collectable_value', 'current_status', 'branch', 'remarks', 'weight', 'price', 'message_ofd_response', 'drs_id', 'rto_date', 'pincode', 'created_at', 'updated_at')->with(array('consignment_updates' => function ($query) {
            $query->select('consignment_id', 'current_status', 'created_at', 'location', 'last_updated_by', 'remarks', 'bag_code', 'drs_code', 'pod_code');
        }))->with(array('drs' => function ($query) {
            $query->select('id', 'delivery_boy', 'mobile');
        }))->where('id', $id)->first();
        $ndrs = DB::table('consignment_ndr')->where('consignment_id', $id)->get();
        //$consignment = Consignment::findorFail($id)->consignmentupdates;
        //echo "<pre>"; print_r($consignment); die;

        foreach ($consignment->consignment_updates as &$cons) {
            if ($cons->current_status == "Out for Delivery" || $cons->current_status == "Undelivered" || $cons->current_status == "Delivered") {
                $drs = DB::table('drs')->where('drs_code', $cons->drs_code)->first();
                if (!empty($drs)) {
                    $cons->delivery_boy = $drs->delivery_boy . ' ' . $drs->mobile;
                }
            }
        }

        return view('consignments.show', compact('consignment', 'ndrs'));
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
        $branches = User::where('user_type', '4')->get();

        $consignment = Consignment::select('id', 'branch', 'created_at', 'data_received_date', 'awb', 'order_id', 'customer_name', 'collectable_value', 'item_description', 'consignee', 'consignee_address', 'destination_city', 'pincode', 'state', 'mobile', 'remarks', 'prev_status', 'no_of_attempts', 'last_updated_on', 'last_updated_by', 'bag_code', 'drs_code', 'weight', 'pcs', 'price', 'message_ofd_response', 'current_status')->findorFail($id);

        //return "done";
        return view('consignments.edit', compact('consignment', 'branches'));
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
        //echo $request->current_status; die;
        if ($request->current_status == "Delivered") {
            $request->request->add(['re_attempt' => '0']);

            $cuId = ConsignmentUpdate::select('id')->where('consignment_id', $id)->orderBy('id', 'desc')->first();
            $cuId->updateUntouched([
                'current_status' => $request->current_status,
                'remarks' => $request->remarks
            ]);
        } elseif ($request->current_status == "Undelivered") {
            $request->request->add(['re_attempt' => '1', 'delivered_date_time' => NULL, 'received_by' => NULL]);

            $cuId = ConsignmentUpdate::select('id')->where('consignment_id', $id)->orderBy('id', 'desc')->first();
            $cuId->updateUntouched([
                'current_status' => $request->current_status,
                'remarks' => $request->remarks
            ]);
        } else {
            $request->request->add(['re_attempt' => '0', 'delivered_date_time' => NULL, 'received_by' => NULL]);

            $cuId = ConsignmentUpdate::select('id')->where('consignment_id', $id)->orderBy('id', 'desc')->first();
            $cuId->updateUntouched([
                'current_status' => $request->current_status,
                'remarks' => $request->remarks
            ]);
        }

        //echo "<pre>";print_r($request->toArray());die;

        $consignment = Consignment::findorFail($id);
        $consignment->updateUntouched($request->all());
        return redirect('consignments');
    }



    public function unlock(Request $request, $id)
    {

        $consignment = Consignment::findorFail($id);

        $consignment->updateUntouched([
            'is_locked' => 0
        ]);

        return redirect('consignments');

        /*
        $model->awb = $model->awb . '-RA';
        $model->current_status = \Config::get('constants.inScanbranch');
        $model->prev_status = \Config::get('constants.bagVerified');

        $model->load('consignment_updates');

        $newModel = $model->replicate();
        $newModel->push();


        foreach($model->getRelations() as $relation => $items){
            unset($items[6], $items[7]);
            foreach($items as $item){
                unset($item->id);
                $newModel->{$relation}()->create($item->toArray());
            }

        }

        die('done');
        */
    }

    public function reset($id)
    {

        $consignment = Consignment::with('consignment_updates')->where('id', $id)->first();
        //echo "<pre>";print_r($consignment);die;
        $branch = BranchPincode::where('pincode', $consignment->pincode)->first();
        if (isset($branch)) {
            $branch = $branch->branch;
            if ($branch == '' || $branch == 'TBA')
                $branch = 'TBA';
        } else {
            $branch = 'TBA';
        }
        //$status = array();
        $consignment = Consignment::findorFail($consignment->id);
        $consignment->update([
            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
            'last_updated_by' => Auth::user()->username,
            'current_status' => 'Soft Data Upload',
            'prev_status' => null,
            'remarks' => null,
            'no_of_attempts' => 0,
            'bag_code' => null,
            'bag_id' => null,
            'drs_code' => null,
            'drs_id' => null,
            'pod_code' => null,
            'pod_id' => null,
            'rto_awb' => null,
            'rto_reason' => null,
            'branch' => $branch,
            'undelivered_reason' => null,
            're_attempt' => '0',
            'is_locked' => 0,
            'delivered_date_time' => null,
            'received_by' => null,
            'updated_by_platform' => null,
            'relation' => null,
            'relative_name' => null,
            'reciever_type' => null,
            'id_proof_no' => null,
            'id_proof_type' => null,
            'packet_updation_location' => null,
            'battery_power' => null,
            'inscan_by' => null,
            'inscan_date' => null,
            'longitude' => null,
            'latitude' => null,
            'position' => null,
            'message_ofd_response' => '',
            'first_attempt_date' => null,
            'transit_to_hub' => 0,
            'updated_at' => $consignment->created_at,

        ]);

        if (isset($consignment->consignment_updates)) {

            foreach ($consignment->consignment_updates as $update) {
                ConsignmentUpdate::where('id', '=', $update->id)->where('current_status', '!=', \Config::get('constants.softDataupload'))->delete();
            }
        }
        return redirect('consignments');
    }




    public function resetbranch(Request $request, $id)
    {
        $consignment = Consignment::has('consignment_updates', '=', 1)->find($id);

        if (isset($consignment)) {

            if ($request->branch != 'other') {
                $consignment->update([
                    'branch' => 'other'
                ]);
            } else {

                $branch = BranchPincode::where('pincode', $request->pincode)->first();
                if (isset($branch)) {
                    $branch = $branch->branch;
                    if ($branch == '' || $branch == 'ODA')
                        $branch = 'Other';
                } else {
                    $branch = 'Other';
                }

                $consignment->update([
                    'branch' => $branch
                ]);
            }
        } else {
        }


        return redirect("consignments/$id/edit");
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
        $user = Consignment::findorFail($id);
        $user->forceDelete();
        return redirect('consignments');
    }

    public function showNotificationForm()
    {
        $branches = User::select('username')->where('user_type', '4')->where('is_searchable', '1')->orderBy('username', 'asc')->get();
        return view('consignments.notification-form', compact('branches'));
    }
    /**
     * Store a new blog post.
     *
     * @param  Request  $request
     * @return Response
     */
    public function postNotification(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'branch' => 'required',
            'comment' => 'required',
        ]);
        if ($validator->fails()) {
            return redirect('send-notification')
                ->withErrors($validator)
                ->withInput();
        }
        $insertData = [];
        $branch = $request->input('branch.*') ? $request->input('branch.*') : '';
        $insertData = ['comment' => $request->input('comment') ? $request->input('comment') : '', 'created_by' => Auth::user()->name ? Auth::user()->name : ''];
        foreach ($branch as $key => $value) {
            $insertData['branch'] = $value;
            DB::table('comments')->insert($insertData);
            event(new hubEvent($insertData));
        }
        return back()->with('success', 'User created successfully.');
        //return redirect('send-notification');
    }
}
