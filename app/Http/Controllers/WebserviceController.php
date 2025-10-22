<?php

namespace App\Http\Controllers;

use DB;
use Auth;
use Excel;
use App\User;
use App\Order;
use App\CityCode;
use App\Consignment;
use App\OrderUpdate;
use App\FailedOrder;
use App\BranchPincode;
use App\Http\Requests;
use App\ReadyToPickup;
use App\NdrClientUpdate;
use App\BranchPincodeTat;
use App\ConsignmentUpdate;
use Endroid\QrCode\QrCode;
use App\ReverseConsignment;
use App\ServiceablePincode;
use Illuminate\Http\Request;
use setasign\Fpdi\Tcpdf\Fpdi;
use App\ReverseConsignmentUpdate;
use App\Jobs\ProcessAmazonWebhook;
use App\Jobs\ProcessAmazonNdrWebhook;
use Illuminate\Support\Facades\Log;
use Endroid\QrCode\Writer\SvgWriter;
use Illuminate\Support\Facades\File;
use App\Transformer\OrderTransformer;
use Illuminate\Support\Facades\Input;
use App\Transformer\PincodeTransformer;
use Illuminate\Support\Facades\Storage;
use Picqer\Barcode\BarcodeGeneratorJPG;
use Picqer\Barcode\BarcodeGeneratorPNG;
use Picqer\Barcode\BarcodeGeneratorSVG;
use App\Transformer\DoPickupTransformer;
use Picqer\Barcode\BarcodeGeneratorHTML;
use App\Jobs\ProcessAndPushOrderToAmazon;
use App\Transformer\OrderShowTransformer;
use App\Transformer\PincodeTatTransformer;
use App\Transformer\ConsignmentTransformer;
use App\Transformer\Consignment1MGTransformer;
use App\Transformer\ConsignmentShowTransformer;
use App\Transformer\NdrClientUpdateTransformer;
use App\Transformer\ConsignmentUpdateTransformer;
use App\Transformer\OrderUpdateTransformer;
use App\Transformer\ReverseConsignmentTransformer;
use EllipseSynergie\ApiResponse\Contracts\Response;
use App\Transformer\ConsignmentShowStatusTransformer;
use App\Transformer\ConsignmentClubFactoryTransformer;
use App\Transformer\ConsignmentShowHistoryTransformer;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use App\Services\ApiErrorAlertService;

class WebserviceController extends Controller
{
    protected $respose;

    public function __construct(Response $response)
    {
        $this->response = $response;
    }

    public function index(Request $request)
    {
        //Get all task
        if ($request->has('awb')) {
            $consignments = Consignment::where('awb', $request->input('awb'))->first();
            // Return a collection of $task with pagination
            if (!$consignments) {
                return $this->response->errorNotFound('Consignment Not Found');
            }
            return $this->response->withItem($consignments, new ConsignmentTransformer());
        } else
            return $this->response->errorNotFound('AWB Number Required');
    }

    public function show($id)
    {
        //Get the task
        $consignment = Consignment::find($id);
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }
        // Return a single task
        return $this->response->withItem($consignment, new ConsignmentTransformer());
    }

    public function showAwb($awb)
    {
        //Get the task
        $consignment = Consignment::select('id', 'awb', 'order_id', 'customer_name', 'payment_mode', 'collectable_value', 'item_description', 'consignee', 'consignee_address', 'destination_city', 'pincode', 'state', 'mobile', 'current_status', 'remarks', 'no_of_attempts', 'updated_at', 'last_updated_by', 'price', 'branch', 'delivered_date_time')->where('awb', $awb)->with(
            array(
                'consignment_updates' => function ($query) {
                    $query->select('consignment_id', 'current_status', 'last_updated_by', 'remarks', 'location', 'created_at');
                }
            )
        )->first();
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }
        // Return a single task
        return $this->response->withItem($consignment, new ConsignmentShowTransformer());
    }

    public function showOrder($awb)
    {
        //Get the task
        $consignment = Order::where('awb', $awb)->orWhere('delivery_partner_awb', $awb)->with(
            array(
                'order_updates' => function ($query) {
                    $query->select('order_id', 'current_status', 'last_updated_by', 'remarks', 'location', 'created_at');
                }
            )
        )->first();
        if (!$consignment) {
            return $this->response->errorNotFound('Order Not Found');
        }
        // Return a single task
        return $this->response->withItem($consignment, new OrderShowTransformer());
    }

    public function fetchAwb($awb)
    {
        //Get the task
        $date_from = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_from);
        $date_from = $MyDateCarbon->subDays(3)->toDateString();

        $consignment = Consignment::select('id', 'awb', 'order_id', 'customer_name', 'payment_mode', 'collectable_value', 'item_description', 'consignee', 'consignee_address', 'destination_city', 'pincode', 'state', 'mobile', 'current_status', 'remarks', 'no_of_attempts', 'updated_at', 'last_updated_by', 'price', 'branch', 'delivered_date_time')->where('awb', $awb)->where('customer_name', 'like', '1MG')->whereDate('updated_at', '>=', $date_from)->first();
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }
        // Return a single task
        return $this->response->withItem($consignment, new ConsignmentShowStatusTransformer());
    }

    public function fetchAwbHistory($awb)
    {
        $date_from = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_from);
        $date_from = $MyDateCarbon->subDays(10)->toDateString();
        $consignment = Consignment::select('id', 'awb', 'order_id', 'current_status')->where('awb', $awb)->where('customer_name', 'like', '1MG')->with(
            array(
                'consignment_updates' => function ($query) {
                    $query->select('consignment_id', 'current_status', 'remarks', 'location', 'created_at');
                }
            )
        )->first();
        //return "done";
        foreach ($consignment->consignment_updates as $v) {
            unset($v['consignment_id']);
        }

        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }
        // Return a single task
        return $this->response->withItem($consignment, new ConsignmentShowHistoryTransformer());
    }

    public function multiSearch(request $request)
    {
        //Get the task
        $awb = $request->input('awb') ? implode(',', $request->input('awb')) : "";
        //DB::enableQueryLog();
        $consignment = Consignment::whereIn('awb', explode(',', $awb))->with('consignment_updates')->get();
        //dd(DB::getQueryLog());
        //print_r($consignment);exit;
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }
        // Return a single task
        return $this->response->withCollection($consignment, new ConsignmentShowTransformer());
    }

    public function multiTrack(request $request)
    {
        //Get the task
        //print_r($request->input('awb'));die;
        if (!isset($request->awb))
            return $this->response->errorWrongArgs('Invalid Arguments.');
        $awb = $request->input('awb') ? explode('~', $request->input('awb')) : "";
        //print_r($awb);die;
        //DB::enableQueryLog();
        if (isset($request->cust_code))
            $consignment = Consignment::whereIn('awb', $awb)->where('customer_name', $request->input('cust_code'))->with('consignment_updates')->orderBy('updated_at', 'desc')->get();
        else
            $consignment = Consignment::whereIn('awb', $awb)->with('consignment_updates')->orderBy('updated_at', 'desc')->get();

        //dd(DB::getQueryLog());
        //print_r($consignment);exit;
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found.');
        }
        // Return a single task
        // return $this->response->withCollecteion($consignment, new  ConsignmentShowTransformer());
        return $this->response->withCollection($consignment, new ConsignmentShowTransformer());
    }


    public function destroy($id)
    {
        //Get the task
        $consignment = Consignment::find($id);
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }

        if ($consignment->delete()) {
            return $this->response->withItem($consignment, new ConsignmentTransformer());
        } else {
            return $this->response->errorInternalError('Could not delete a Consignment');
        }
    }

    public function store(Request $request)
    {
        //return "done";
        //echo "<pre>"; print_r($_REQUEST); die;
        if (trim($request->pickup_location_pincode) == '400050') {
            // Modify the customer_code
            $request->merge(['customer_code' => 'hssapl-mumbai']);
        } elseif(trim($request->pickup_location_pincode) == '560038') {
           // Modify the customer_code
            $request->merge(['customer_code' => 'hssapl-bangalore']); 
        }
        $validator = \Validator::make(
            $request->all(),

            [
                //'awb' => 'bail|required|unique:consignments,awb',
            ],
            [
                'awb.unique' => 'Duplicate AWB.',
                'awb.required' => 'AWB is required.'
            ]

        );

        // then, if it fails, return the error messages in JSON format
        if ($validator->fails()) {
            return response()->json($validator->messages(), 200);
        }



        $cust_code = User::where('username', 'like', strtoupper(trim($request->customer_code)))->where('is_active', 1)->first();
        if (!$cust_code) {
            $err = "Wrong Customer Code";
            return $this->response->errorInternalError($err);
        }

        if (isset($_REQUEST['api_key']) && $_REQUEST['api_key'] != '') {

            //$api_key = Consignment::where('api_key',$_REQUEST['api_key'])->first();

            if (trim($request->input('api_key')) == '1n7xJH1tsfg55J433X6H') {
                $consignment = new Consignment;
            } else {
                return $this->response->errorNotFound('Invalid API Key');
            }
        } else {

            return $this->response->errorNotFound('API Key Required');
        }

        if (trim($request->awb) == '') {
            $c_code = strtoupper(trim($request->customer_code));
            //substr($s, 0, 3);
            $p_mode = strtolower(trim($request->payment_mode)) == 'cod' ? 'C' : 'P';
            //$res = User::where('username', 'like', $c_code)->first();

            $a_counter = $cust_code->awb_counter + 1;
            $counter = str_pad($a_counter, 8, "0", STR_PAD_LEFT);
            if (trim($request->pickup_location_pincode) == '400050') {
                // Modify the customer_code
                $autoawb = 'HSM' . $p_mode . $counter;
            } elseif(trim($request->pickup_location_pincode) == '560038') {
               // Modify the customer_code
                $autoawb = 'HSB' . $p_mode . $counter; 
            } else {
                $autoawb = substr($c_code, 0, 2) . $p_mode . $counter;
            }
            
            //return $awb;
            $cust_code->updateUntouched([
                'awb_counter' => $a_counter
            ]);
            //return $c_code . $p_mode;
        } else {
            $autoawb = trim($request->awb);
        }

        if (trim($request->input('api_key')) == 'c41c30a32ee11f6e514e' || trim($request->input('api_key')) == 'Ke39sqMoK9Fhk2jwi5Id') {
            if (!isset($request->vol_weight) || $request->vol_weight == '')
                return $this->response->errorNotFound('Volumetric Weight is required.');
            else
                $vol_wt = trim($request->vol_weight);
        }

        if (!isset($request->customer_code) || $request->customer_code == '')
            return $this->response->errorNotFound('Customer Code is required.');

        if (strtolower(trim($request->customer_code)) == 'nykaafashion') {
            if (!isset($request->pickup_location_name) || $request->pickup_location_name == '')
                return $this->response->errorNotFound('Pickup Location Name is required.');

            if (!isset($request->pickup_location_address) || $request->pickup_location_address == '')
                return $this->response->errorNotFound('Pickup Location Address is required.');

            if (!isset($request->pickup_location_contact_number) || $request->pickup_location_contact_number == '')
                return $this->response->errorNotFound('Pickup Location Contact Number is required.');

            if (!isset($request->pickup_location_city) || $request->pickup_location_city == '')
                return $this->response->errorNotFound('Pickup Location City is required.');

            if (!isset($request->pickup_location_pincode) || $request->pickup_location_pincode == '')
                return $this->response->errorNotFound('Pickup Location Pincode is required.');

            $consignment->pickup_location_name = trim($request->input('pickup_location_name'));
            $consignment->pickup_location_contact_number = trim($request->input('pickup_location_contact_number'));
            $consignment->pickup_location_address = trim($request->input('pickup_location_address'));
            $consignment->pickup_location_city = trim($request->input('pickup_location_city'));
            $consignment->pickup_location_pincode = trim($request->input('pickup_location_pincode'));
        }

        if (strtolower(trim($request->customer_code)) == 'nyka' || strtolower(trim($request->customer_code)) == 'nykaafashion') {
            if (!isset($request->otp_required) || $request->otp_required == '')
                return $this->response->errorNotFound('OTP Required field is required.');

            if ($request->otp_required == '1') {
                if (!isset($request->otp) || $request->otp == '')
                    return $this->response->errorNotFound('OTP is required.');
                $otp = trim($request->otp);
            } else
                $otp = null;

            $consignment->otp = $otp;
        }

        $awb = trim($request->input('awb')); //die;

        $pincode = trim($request->input('consignee_pincode'));
        if (isset($awb) && !empty($awb))
            $check_branch = BranchPincode::where('pincode', $pincode)->first();


        if (isset($check_branch)) {
            $check_branch = trim($check_branch->branch);

            if ($check_branch == '' || $check_branch == 'ODA') {
                //return $this->response->errorInternalError('Error. Pincode not found.');
                $check_branch = 'TBA';
            }
        } else {
            //return $this->response->errorInternalError('Error. Pincode not found.');
            $check_branch = 'TBA';
        }

        $pymt_mode = strtolower(trim($request->input('payment_mode')));

        if ($pymt_mode !== 'cod') {
            if ($pymt_mode !== 'prepaid') {
                $err = "Payment mode field must contain Prepaid or COD only";
                return $this->response->errorInternalError($err);
            }
        }


        if (trim($request->input('payment_mode')) == 'COD' && trim($request->input('cod_amount')) <= 0 || trim($request->input('payment_mode')) == 'COD' && trim($request->input('cod_amount')) == null || trim($request->input('payment_mode')) == 'COD' && trim($request->input('cod_amount')) == '') {

            $err = "COD amount field cannot be blank or 0";
            return $this->response->errorInternalError($err);
        } elseif (trim($request->input('box_weightkgs')) <= 0 || trim($request->input('box_weightkgs')) == '' || trim($request->input('box_weightkgs')) == null) {
            $err = "box_weightkgs field cannot be blank or 0";
            return $this->response->errorInternalError($err);
        }

        //$consignment->id = $request->input('consignment_id');
        $consignment->awb = $autoawb;
        $consignment->data_received_date = \Carbon\Carbon::now()->toDateString();
        $consignment->order_id = trim($request->input('shippers_reference_number'));
        $consignment->customer_name = strtoupper(trim($request->input('customer_code')));
        $consignment->collectable_value = (strtolower(trim($request->input('payment_mode'))) == "prepaid") ? '0' : trim($request->input('cod_amount'));
        $consignment->payment_mode = (strtolower(trim($request->input('payment_mode'))) == "prepaid") ? 'Prepaid' : 'COD';
        $consignment->item_description = trim($request->input('content_description'));

        if (trim($request->input('consignee_name')) == null || trim($request->input('consignee_name')) == '') {

            $err = "Consignee field cannot be blank.";
            return $this->response->errorInternalError($err);
        } else
            $consignment->consignee = trim($request->input('consignee_name'));

        if ($request->input('consignee_address_line_1') == null || $request->input('consignee_address_line_1') == '') {

            $err = "Consignee Address cannot be blank.";
            return $this->response->errorInternalError($err);
        } else {
            $consignment->consignee_address = $request->input('consignee_address_line_1') . '' . $request->input('consignee_address_line_2') . ' ' . $request->input('consignee_address_line_3') . ' ' . $request->input('consignee_address_line_4');
        }

        $consignment->destination_city = trim($request->input('consignee_city'));
        $consignment->pincode = trim($request->input('consignee_pincode'));
        $consignment->state = '';
        $consignment->mobile = trim($request->input('consignee_phone_number')) . ' / ' . trim($request->input('consignee_mobile'));
        $consignment->current_status = 'Soft Data Upload';
        $consignment->remarks = 'Soft Data Upload';
        $consignment->prev_status = '';
        $consignment->prev_sub_status = '';
        $consignment->last_updated_on = \Carbon\Carbon::now()->toDateString();
        $consignment->last_updated_by = trim($request->input('customer_code')) . ' - API';
        $consignment->pcs = trim($request->input('piece'));
        $consignment->weight = trim($request->input('box_weightkgs'));
        $consignment->price = trim($request->input('declared_value'));
        $consignment->branch = $check_branch;
        $consignment->client_vol_weight = isset($vol_wt) ? $vol_wt : null;

        if ($consignment->save()) {

            $insertedId = $consignment->id;


            ConsignmentUpdate::create([
                'consignment_id' => $insertedId,
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'location' => $request->input('customer_code') . ' - Location',
                'last_updated_by' => $request->input('customer_code') . ' - API',
                'current_status' => 'Soft Data Upload',
                'remarks' => 'Soft Data Upload',
                'bag_code' => '',
                'drs_code' => ''

            ]);



            return $this->response->withItem($consignment, new ConsignmentTransformer());
        } else {
            return $this->response->errorInternalError('Could not update/create the consignment');
        }
    }

    public function addOrder(Request $request)
    {
        $validator = \Validator::make(
            $request->all(),

            [
                'api_key' => 'bail|required',
                //'awb' => 'bail|required|unique:orders,awb',
                'order_number' => 'bail|required',
                'customer_code' => 'required',
                'cod_amount' => 'required',
                'payment_mode' => 'required',
                'content_description' => 'required',
                'consignee_name' => 'required',
                'consignee_address_line_1' => 'required',
                'consignee_pincode' => 'required|min:6|max:6|regex:/^([0-9\s\-\+\(\)]*)$/',
                'consignee_contact_number' => 'required|min:10|max:10|regex:/^([0-9\s\-\+\(\)]*)$/',
                'consignee_mobile' => 'min:10|max:10|regex:/^([0-9\s\-\+\(\)]*)$/',
                'consignee_city' => 'required',
                'consignee_state' => 'required',
                'pickup_location_name' => 'required',
                'pickup_location_contact_number' => 'required|min:10|max:10|regex:/^([0-9\s\-\+\(\)]*)$/',
                'pickup_location_address' => 'required',
                'pickup_location_city' => 'required',
                'pickup_location_state' => 'required',
                'pickup_location_pincode' => 'required|min:6|max:6|regex:/^([0-9\s\-\+\(\)]*)$/',
                'piece' => 'required',
                'package_weightkgs' => 'required',
                'package_length' => 'required',
                'package_width' => 'required',
                'package_height' => 'required',
                'declared_value' => 'required',
                'hs_code' => 'required',
                'gst_total_tax' => 'required|numeric|regex:/^\d+(\.\d{1,2})?$/',
                'sku' => 'required',
                'qr_code_string' => 'required',
                //'warehouse' => 'required'
            ],
            [
                'api_key.required' => 'API Key is required',
                'awb.unique' => 'Duplicate AWB Number',
                'awb.required' => 'AWB Number is required',
                'order_number.required' => 'Order Number is required',
                'customer_code.required' => 'Customer Code is required',
                'cod_amount.required' => 'COD Amount is required',
                'payment_mode.required' => 'Payment Mode is required',
                'content_description.required' => 'Content Description is required',
                'consignee_name.required' => 'Consignee Name is required',
                'consignee_address_line_1.required' => 'Consignee Address is required',
                'consignee_pincode.required' => 'Consignee Pincode is required',
                'consignee_contact_number.required' => 'Consignee Contact Number is required',
                'consignee_city.required' => 'Consignee City is required',
                'consignee_state.required' => 'Consignee State is required',
                'pickup_location_name.required' => 'Pickup Location Name is required',
                'pickup_location_contact_number.required' => 'Pickup Contact Number is required',
                'pickup_location_address.required' => 'Pickup Address is required',
                'pickup_location_city.required' => 'Pickup City is required',
                'pickup_location_state.required' => 'Pickup State is required',
                'pickup_location_pincode.required' => 'Pickup Pincode is required',
                'piece.required' => 'Quantity is required',
                'package_weightkgs.required' => 'Weight is required',
                'package_length.required' => 'Length is required',
                'package_width.required' => 'Width is required',
                'package_height.required' => 'Height is required',
                'declared_value.required' => 'Declared Value is required',
                'hs_code.required' => 'HS Code is required',
                'gst_total_tax.required' => 'GST Total Tax is required',
                'sku.required' => 'SKU is required',
                'qr_code_string.required' => 'QR Code String is required',
                //'warehouse.required' => 'Warehouse is required',
            ]

        );

        // then, if it fails, return the error messages in JSON format
        if ($validator->fails()) {
            return response()->json($validator->messages(), 200);
        }

        $cust_code = User::where('username', 'like', trim($request->customer_code))->where('api_key',trim($request->api_key))->where('is_active', 1)->where('is_searchable', 1)->first();
        if (!$cust_code) {
            $err = "Wrong Customer Code or API Key";
            return $this->response->errorInternalError($err);
        }
        $is_serviceable_pincode = ServiceablePincode::where('pincode', trim($request->consignee_pincode))->where('is_active', 1)->first();
        if (!$is_serviceable_pincode) {
            $err = "Pincode Not Serviceable";
            return $this->response->errorInternalError($err);
        }
        $cust_id = $cust_code->id;
        $consignment = new Order;

        $pymt_mode = strtolower(trim($request->payment_mode));

        if ($pymt_mode != 'reverse') {
            if ($pymt_mode !== 'cod') {
                if ($pymt_mode !== 'prepaid') {
                    $err = "Payment mode field must contain Prepaid or COD only";
                    return $this->response->errorInternalError($err);
                }
            }

            if (trim($request->payment_mode) == 'COD' && trim($request->cod_amount) <= 0 || trim($request->payment_mode) == 'COD' && trim($request->cod_amount) == null || trim($request->payment_mode) == 'COD' && trim($request->cod_amount) == '') {

                $err = "COD amount field cannot be blank or 0";
                return $this->response->errorInternalError($err);
            }

            if (trim($request->awb) == '') {
                $c_code = strtoupper(trim($request->customer_code));
                //substr($s, 0, 3);
                $p_mode = strtolower(trim($request->payment_mode)) == 'cod' ? 'C' : 'P';
                //$res = User::where('username', 'like', $c_code)->first();

                $a_counter = $cust_code->awb_counter + 1;
                $counter = str_pad($a_counter, 8, "0", STR_PAD_LEFT);

                if (trim($request->pickup_location_pincode) == '400050' && strtolower(trim($request->customer_code)) == 'hssapl-mumbai') {
                    // Modify the customer_code
                    $autoawb = 'HSM' . $p_mode . $counter;
                } elseif(trim($request->pickup_location_pincode) == '560038' && strtolower(trim($request->customer_code)) == 'hssapl-bangalore') {
                   // Modify the customer_code
                    $autoawb = 'HSB' . $p_mode . $counter; 
                } else {
                    $autoawb = substr($c_code, 0, 2) . $p_mode . $counter;
                }
                //return $awb;
                $cust_code->updateUntouched([
                    'awb_counter' => $a_counter
                ]);
                //return $c_code . $p_mode;
            } else {
                $autoawb = trim($request->awb);
            }

        } else {
            if ($pymt_mode !== 'reverse') {
                $err = "Payment mode field must contain Reverse only";
                return $this->response->errorInternalError($err);
            }
            if (trim($request->awb) == '') {
                $c_code = strtoupper(trim($request->customer_code));
                //substr($s, 0, 3);
                $p_mode = 'R';
                //$res = User::where('username', 'like', $c_code)->first();

                $a_counter = $cust_code->awb_counter + 1;
                $counter = str_pad($a_counter, 8, "0", STR_PAD_LEFT);

                $awb = substr($c_code, 0, 2) . $p_mode . $counter;
                //return $awb;
                $cust_code->updateUntouched([
                    'awb_counter' => $a_counter
                ]);
                //return $c_code . $p_mode;
            } else {
                $autoawb = trim($request->awb);
            }
        }

        if (trim($request->declared_value) <= 0) {

            $err = "Declared value field cannot be 0 or less than 0";
            return $this->response->errorInternalError($err);
        }

        if (trim($request->package_weightkgs) <= 0 || trim($request->package_weightkgs) == '' || trim($request->package_weightkgs) == null) {
            $err = "package_weightkgs field cannot be blank or 0";
            return $this->response->errorInternalError($err);
        }

        if (trim($request->package_weightkgs) <= 0) {
            $err = "package_weightkgs field cannot be blank or 0";
            return $this->response->errorInternalError($err);
        }

        if (trim($request->declared_value) <= 0) {

            $err = "Declared value field cannot be 0 or less than 0";
            return $this->response->errorInternalError($err);
        }

        // Log incoming payload from client
        Log::info("Received payload from client {$request->customer_code}:", ['payload' => $request->all()]);

        $consignment->awb = $autoawb;
        $consignment->delivery_partner_awb = '';
        $consignment->pickup_location_name = trim($request->pickup_location_name);
        $consignment->pickup_location_contact_number = trim($request->pickup_location_contact_number);
        $consignment->pickup_location_address = isset($request->warehouse) ? ucwords(strtolower(trim($request->warehouse))) : ucwords(strtolower(trim($request->pickup_location_address)));
        $consignment->pickup_location_city = trim($request->pickup_location_city);
        $consignment->pickup_location_pincode = trim($request->pickup_location_pincode);
        $consignment->pickup_location_state = trim($request->pickup_location_state);

        // Randomly select one of two dimension combinations
        $dimensionCombinations = [
            ['length' => 21, 'width' => 27, 'height' => 3],
            ['length' => 20, 'width' => 12, 'height' => 6]
        ];
        $selectedDimensions = $dimensionCombinations[array_rand($dimensionCombinations)];
        $consignment->length = $selectedDimensions['length'];
        $consignment->width = $selectedDimensions['width'];
        $consignment->height = $selectedDimensions['height'];

        $consignment->order_id = trim($request->order_number);
        $consignment->customer_name = strtoupper(trim($request->customer_code));
        $consignment->collectable_value = (strtolower(trim($request->payment_mode)) == "prepaid") ? '0' : trim($request->cod_amount);
        if (strtolower(trim($request->payment_mode)) == "reverse") {
            $consignment->payment_mode = 'Reverse';
        } else {
            $consignment->payment_mode = (strtolower(trim($request->payment_mode)) == "prepaid") ? 'Prepaid' : 'COD';
        }
        $consignment->item_description = trim($request->content_description);
        $consignment->consignee = trim($request->consignee_name);
        $consignment->consignee_address = $request->consignee_address_line_1 . '' . $request->consignee_address_line_2 . ' ' . $request->consignee_address_line_3 . ' ' . $request->consignee_address_line_4;
        $consignment->destination_city = trim($request->consignee_city);
        $consignment->pincode = trim($request->consignee_pincode);
        $consignment->state = trim($request->consignee_state);
        $consignment->mobile = trim($request->consignee_contact_number) . ' / ' . trim($request->consignee_alt_contact_number);
        $consignment->current_status = 'Soft Data Upload';
        $consignment->mapped_status = 'Soft Data Upload';
        $consignment->mapped_codes = 'PENP';
        $consignment->prev_status = '';
        $consignment->last_updated_on = \Carbon\Carbon::now()->toDateString();
        $consignment->last_updated_by = trim($request->customer_code) . ' - API';
        $consignment->pcs = trim($request->piece);
        // $consignment->weight = trim($request->package_weightkgs);
        // Generate random weight between 350-499 grams, stored as kg (0.35 - 0.499)
        $randomGrams = rand(350, 499);
        $consignment->weight = number_format($randomGrams / 1000, 3, '.', '');
        $consignment->price = trim($request->declared_value);
        $consignment->branch = '';
        $consignment->remarks = 'Soft Data Upload';
        $consignment->user_id = $cust_id;
        $consignment->payload = json_encode($request->all());
        $consignment->push_status = "pending_submission";
        $consignment->qr_code_string = trim($request->qr_code_string);
        $consignment->sku = trim($request->sku);
        $consignment->hs_code = trim($request->hs_code);
        $consignment->gst_total_tax = trim($request->gst_total_tax);

        try {
        $insertedId = DB::transaction(function () use ($consignment, $request) {
            // Save the order
            if (!$consignment->save()) {
                throw new \Exception('Database error: Could not save the order. Please try again.');
            }
            $insertedId = $consignment->id;

            // Create initial OrderUpdate
            OrderUpdate::create([
                'order_id' => $insertedId,
                'location' => $request->customer_code . ' - Location',
                'last_updated_by' => $request->customer_code . ' - API',
                'current_status' => 'Soft Data Upload',
                'remarks' => 'Soft Data Upload',
                'actual_updated_time' => \Carbon\Carbon::now()
            ]);

            // Amazon API call
            $order = $consignment;
            Log::info("Processing Order :", ['order' => json_encode($order)]);

            if ($order->push_status != 'pending_submission') {
                Log::info("Skipping API push for Order ID: {$insertedId}. Status is not 'pending_submission'.");
                return $insertedId; // Return ID to proceed with response
            }

            // Make direct Amazon API call without rate limiting
            $amazonPayload = $this->buildAmazonPayload($order);

            Log::info("Pushing Order ID {$insertedId} to Amazon without rate limiting", [
                'payload_size' => strlen(json_encode($amazonPayload))
            ]);

            // Make the API call directly without rate limiting
            $responseBody = $this->callAmazonApiDirectly($amazonPayload);

            // Success: Update order with Amazon response
            $payload = $responseBody['payload'] ?? [];
            $carrierName = $payload['carrier']['name'] ?? null;
            $packageDetails = $payload['packageDocumentDetails'][0] ?? [];
            $trackingId = $packageDetails['trackingId'] ?? null;
            $labelContents = $packageDetails['packageDocuments'][0]['contents'] ?? null;

            OrderUpdate::create([
                'order_id' => $insertedId,
                'location' => "Delhi",
                'last_updated_by' => 'Clinsip',
                'current_status' => 'Booked',
                'remarks' => 'Order booked',
                'actual_updated_time' => \Carbon\Carbon::now()
            ]);

            $order->update([
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'last_updated_by' => 'Clinsip',
                'delivery_partner' => $carrierName,
                'push_status' => 'submitted_to_amazon',
                'delivery_partner_awb' => $trackingId,
                'label' => $labelContents,
                'prev_status' => '',
                'current_status' => 'Booked',
                'mapped_status' => 'Booked',
                'mapped_codes' => 'PENP',
                'remarks' => 'Order Manifested',
                'amazon_raw_response' => null,
                'actual_updated_time' => \Carbon\Carbon::now()
            ]);

            return $insertedId;
        });

        // Return success response
        return $this->response->withItem($consignment, new OrderTransformer());
    } catch (\PDOException $e) {
        // Database connection or query error
        Log::error("Database error while processing order: " . $e->getMessage());

        // Check if it's a MySQL connection error and send specialized alert
        $isMySqlConnectionError = ApiErrorAlertService::handleDatabaseError($e, [
            'method' => 'WebserviceController@addOrder',
            'customer_code' => $request->input('customer_code', 'Unknown'),
            'order_number' => $request->input('order_number', 'Unknown'),
            'awb_number' => $autoawb ?? 'Not Generated',
            'consignee_name' => $request->input('consignee_name', 'Unknown'),
            'request_payload' => $request->all()
        ]);

        // If not a connection error, send generic database error alert
        if (!$isMySqlConnectionError) {
            ApiErrorAlertService::sendErrorAlert(ApiErrorAlertService::formatExceptionData($e, [
                'api_name' => 'Database Error',
                'customer_code' => $request->input('customer_code', 'Unknown'),
                'order_number' => $request->input('order_number', 'Unknown'),
                'awb_number' => $autoawb ?? 'Not Generated',
                'error_type' => 'Database Error',
                'order_id' => $consignment->id ?? 'Not Created'
            ]));
        }

        return $this->response->errorInternalError('Database error: Unable to process order. Please try again later.');
    } catch (\Illuminate\Database\QueryException $e) {
        // Database query specific error (constraint violations, etc.)
        Log::error("Database query error while processing order: " . $e->getMessage());

        // Check if it's a MySQL connection error and send specialized alert
        $isMySqlConnectionError = ApiErrorAlertService::handleDatabaseError($e, [
            'method' => 'WebserviceController@addOrder',
            'customer_code' => $request->input('customer_code', 'Unknown'),
            'order_number' => $request->input('order_number', 'Unknown'),
            'awb_number' => $autoawb ?? 'Not Generated',
            'consignee_name' => $request->input('consignee_name', 'Unknown'),
            'request_payload' => $request->all()
        ]);

        // If not a connection error, send generic database query error alert
        if (!$isMySqlConnectionError) {
            ApiErrorAlertService::sendErrorAlert(ApiErrorAlertService::formatExceptionData($e, [
                'api_name' => 'Database Query',
                'customer_code' => $request->input('customer_code', 'Unknown'),
                'order_number' => $request->input('order_number', 'Unknown'),
                'awb_number' => $autoawb ?? 'Not Generated',
                'error_type' => 'Database Query Error',
                'order_id' => $consignment->id ?? 'Not Created'
            ]));
        }

        return $this->response->errorInternalError('Database error: ' . $e->getMessage());
    } catch (\GuzzleHttp\Exception\RequestException $e) {
        // HTTP/API specific errors (Amazon API, network issues, etc.)
        Log::error("HTTP/API error while processing order: " . $e->getMessage() . " | Order ID: " . ($consignment->id ?? 'not yet created'));

        // Build Amazon payload for error reporting (if order exists)
        $amazonPayloadForError = null;
        if (isset($consignment) && $consignment->id) {
            try {
                $amazonPayloadForError = $this->buildAmazonPayload($consignment);
            } catch (\Exception $buildError) {
                $amazonPayloadForError = 'Could not build Amazon payload: ' . $buildError->getMessage();
            }
        }

        // Save failed order data for analysis
        try {
            $httpStatusCode = $e->hasResponse() ? $e->getResponse()->getStatusCode() : null;
            $amazonErrorResponse = $e->hasResponse() ? $e->getResponse()->getBody()->getContents() : $e->getMessage();

            FailedOrder::create([
                'awb' => $autoawb ?? null,
                'order_number' => $request->input('order_number'),
                'customer_code' => $request->input('customer_code'),
                'consignee_name' => $request->input('consignee_name'),
                'consignee_address' => $request->input('consignee_address_line_1') . ' ' .
                                       $request->input('consignee_address_line_2', '') . ' ' .
                                       $request->input('consignee_address_line_3', '') . ' ' .
                                       $request->input('consignee_address_line_4', ''),
                'consignee_city' => $request->input('consignee_city'),
                'consignee_state' => $request->input('consignee_state'),
                'consignee_pincode' => $request->input('consignee_pincode'),
                'consignee_contact_number' => $request->input('consignee_contact_number'),
                'consignee_mobile' => $request->input('consignee_mobile'),
                'pickup_location_name' => $request->input('pickup_location_name'),
                'pickup_location_contact_number' => $request->input('pickup_location_contact_number'),
                'pickup_location_address' => $request->input('pickup_location_address'),
                'pickup_location_city' => $request->input('pickup_location_city'),
                'pickup_location_state' => $request->input('pickup_location_state'),
                'pickup_location_pincode' => $request->input('pickup_location_pincode'),
                'payment_mode' => $request->input('payment_mode'),
                'cod_amount' => $request->input('cod_amount', 0),
                'content_description' => $request->input('content_description'),
                'piece' => $request->input('piece'),
                'package_weightkgs' => $request->input('package_weightkgs'),
                'package_length' => $request->input('package_length'),
                'package_width' => $request->input('package_width'),
                'package_height' => $request->input('package_height'),
                'declared_value' => $request->input('declared_value'),
                'hs_code' => $request->input('hs_code'),
                'gst_total_tax' => $request->input('gst_total_tax'),
                'sku' => $request->input('sku'),
                'qr_code_string' => $request->input('qr_code_string'),
                'failure_reason' => $e->getMessage(),
                'error_type' => 'Amazon API Error',
                'amazon_request_payload' => is_array($amazonPayloadForError) ? json_encode($amazonPayloadForError) : $amazonPayloadForError,
                'amazon_error_response' => $amazonErrorResponse,
                'http_status_code' => $httpStatusCode,
                'client_payload' => json_encode($request->all()),
                'user_id' => $cust_id ?? null,
                'retry_status' => 'pending',
                'retry_count' => 0
            ]);

            Log::info("Failed order data saved to failed_orders table for analysis. Order: {$request->input('order_number')}");
        } catch (\Exception $saveError) {
            // If saving failed order data fails, just log it - don't break the main flow
            Log::error("Failed to save failed order data: " . $saveError->getMessage());
        }

        // Send instant email alert for external API errors
        ApiErrorAlertService::sendErrorAlert(ApiErrorAlertService::formatHttpErrorData($e, [
            'api_name' => 'Amazon Shipping API',
            'customer_code' => $request->input('customer_code', 'Unknown'),
            'order_number' => $request->input('order_number', 'Unknown'),
            'awb_number' => $autoawb ?? 'Not Generated',
            'error_type' => 'External API Error',
            'order_id' => $consignment->id ?? 'Not Created',
            'amazon_request_payload' => $amazonPayloadForError,
            'client_request_payload' => $request->all()
        ]));

        // Only try to update if order was actually saved (has ID and exists in database)
        // This check prevents errors when transaction was rolled back
        if ($consignment->id && Order::where('id', $consignment->id)->exists()) {
            try {
                $updateData = ['push_status' => 'pending_submission'];
                if ($e->hasResponse()) {
                    $updateData['amazon_raw_response'] = $e->getResponse()->getBody()->getContents();
                }
                $consignment->update($updateData);
                Log::info("Order ID {$consignment->id} saved but Amazon API failed. Marked as pending_submission for retry.");
            } catch (\Exception $updateError) {
                // If update fails, just log it - don't throw another error
                Log::error("Failed to update order status after error: " . $updateError->getMessage());
            }
        }

        return $this->response->errorInternalError('Failed to process order: External API error - ' . $e->getMessage());
    } catch (\Throwable $e) {
        // Other general errors (rate limit, unexpected errors, etc.)
        Log::error("General error while processing order: " . $e->getMessage() . " | Order ID: " . ($consignment->id ?? 'not yet created'));

        // Save failed order data for analysis
        try {
            FailedOrder::create([
                'awb' => $autoawb ?? null,
                'order_number' => $request->input('order_number'),
                'customer_code' => $request->input('customer_code'),
                'consignee_name' => $request->input('consignee_name'),
                'consignee_address' => $request->input('consignee_address_line_1') . ' ' .
                                       $request->input('consignee_address_line_2', '') . ' ' .
                                       $request->input('consignee_address_line_3', '') . ' ' .
                                       $request->input('consignee_address_line_4', ''),
                'consignee_city' => $request->input('consignee_city'),
                'consignee_state' => $request->input('consignee_state'),
                'consignee_pincode' => $request->input('consignee_pincode'),
                'consignee_contact_number' => $request->input('consignee_contact_number'),
                'consignee_mobile' => $request->input('consignee_mobile'),
                'pickup_location_name' => $request->input('pickup_location_name'),
                'pickup_location_contact_number' => $request->input('pickup_location_contact_number'),
                'pickup_location_address' => $request->input('pickup_location_address'),
                'pickup_location_city' => $request->input('pickup_location_city'),
                'pickup_location_state' => $request->input('pickup_location_state'),
                'pickup_location_pincode' => $request->input('pickup_location_pincode'),
                'payment_mode' => $request->input('payment_mode'),
                'cod_amount' => $request->input('cod_amount', 0),
                'content_description' => $request->input('content_description'),
                'piece' => $request->input('piece'),
                'package_weightkgs' => $request->input('package_weightkgs'),
                'package_length' => $request->input('package_length'),
                'package_width' => $request->input('package_width'),
                'package_height' => $request->input('package_height'),
                'declared_value' => $request->input('declared_value'),
                'hs_code' => $request->input('hs_code'),
                'gst_total_tax' => $request->input('gst_total_tax'),
                'sku' => $request->input('sku'),
                'qr_code_string' => $request->input('qr_code_string'),
                'failure_reason' => $e->getMessage(),
                'error_type' => 'General System Error',
                'amazon_request_payload' => null,
                'amazon_error_response' => null,
                'http_status_code' => null,
                'client_payload' => json_encode($request->all()),
                'user_id' => $cust_id ?? null,
                'retry_status' => 'pending',
                'retry_count' => 0
            ]);

            Log::info("Failed order data saved to failed_orders table for analysis. Order: {$request->input('order_number')}");
        } catch (\Exception $saveError) {
            // If saving failed order data fails, just log it - don't break the main flow
            Log::error("Failed to save failed order data: " . $saveError->getMessage());
        }

        // Send instant email alert for general errors
        ApiErrorAlertService::sendErrorAlert(ApiErrorAlertService::formatExceptionData($e, [
            'api_name' => 'Add Order API',
            'customer_code' => $request->input('customer_code', 'Unknown'),
            'order_number' => $request->input('order_number', 'Unknown'),
            'awb_number' => $autoawb ?? 'Not Generated',
            'error_type' => 'General System Error',
            'order_id' => $consignment->id ?? 'Not Created',
            'request_payload' => $request->all()
        ]));

        // Only try to update if order was actually saved (has ID and exists in database)
        // This check prevents errors when transaction was rolled back
        if ($consignment->id && Order::where('id', $consignment->id)->exists()) {
            try {
                $updateData = ['push_status' => 'pending_submission'];
                $consignment->update($updateData);
                Log::info("Order ID {$consignment->id} saved but processing failed. Marked as pending_submission for retry.");
            } catch (\Exception $updateError) {
                // If update fails, just log it - don't throw another error
                Log::error("Failed to update order status after error: " . $updateError->getMessage());
            }
        }

        return $this->response->errorInternalError('Failed to process order: ' . $e->getMessage());
        }
    }

    /**
     * Gets a new Access Token from the Amazon Auth API without rate limiting
     *
     * @param \GuzzleHttp\Client $client (deprecated parameter, kept for compatibility)
     * @param string $refreshToken (deprecated parameter, kept for compatibility)
     * @param string $clientId (deprecated parameter, kept for compatibility)  
     * @param string $clientSecret (deprecated parameter, kept for compatibility)
     * @return string
     * @throws \Exception
     */
    private function getAccessToken(\GuzzleHttp\Client $client = null, string $refreshToken = null, string $clientId = null, string $clientSecret = null): string
    {
        return $this->getAmazonAccessTokenDirect();
    }

    /**
     * Make direct Amazon API call without rate limiting
     */
    private function callAmazonApiDirectly(array $payload)
    {
        $client = new \GuzzleHttp\Client([
            'connect_timeout' => config('amazon.api_timeouts.connect_timeout', 10),
            'timeout' => config('amazon.api_timeouts.request_timeout', 30),
        ]);

        $accessToken = $this->getAmazonAccessTokenDirect();

        Log::info("Making direct Amazon One-Click Shipment API call (no rate limiting)", ['payload_size' => strlen(json_encode($payload))]);

        $response = $client->post('https://sellingpartnerapi-eu.amazon.com/shipping/v2/oneClickShipment', [
            'headers' => [
                'x-amz-access-token' => $accessToken,
                'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                'Content-Type' => 'application/json',
            ],
            'json' => $payload,
        ]);

        $rawResponseBody = $response->getBody()->getContents();
        $responseBody = json_decode($rawResponseBody, true);
        
        Log::info("Direct Amazon One-Click Shipment API response received", [
            'status_code' => $response->getStatusCode(),
            'has_payload' => isset($responseBody['payload'])
        ]);

        return $responseBody;
    }

    /**
     * Get Amazon access token directly without rate limiting
     */
    private function getAmazonAccessTokenDirect()
    {
        // Check if token exists in cache and is not about to expire
        $cachedTokenData = Cache::get('amazon_access_token_data_direct');
        if ($cachedTokenData && isset($cachedTokenData['token'], $cachedTokenData['expires_at'])) {
            // Refresh 5 minutes before expiry to prevent 403 errors
            if (time() < ($cachedTokenData['expires_at'] - 300)) {
                Log::debug("Using cached Amazon Access Token (expires in " . round(($cachedTokenData['expires_at'] - time()) / 60, 1) . " minutes) - Direct call");
                return $cachedTokenData['token'];
            }
            Log::info("Cached token expires soon, refreshing proactively (direct call)...");
        }

        Log::info("Refreshing Amazon Access Token directly without rate limiting...");
        
        $client = new \GuzzleHttp\Client([
            'connect_timeout' => config('amazon.api_timeouts.connect_timeout', 10),
            'timeout' => config('amazon.api_timeouts.token_refresh_timeout', 30),
        ]);

        $response = $client->post('https://api.amazon.co.uk/auth/o2/token', [
            'form_params' => [
                'grant_type' => 'refresh_token',
                'refresh_token' => config('amazon.refresh_token'),
                'client_id' => config('amazon.client_id'),
                'client_secret' => config('amazon.client_secret'),
            ],
            'headers' => [
                'Content-Type' => 'application/x-www-form-urlencoded',
                'Accept' => 'application/json',
            ],
        ]);

        $statusCode = $response->getStatusCode();
        $responseBody = $response->getBody()->getContents();
        
        if ($statusCode !== 200) {
            throw new \Exception("Token API returned status {$statusCode}: " . $responseBody);
        }

        $data = json_decode($responseBody, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new \Exception('Invalid JSON response from Amazon token API: ' . json_last_error_msg());
        }
        
        if (empty($data['access_token'])) {
            throw new \Exception('Amazon token response missing access_token field');
        }

        // Calculate expiry time (Amazon tokens typically last 1 hour)
        $expiresIn = $data['expires_in'] ?? 3600;
        $expiresAt = time() + $expiresIn;
        
        // Store token with expiry information using a different cache key
        $tokenData = [
            'token' => $data['access_token'],
            'expires_at' => $expiresAt,
            'refreshed_at' => time()
        ];
        
        // Cache for 55 minutes (5 minutes before actual expiry) to ensure refresh buffer
        Cache::put('amazon_access_token_data_direct', $tokenData, 55);
        
        Log::info("Successfully refreshed Amazon Access Token directly (expires in " . round($expiresIn / 60, 1) . " minutes)");
        return $data['access_token'];
    }

    /**
     * Maps our Order model data to the array structure required by Amazon's API.
     *
     * @param Order $order
     * @return array
     */
    private function buildAmazonPayload(Order $order)
    {
        $phoneNumber = explode('/', $order->mobile)[0];
        $phoneNumber = trim($phoneNumber);
        $requestAttributes = ['PACKAGE_CLIENT_REFERENCE_ID'];
        if (strtoupper($order->payment_mode) === 'COD') {
            $requestAttributes[] = 'COLLECT_ON_DELIVERY_AMOUNT';
        }

        $orderWeight = $order->weight ?: 0;
        // $orderPcs = $order->pcs ?: 1;
        $orderPcs = 1;

        // Split pickup location address
        $pickupAddressLines = $this->splitAddress($order->pickup_location_address);
        
        // Split consignee address
        $consigneeAddressLines = $this->splitAddress($order->consignee_address);

        $shipFromAddress = [
            'name' => $order->pickup_location_name,
            'addressLine1' => $pickupAddressLines[0],
            'addressLine2' => $pickupAddressLines[1],
            'addressLine3' => $pickupAddressLines[2],
            'companyName' => $order->pickup_location_name,
            'stateOrRegion' => $order->pickup_location_state,
            'city' => $order->pickup_location_city,
            'countryCode' => 'IN',
            'postalCode' => $order->pickup_location_pincode,
            'phoneNumber' => $order->pickup_location_contact_number,
            'email' => 'contact@clinship.com',
        ];

        $payload = [
            'shipTo' => [
                'name' => $order->consignee,
                'addressLine1' => $consigneeAddressLines[0],
                'addressLine2' => $consigneeAddressLines[1],
                'addressLine3' => $consigneeAddressLines[2],
                'companyName' => $order->consignee,
                'stateOrRegion' => $order->state,
                'city' => $order->destination_city,
                'countryCode' => 'IN',
                'postalCode' => $order->pincode,
                'phoneNumber' => $phoneNumber,
                'email' => 'customer@example.com',
            ],
            'shipFrom' => $shipFromAddress,
            'returnTo' => $shipFromAddress,
            'packages' => [
                [
                    'dimensions' => [
                        'length' => (float) $order->length,
                        'width' => (float) $order->width,
                        'height' => (float) $order->height,
                        'unit' => 'CENTIMETER',
                    ],
                    'weight' => [
                        'unit' => 'GRAM',
                        'value' => (int) ($orderWeight * 1000),
                    ],
                    'insuredValue' => [
                        'value' => (float) $order->price,
                        'unit' => 'INR',
                    ],
                    'isHazmat' => false,
                    'sellerDisplayName' => $order->customer_name,
                    "charges" => [
                        [
                            "amount" => [
                                "value" => (float) $order->price,
                                "unit" => "INR"
                            ],
                            "chargeType"=> "TAX"
                        ]
                    ],
                    'packageClientReferenceId' => $order->order_id,
                    'items' => [
                        [
                            'itemValue' => [
                                'value' => (float) $order->price,
                                'unit' => 'INR',
                            ],
                            'description' => $order->item_description,
                            'itemIdentifier' => $order->order_id . '-item-1',
                            'quantity' => (int) $orderPcs,
                            'weight' => [
                                'unit' => 'GRAM',
                                'value' => (int) ($order->weight * 1000),
                            ],
                            'isHazmat' => false,
                            'productType' => substr($order->item_description, 0, 10),
                            'invoiceDetails' => [
                                'invoiceNumber' => $order->order_id,
                                'invoiceDate' => \Carbon\Carbon::now('UTC')->format('Y-m-d\TH:i:s\Z'),
                            ],
                        ],
                    ],
                ],
            ],
            'taxDetails' => [
                [
                    'taxType' => 'GST',
                    'taxRegistrationNumber' => 'anbp1234'
                ]
            ],
            'channelDetails' => [
                'channelType' => 'EXTERNAL',
            ],
            'serviceSelection' => [
                'serviceId' => ['SWA-IN-OA']
            ],
            'labelSpecifications' => [
                'format' => 'PDF',
                'size' => ['width' => 4, 'length' => 6, 'unit' => 'INCH'],
                'requestedLabelCustomization' => [
                    'requestAttributes' => $requestAttributes
                ],
                'dpi' => 203,
                'pageLayout' => 'DEFAULT',
                'needFileJoining' => false,
                'requestedDocumentTypes' => ['LABEL']
            ]
        ];

        if (strtoupper($order->payment_mode) == 'COD') {
            $payload['valueAddedServiceDetails'] = [
                [
                    'id' => 'CollectOnDelivery',
                    'amount' => [
                        'unit' => 'INR',
                        'value' => (float) $order->collectable_value,
                    ],
                ],
            ];
        }

        return $payload;
    }


    private function splitAddress($address)
    {
        $address = trim($address);
        $maxLength = 60;
        $lines = ['', '', ''];
        
        if (strlen($address) <= $maxLength) {
            $lines[0] = $address;
            return $lines;
        }
        
        // Try to split by common delimiters first: comma, newline, or multiple spaces
        $parts = preg_split('/[,\n]+|\s{2,}/', $address);
        $parts = array_map('trim', $parts);
        $parts = array_filter($parts);
        
        // If no delimiters found (only one part), split by words
        if (count($parts) === 1) {
            $words = explode(' ', $address);
            $currentLine = 0;
            $currentText = '';
            
            foreach ($words as $word) {
                if ($currentLine > 2) break;
                
                $testText = empty($currentText) ? $word : $currentText . ' ' . $word;
                
                if (strlen($testText) <= $maxLength) {
                    $currentText = $testText;
                } else {
                    // Save current line and move to next
                    if (!empty($currentText)) {
                        $lines[$currentLine] = $currentText;
                        $currentLine++;
                    }
                    
                    // If single word is too long, truncate it
                    if (strlen($word) > $maxLength) {
                        $lines[$currentLine] = substr($word, 0, $maxLength);
                        $currentLine++;
                        $currentText = '';
                    } else {
                        $currentText = $word;
                    }
                }
            }
            
            // Save the last accumulated text
            if (!empty($currentText) && $currentLine <= 2) {
                $lines[$currentLine] = $currentText;
            }
            
            return $lines;
        }
        
        // Original logic for addresses with delimiters
        $currentLine = 0;
        $currentText = '';
        
        foreach ($parts as $part) {
            if ($currentLine > 2) break;
            
            $testText = empty($currentText) ? $part : $currentText . ', ' . $part;
            
            if (strlen($testText) <= $maxLength) {
                $currentText = $testText;
            } else {
                if (!empty($currentText)) {
                    $lines[$currentLine] = $currentText;
                    $currentLine++;
                }
                
                // If single part is too long, try to split it by words
                if (strlen($part) > $maxLength) {
                    $words = explode(' ', $part);
                    $tempText = '';
                    
                    foreach ($words as $word) {
                        if ($currentLine > 2) break;
                        
                        $testWord = empty($tempText) ? $word : $tempText . ' ' . $word;
                        
                        if (strlen($testWord) <= $maxLength) {
                            $tempText = $testWord;
                        } else {
                            if (!empty($tempText)) {
                                $lines[$currentLine] = $tempText;
                                $currentLine++;
                            }
                            $tempText = strlen($word) > $maxLength ? substr($word, 0, $maxLength) : $word;
                        }
                    }
                    
                    if (!empty($tempText) && $currentLine <= 2) {
                        $currentText = $tempText;
                    } else {
                        $currentText = '';
                    }
                } else {
                    $currentText = $part;
                }
            }
        }
        
        if (!empty($currentText) && $currentLine <= 2) {
            $lines[$currentLine] = $currentText;
        }
        
        return $lines;
    }

    /*Reverse Consignment Api Code*/

    public function indexReverse()
    {
        //Get all task
        $consignments = ReverseConsignment::paginate(15);
        // Return a collection of $task with pagination
        return $this->response->withPaginator($consignments, new ConsignmentTransformer());
    }

    public function showReverse($id)
    {
        //Get the task
        $consignment = ReverseConsignment::find($id);
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }
        // Return a single task
        return $this->response->withItem($consignment, new ConsignmentTransformer());
    }

    public function destroyReverse($id)
    {
        //Get the task
        $consignment = ReverseConsignment::find($id);
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }

        if ($consignment->delete()) {
            return $this->response->withItem($consignment, new ConsignmentTransformer());
        } else {
            return $this->response->errorInternalError('Could not delete a Consignment');
        }
    }

    public function storeReverse(Request $request)
    {
        if ($request->isMethod('put')) {
            //Get the task
            $consignment = ReverseConsignment::find($request->consignment_id);
            if (!$consignment) {
                return $this->response->errorNotFound('Consignment Not Found');
            }
        } else {

            if (isset($_REQUEST['api_key'])) {

                if ($request->input('api_key') == 'Kt4Tg0ncUnnSz2yAmm1P') {
                    $consignment = new ReverseConsignment;
                } else {
                    return $this->response->errorNotFound('Invalid API Key');
                }
            } else {

                return $this->response->errorNotFound('API Key Required');
            }
        }
        if (ReverseConsignment::where('customer_name', 'like', $request->input('customer_code'))->where('awb', 'like', $request->input('air_waybill_number'))->exists())
            return $this->response->errorNotFound('Duplicate Entry.');

        $awb = $request->input('air_waybill_number'); //die;
        $pincode = $request->input('pincode');
        if (isset($awb) && !empty($awb))
            $check_branch = BranchPincode::where('pincode', $pincode)->first();
        if (isset($check_branch)) {
            $check_branch = $check_branch->branch;
            if ($check_branch == '' || $check_branch == 'ODA')
                $check_branch = 'Other';
        } else {
            $check_branch = 'Other';
        }


        //$consignment->id = $request->input('consignment_id');
        $consignment->awb = $request->input('air_waybill_number');
        $consignment->data_received_date = \Carbon\Carbon::now()->toDateString();
        $consignment->order_number = $request->input('order_numberref_no.');
        $consignment->customer_name = $request->input('customer_code');
        $consignment->product = $request->input('product');
        $consignment->consignee = $request->input('consignee');
        $consignment->consignee_address = $request->input('consignee_address1') . '' . $request->input('consignee_address2') . ' ' . $request->input('consignee_address1');
        $consignment->destination_city = $request->input('destination_city');
        $consignment->pincode = $request->input('pincode');
        $consignment->state = $request->input('state');
        $consignment->mobile = $request->input('mobile') . ' / ' . $request->input('telephone');
        $consignment->item_description = $request->input('item_description');
        $consignment->pcs = $request->input('pieces');
        $consignment->collectable_value = $request->input('collectable_value');
        $consignment->declared_value = $request->input('declared_value');
        $consignment->actual_weight = $request->input('actual_weightg');
        $consignment->volumetric_weight = $request->input('volumetric_weightg');
        $consignment->length = $request->input('lengthcms');
        $consignment->breadth = $request->input('breadthcms');
        $consignment->height = $request->input('heightcms');
        $consignment->issue_category = $request->input('issue_category');
        $consignment->merchant_id = $request->input('merchant_id');
        $consignment->merchant_name = $request->input('merchant_name');
        $consignment->merchant_mobile = $request->input('merchant_mobile_no');
        $consignment->merchant_address = $request->input('merchant_address');
        $consignment->merchant_city = $request->input('merchant_city');
        $consignment->merchant_state = $request->input('merchant_state');
        $consignment->merchant_pincode = $request->input('merchant_pincode');
        $consignment->request_id = $request->input('reqid');
        $consignment->request_type = $request->input('requesttype');
        $consignment->reason_of_return = $request->input('reason_of_return');
        $consignment->sku = $request->input('sku');
        $consignment->brand = $request->input('brand');
        $consignment->category = $request->input('category');
        $consignment->size = $request->input('size');
        $consignment->color = $request->input('color');
        $consignment->paytm_code = $request->input('paytm_code');
        $consignment->serial_or_imei_no = $request->input('serialorimeino');
        $consignment->current_status = 'Soft Data Upload';
        $consignment->prev_status = '';
        $consignment->branch = $check_branch;
        $consignment->last_updated_on = \Carbon\Carbon::now()->toDateString();
        /*$consignment->created_at = \Carbon\Carbon::parse($request->input('shipment_datedd_mm_yyyy'));
        $consignment->updated_at = \Carbon\Carbon::parse($request->input('shipment_datedd_mm_yyyy'));*/


        if ($consignment->save()) {

            $insertedId = $consignment->id;


            ReverseConsignmentUpdate::create([
                'reverse_consignment_id' => $insertedId,
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'location' => 'New Delhi',
                // 'last_updated_by' => Auth::user()->username . ' - API',
                'current_status' => 'Soft Data Upload',
                'remarks' => '',
                'bag_code' => '',
                'drs_code' => ''

            ]);



            return $this->response->withItem($consignment, new ReverseConsignmentTransformer());
        } else {
            return $this->response->errorInternalError('Could not updated/created a consignment');
        }
    }

    public function cancelConsignment(Request $request)
    {
        //echo "<pre>"; print_r($_REQUEST); die;
        //return $request->customer_code;
        //return "faraz";
        //Get the task
        //return $this->response->$request->all();
        //return $request->awb;

        //DB::enableQueryLog();
        if (!isset($request->api_key) || $request->api_key == '') {
            return $this->response->errorNotFound('API Key Required');
        }

        $valid_keys = array('1mmENvHGJ1l5lxSRaqZp', '9PnpAtXeMdhyQTNKUzVp', 'c41c30a32ee11f6e514e', 'RFyon1NTJiqsIoNRL8Zr', 'sO2FKotKz1v17LfIZz7v', 'RqD5ZeJmJQGikXJSbukx', '1n7xJH1tsfg55J433X6H');

        if (!in_array(trim($request->api_key), $valid_keys)) {
            return $this->response->errorNotFound('Invalid API Key');
        }

        //return "found";

        if (!isset($request->customer_code) || $request->customer_code == '') {
            return $this->response->withError('Customer Code Field is compulsory.', 422);
        }

        $consignment = Consignment::where('awb', trim($request->awb))->where('customer_name', trim($request->customer_code))->first();
        //dd(DB::getQueryLog());
        //print_r($consignment->toArray());die('faraz');
        if (!$consignment) {
            return $this->response->errorNotFound('Consignment Not Found');
        }

        if ($consignment->current_status == \Config::get('constants.deliveryStatus3') && $consignment->remarks == 'Order Cancelled By Client') {
            return $this->response->withError('Shipment has already been cancelled.', 422);
        }

        if ($consignment->current_status == \Config::get('constants.baggingCreated') || $consignment->current_status == \Config::get('constants.inTransit') || $consignment->current_status == \Config::get('constants.baggingCreatedHub') || $consignment->current_status == \Config::get('constants.inTransitHub') || $consignment->current_status == \Config::get('constants.outScanbranch') || $consignment->current_status == \Config::get('constants.deliveryStatus1') || $consignment->current_status == \Config::get('constants.deliveryStatus2') || $consignment->current_status == \Config::get('constants.deliveryStatus4') || $consignment->current_status == \Config::get('constants.deliveryStatus5') || $consignment->current_status == \Config::get('constants.scheduledRto') || $consignment->current_status == \Config::get('constants.rtoProcess') || $consignment->current_status == \Config::get('constants.rtoInitiated') || $consignment->current_status == \Config::get('constants.rtoInitiatedbyBranch') || $consignment->current_status == \Config::get('constants.rtoIntransittoHub') || $consignment->current_status == \Config::get('constants.rtoVerifiedbyHub') || $consignment->current_status == \Config::get('constants.rtoCompletedbyHub') || $consignment->current_status == \Config::get('constants.rtoFinalstatus') || (trim($consignment->current_status) == \Config::get('constants.deliveryStatus3') && trim($consignment->remarks) == 'Order Cancelled By Client')) {
            if (trim($consignment->current_status) == \Config::get('constants.deliveryStatus3') && trim($consignment->remarks) == 'Order Cancelled By Client')
                return $this->response->withError('Shipment already cancelled.', 422);
            else
                return $this->response->withError('Shipment cannot be cancelled at this stage.', 422);
        } else {
            ConsignmentUpdate::create([
                'consignment_id' => $consignment->id,
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'location' => "Client Location",
                'last_updated_by' => trim($request->input('customer_code')) . " - API",
                'current_status' => \Config::get('constants.deliveryStatus3'),
                'remarks' => 'Order Cancelled By Client'

            ]);

            $consignment = Consignment::findorFail($consignment->id);
            $consignment->update([
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'last_updated_by' => trim($request->input('customer_code')) . " - API",
                'current_status' => \Config::get('constants.deliveryStatus3'),
                'prev_status' => $consignment->current_status,
                'remarks' => 'Order Cancelled By Client',
                're_attempt' => '0'
            ]);

            return $this->response->withItem($consignment, new ConsignmentUpdateTransformer());
        }
    }
    
    public function cancelOrder(Request $request)
    {
        // API Key Authentication (same as addOrder function)
        if (!isset($request->api_key) || $request->api_key == '') {
            return $this->response->errorNotFound('API Key Required');
        }

        if (!isset($request->customer_code) || $request->customer_code == '') {
            return $this->response->withError('Customer Code Field is compulsory.', 422);
        }

        // Authenticate using User table (same as addOrder)
        $cust_code = User::where('username', 'like', trim($request->customer_code))
                         ->where('api_key', trim($request->api_key))
                         ->where('is_active', 1)
                         ->where('is_searchable', 1)
                         ->first();

        if (!$cust_code) {
            $err = "Wrong Customer Code or API Key";
            return $this->response->errorInternalError($err);
        }

        if (!isset($request->awb) || $request->awb == '') {
            return $this->response->withError('AWB Field is compulsory.', 422);
        }

        // Find the order
        $order = Order::where('delivery_partner_awb', trim($request->awb))->where('customer_name', trim($request->customer_code))->first();

        if (!$order) {
            return $this->response->errorNotFound('Order Not Found');
        }

        // Check if already cancelled
        if ($order->mapped_status == 'Order Cancelled' && $order->remarks == 'Order Cancelled') {
            return $this->response->withError('Shipment has already been cancelled.', 422);
        }

        // Check if cancellation is allowed
        if (in_array($order->mapped_status, ['Out For Delivery', 'Pickup Cancelled', 'Delivered', 'Order Cancelled'])) {
            return $this->response->withError('Shipment cannot be cancelled at this stage.', 422);
        }

        // Special handling for Savana (Amazon cancellation)
        if (strtolower(trim($request->customer_code)) == 'savana' && strtolower(trim($order->delivery_partner)) == 'amazon shipping') {
            return $this->cancelAmazonOrder($request, $order);
        }

        // Regular cancellation for other clients
        OrderUpdate::create([
            'order_id' => $order->id,
            'location' => "Client Location",
            'last_updated_by' => trim($request->input('customer_code')) . " - API",
            'current_status' => 'Order Cancelled',
            'remarks' => 'Order Cancelled By Client'
        ]);

        $order->update([
            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
            'last_updated_by' => trim($request->input('customer_code')) . " - API",
            'mapped_status' => 'Order Cancelled',
            'current_status' => 'Order Cancelled',
            'remarks' => 'Order Cancelled By Client'
        ]);

        return $this->response->withItem($order, new OrderUpdateTransformer());
    }

    private function cancelAmazonOrder(Request $request, $order)
    {
        try {
            if (!$order->delivery_partner_awb) {
                return $this->response->withError('Amazon AWB not found for this order.', 422);
            }

            Log::info("Cancelling Amazon order without rate limiting", [
                'awb' => $order->delivery_partner_awb,
                'order_id' => $order->id
            ]);

            // Call Amazon cancellation API directly without rate limiting
            $result = $this->cancelAmazonShipmentDirect($order->delivery_partner_awb);
            
            $statusCode = $result['status_code'];
            $amazonResponse = $result['response'];

            // Log the Amazon API response
            Log::info("Amazon Cancellation API Response for AWB {$order->delivery_partner_awb}: Status {$statusCode}");

            if ($statusCode == 200) {
                // Check if response contains payload (successful cancellation)
                if (isset($amazonResponse['payload'])) {
                    // Update order in database - successful cancellation
                    OrderUpdate::create([
                        'order_id' => $order->id,
                        'location' => "Amazon Shipping",
                        'last_updated_by' => trim($request->input('customer_code')) . " - API",
                        'current_status' => 'Order Cancelled',
                        'remarks' => 'Order Cancelled'
                    ]);

                    $order->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => trim($request->input('customer_code')) . " - API",
                        'mapped_status' => 'Order Cancelled',
                        'current_status' => 'Order Cancelled',
                        'remarks' => 'Order Cancelled'
                    ]);

                    return response()->json([
                        'success' => true,
                        'message' => 'Order successfully cancelled with Amazon',
                        'awb' => $order->delivery_partner_awb,
                        'amazon_response' => $amazonResponse
                    ]);
                } else {
                    // 200 status but no payload - unexpected response
                    return response()->json([
                        'success' => false,
                        'message' => 'Unexpected Amazon API response format',
                        'awb' => $order->delivery_partner_awb,
                        'amazon_response' => $amazonResponse
                    ], 422);
                }
            } else {
                // Handle error responses (4xx, 5xx status codes)
                $errorMessage = 'Amazon cancellation failed';
                $errorDetails = '';

                // Parse Amazon error response
                if (isset($amazonResponse['errors']) && is_array($amazonResponse['errors'])) {
                    $errors = [];
                    foreach ($amazonResponse['errors'] as $error) {
                        $errorCode = $error['code'] ?? 'Unknown';
                        $errorMsg = $error['message'] ?? 'Unknown error';
                        $errorDetail = $error['details'] ?? '';

                        $errors[] = "Code: {$errorCode}, Message: {$errorMsg}" .
                                   ($errorDetail ? ", Details: {$errorDetail}" : '');
                    }
                    $errorDetails = implode('; ', $errors);
                    $errorMessage = 'Amazon cancellation failed: ' . $errorDetails;
                }

                return response()->json([
                    'success' => false,
                    'message' => $errorMessage,
                    'awb' => $order->delivery_partner_awb,
                    'amazon_response' => $amazonResponse,
                    'error_details' => $errorDetails
                ], $statusCode);
            }

        } catch (\Exception $e) {
            \Log::error("Amazon Cancellation API failed for AWB {$order->delivery_partner_awb}: " . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => 'Amazon cancellation API error: ' . $e->getMessage(),
                'awb' => $order->awb,
                'amazon_awb' => $order->delivery_partner_awb
            ], 500);
        }
    }

    private function getAmazonAccessToken()
    {
        return $this->getAmazonAccessTokenDirect();
    }

    /**
     * Cancel Amazon shipment directly without rate limiting
     */
    private function cancelAmazonShipmentDirect(string $shipmentId)
    {
        $client = new \GuzzleHttp\Client([
            'connect_timeout' => config('amazon.api_timeouts.connect_timeout', 10),
            'timeout' => config('amazon.api_timeouts.request_timeout', 30),
        ]);

        $accessToken = $this->getAmazonAccessTokenDirect();

        Log::info("Making direct Amazon Cancel Shipment API call (no rate limiting)", ['shipment_id' => $shipmentId]);

        $response = $client->put('https://sellingpartnerapi-eu.amazon.com/shipping/v2/shipments/' . $shipmentId . '/cancel', [
            'headers' => [
                'x-amz-access-token' => $accessToken,
                'x-amzn-shipping-business-id' => 'AmazonShipping_IN',
                'Content-Type' => 'application/json'
            ]
        ]);

        $statusCode = $response->getStatusCode();
        $responseBody = $response->getBody()->getContents();
        $amazonResponse = json_decode($responseBody, true);

        Log::info("Direct Amazon Cancel Shipment API response received", [
            'status_code' => $statusCode,
            'shipment_id' => $shipmentId
        ]);

        return [
            'status_code' => $statusCode,
            'response' => $amazonResponse
        ];
    }


    public function uploadconsignment(Request $request)
    {
        //echo "<pre>"; print_r($_REQUEST); die;

        if (isset($_REQUEST['api_key'])) {

            if ($request->input('api_key') == 'iJiwkoRwjhWH1Dve6QLX') {
                $consignment = new Consignment;
            } else {
                return $this->response->errorNotFound('Invalid API Key');
            }
        } else {

            return $this->response->errorNotFound('API Key Required');
        }

        /*if(Consignment::where('customer_name', 'like', $request->input('customer_code'))->where('awb', 'like', $request->input('awb'))->exists())
            return $this->response->errorNotFound('Duplicate Entry.');*/

        $validator = \Validator::make(
            $request->all(),

            [
                'awb' => 'bail|required|unique:consignments,awb'
            ],
            [
                'awb.unique' => 'Duplicate AWB.',
                'awb.required' => 'AWB is required.'
            ]

        );

        // then, if it fails, return the error messages in JSON format
        if ($validator->fails()) {
            return response()->json($validator->messages(), 200);
        }

        $awb = $request->input('awb'); //die;


        $res = CityCode::where('pincode', trim($request->input('consignee_pincode')))->first();
        if ($res)
            $cityCode = $res->city_code;
        else
            $cityCode = "NA";


        $pincode = $request->input('consignee_pincode');
        if (isset($awb) && !empty($awb))
            $check_branch = BranchPincode::select('branch')->where('pincode', $pincode)->first();


        if (isset($check_branch)) {
            $check_branch = trim($check_branch->branch);
            if ($check_branch == '' || $check_branch == 'ODA') {
                $check_branch = 'TBA';
            }
        } else {
            $check_branch = 'TBA';
        }

        $consignment->awb = $request->input('awb');
        $consignment->data_received_date = \Carbon\Carbon::now()->toDateString();
        $consignment->order_id = $request->input('shippers_reference_number');
        $consignment->customer_name = strtoupper(trim($request->input('customer_code')));
        $consignment->collectable_value = ($request->input('payment_mode') == "Prepaid") ? '0' : $request->input('cod_amount');
        $consignment->payment_mode = $request->input('payment_mode');
        $consignment->item_description = $request->input('content_description');
        $consignment->consignee = $request->input('consignee_name');
        $consignment->consignee_address = $request->input('consignee_address_line_1') . '' . $request->input('consignee_address_line_2') . ' ' . $request->input('consignee_address_line_3') . ' ' . $request->input('consignee_address_line_4');
        $consignment->destination_city = $request->input('consignee_city');
        $consignment->pincode = $request->input('consignee_pincode');
        $consignment->state = '';
        $consignment->mobile = $request->input('consignee_phone_number') . ' / ' . $request->input('consignee_mobile');
        $consignment->current_status = 'Soft Data Upload';
        $consignment->prev_status = '';
        $consignment->prev_sub_status = '';
        $consignment->last_updated_on = \Carbon\Carbon::now()->toDateString();
        $consignment->last_updated_by = $request->input('customer_code') . ' - API';
        $consignment->pcs = $request->input('piece');
        $consignment->weight = $request->input('box_weightkgs');
        $consignment->price = $request->input('declared_value');
        $consignment->branch = $check_branch;
        //die("faraz");
        if ($consignment->save()) {

            $insertedId = $consignment->id;
            ConsignmentUpdate::create([
                'consignment_id' => $insertedId,
                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                'location' => 'New Delhi',
                'last_updated_by' => $request->input('customer_code') . ' - API',
                'current_status' => 'Soft Data Upload',
                'remarks' => '',
                'bag_code' => '',
                'drs_code' => ''
            ]);

            $allDatas = [$consignment, $cityCode];
            //print_r($allDatas);die;
            return $this->response->withItem($allDatas, new Consignment1MGTransformer());
        } else {
            return $this->response->errorInternalError('Could not update/create the consignment');
        }
    }


    public function uploadConsignmentsClient(Request $request)
    {
        $data = $request->all();
        $failed = $success = $dataToPush = array();

        if (!isset($data['api_key']))
            return $this->response->errorNotFound('API Key Required.');

        if (trim($data['api_key']) != '6R13bYPzfBaVbQbtgvSm')
            return $this->response->errorUnauthorized('Invalid API Key.');

        if (!isset($data['customer_code']))
            return $this->response->errorNotFound('Customer Code Required.');

        if (isset($data['data']) && !empty($data['data'])) {
            $i = 0;
            $destinationPath = storage_path() . "/app/PUSH/";
            $filePath = $destinationPath . "countAwb" . $data['customer_code'] . ".txt";
            if (!is_dir($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            if (!File::exists($filePath)) {
                File::put($filePath, '0');
                $awbSeries = File::get($filePath);
            } else {
                $awbSeries = File::get($filePath);
            }

            foreach ($data['data'] as $value) {
                $errorFlag = 0;
                $i = $i + 1;
                if (array_key_exists("order_id", $value) && $value['order_id'] != '') {
                    $arr_key = trim($value['order_id']);
                    if (array_key_exists("order_description", $value)) {
                        if ($value['order_description'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field order_description cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['order_description']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field order_description exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field order_description is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("consignee_name", $value)) {
                        if ($value['consignee_name'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field consignee_name cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['consignee_name']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field consignee_name exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field consignee_name is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("consignee_address", $value)) {
                        if ($value['consignee_address'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field consignee_address cannot be left empty.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field consignee_address is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_city", $value)) {
                        if ($value['destination_city'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_city cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['destination_city']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_city exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_city is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_state", $value)) {
                        if ($value['destination_state'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_state cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['destination_state']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_state exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_state is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_pincode", $value)) {
                        if ($value['destination_pincode'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_pincode cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['destination_pincode']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_pincode exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_pincode is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_pincode", $value)) {
                        if ($value['destination_pincode'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_pincode cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen(trim($value['destination_pincode'])) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_pincode exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!ctype_digit(trim($value['destination_pincode']))) {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_pincode must contain numbers only.";
                            $errorFlag = 1;
                        }

                        $checkPincode = ServiceablePincode::where('pincode', trim($value['destination_pincode']))->first();
                        if (!isset($checkPincode)) {
                            $failed[$arr_key]['Error_Message'][] = "Given pincode in destination_pincode field is not serviceable.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_pincode is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("contact_no", $value)) {
                        if ($value['contact_no'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field contact_no cannot be left empty.";
                            $errorFlag = 1;
                        } elseif (!preg_match('/^[0-9]{10}+$/', trim($value['contact_no']))) {
                            $failed[$arr_key]['Error_Message'][] = "10 digits number is required for field contact_no. No country code is required.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field contact_no is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("alternate_contact_no", $value)) {
                        if (trim($value['alternate_contact_no']) != '') {
                            if (!preg_match('/^[0-9]{10}+$/', trim($value['alternate_contact_no']))) {
                                $failed[$arr_key]['Error_Message'][] = "10 digits number is required for field alternate_contact_no. No country code is required.";
                                $errorFlag = 1;
                            }
                        }
                    }

                    if (array_key_exists("payment_mode", $value)) {
                        if ($value['payment_mode'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field payment_mode cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['payment_mode']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field payment_mode exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (trim($value['payment_mode']) != "Prepaid") {
                            if (trim($value['payment_mode']) != "COD") {
                                $failed[$arr_key]['Error_Message'][] = "Field payment_mode must contain Prepaid or COD.";
                                $errorFlag = 1;
                            }
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field payment_mode is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("collectable_value", $value)) {
                        if ($value['collectable_value'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field collectable_value cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['collectable_value']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field collectable_value exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['collectable_value'])) && !ctype_digit(trim($value['collectable_value'])) || trim($value['collectable_value']) <= '0') {
                            $failed[$arr_key]['Error_Message'][] = "Field collectable_value must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field collectable_value is missing.";
                        $errorFlag = 1;
                    }


                    if (array_key_exists("declared_value", $value)) {
                        if ($value['declared_value'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field declared_value cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['declared_value']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field declared_value exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['declared_value'])) && !ctype_digit(trim($value['declared_value']))) {
                            $failed[$arr_key]['Error_Message'][] = "Field declared_value must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field declared_value is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("quantity", $value)) {
                        if ($value['quantity'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field quantity cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['quantity']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field quantity exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['quantity'])) && !ctype_digit(trim($value['quantity'])) || trim($value['quantity']) <= '0') {
                            $failed[$arr_key]['Error_Message'][] = "Field quantity must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field quantity is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("weight", $value)) {
                        if ($value['weight'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field weight cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['weight']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field weight exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['weight'])) && !ctype_digit(trim($value['weight'])) || trim($value['weight']) <= '0') {
                            $failed[$arr_key]['Error_Message'][] = "Field weight must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field weight is missing.";
                        $errorFlag = 1;
                    }

                    //return $failed;
                } else {
                    $arr_key = (isset($value['consignee_name']) && $value['consignee_name'] != '') ? 'consignee_name= ' . trim($value['consignee_name']) : 'No. ' . $i;
                    $failed[$arr_key]['Error_Message'] = "Order ID not set or left empty.";
                    $errorFlag = 1;

                    //return $failed;
                }

                if ($errorFlag != 1) {
                    $awbSeries = $awbSeries + 1;
                    if ($value['payment_mode'] == 'Prepaid')
                        $awb = $data['customer_code'] . 'ASNMP' . $awbSeries;
                    else
                        $awb = $data['customer_code'] . 'ASNMC' . $awbSeries;

                    $value['awb_no'] = $awb;
                    $dataToPush[] = $value;
                    $success[] = ['awb_no' => $value['awb_no'], 'order_id' => $value['order_id']];
                    //$success['order_id'][]=$value['order_id'];
                    //$success[]=$success; 
                }
            }
        } else {
            return $this->response->errorNotFound('No data found');
        }

        File::put($filePath, $awbSeries);
        $responseApi = array();

        if (!empty($success))
            $responseApi['success'] = $success;

        if (!empty($failed))
            $responseApi['failed'] = $failed;

        $dataToPush = json_encode($dataToPush);
        $file = time() . '_file.json';
        $destinationPath = storage_path() . "/app/PUSH/json/";
        if (!is_dir($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }
        File::put($destinationPath . $file, $dataToPush);

        return $this->response->withItem($responseApi, new ConsignmentClubFactoryTransformer());
    }

    public function getServiceablePincode(Request $request)
    {
        //return $request->pincode;
        $checkPincode = ServiceablePincode::where('pincode', trim($request->pincode))->where('is_active', 1)->first();

        if (!$checkPincode) {
            return $this->response->errorNotFound('Pincode Not Serviceable.');
        }
        // Return a single task
        return $this->response->withItem($checkPincode, new PincodeTransformer());
    }

    public function uploadConsignmentsClubFactory(Request $request)
    {
        //var_dump($request->all());die;
        if (isset($request->api_key) && $request->api_key != '') {
            if ($request->api_key != "6R13bYPzfBaVbQbtgvSm")
                return $this->response->errorNotFound('Incorrect API Key.');
        } else
            return $this->response->errorNotFound('API Key Required.');

        if (count($request->shipments) > 50)
            return $this->response->errorUnprocessable('Maximum shipment limit exceeded.');

        //echo "<pre>"; print_r($request->shipments); die;
        $data = $request->all();
        $failed = $success = $dataToPush = array();

        if (isset($data['shipments']) && !empty($data['shipments'])) {
            $i = 0;
            $destinationPath = storage_path() . "/app/ClubFactory/";
            $filePath = $destinationPath . "countAwbClubFactory.txt";
            if (!is_dir($destinationPath)) {
                mkdir($destinationPath, 0777, true);
            }

            if (!File::exists($filePath)) {
                File::put($filePath, '0');
                $awbSeries = File::get($filePath);
            } else {
                $awbSeries = File::get($filePath);
            }

            foreach ($data['shipments'] as $value) {

                echo "<pre>";
                print_r($value);
                //echo $value['goods'][0]['product_description'];die;
                $errorFlag = 0;
                $i = $i + 1;
                if (array_key_exists("awb", $value) && $value['awb'] != '') {

                    $arr_key = trim($value['awb']);
                    echo $arr_key;
                    die("faraz");
                    if (array_key_exists("order_description", $value)) {
                        if ($value['order_description'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field order_description cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['order_description']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field order_description exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field awb cannot be left empty.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("consignee_name", $value)) {
                        if ($value['consignee_name'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field consignee_name cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['consignee_name']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field consignee_name exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field consignee_name is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("consignee_address", $value)) {
                        if ($value['consignee_address'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field consignee_address cannot be left empty.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field consignee_address is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_city", $value)) {
                        if ($value['destination_city'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_city cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['destination_city']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_city exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_city is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_state", $value)) {
                        if ($value['destination_state'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_state cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['destination_state']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_state exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_state is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_pincode", $value)) {
                        if ($value['destination_pincode'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_pincode cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['destination_pincode']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_pincode exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_pincode is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("destination_pincode", $value)) {
                        if ($value['destination_pincode'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_pincode cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen(trim($value['destination_pincode'])) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field destination_pincode exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!ctype_digit(trim($value['destination_pincode']))) {
                            $failed[$arr_key]['Error_Message'][] = "Field destination_pincode must contain numbers only.";
                            $errorFlag = 1;
                        }

                        $checkPincode = ServiceablePincode::where('pincode', trim($value['destination_pincode']))->first();
                        if (!isset($checkPincode)) {
                            $failed[$arr_key]['Error_Message'][] = "Given pincode in destination_pincode field is not serviceable.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field destination_pincode is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("contact_no", $value)) {
                        if ($value['contact_no'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field contact_no cannot be left empty.";
                            $errorFlag = 1;
                        } elseif (!preg_match('/^[0-9]{10}+$/', trim($value['contact_no']))) {
                            $failed[$arr_key]['Error_Message'][] = "10 digits number is required for field contact_no. No country code is required.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field contact_no is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("alternate_contact_no", $value)) {
                        if (trim($value['alternate_contact_no']) != '') {
                            if (!preg_match('/^[0-9]{10}+$/', trim($value['alternate_contact_no']))) {
                                $failed[$arr_key]['Error_Message'][] = "10 digits number is required for field alternate_contact_no. No country code is required.";
                                $errorFlag = 1;
                            }
                        }
                    }

                    if (array_key_exists("payment_mode", $value)) {
                        if ($value['payment_mode'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field payment_mode cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['payment_mode']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field payment_mode exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (trim($value['payment_mode']) != "Prepaid") {
                            if (trim($value['payment_mode']) != "COD") {
                                $failed[$arr_key]['Error_Message'][] = "Field payment_mode must contain Prepaid or COD.";
                                $errorFlag = 1;
                            }
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field payment_mode is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("collectable_value", $value)) {
                        if ($value['collectable_value'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field collectable_value cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['collectable_value']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field collectable_value exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['collectable_value'])) && !ctype_digit(trim($value['collectable_value'])) || trim($value['collectable_value']) <= '0') {
                            $failed[$arr_key]['Error_Message'][] = "Field collectable_value must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field collectable_value is missing.";
                        $errorFlag = 1;
                    }


                    if (array_key_exists("declared_value", $value)) {
                        if ($value['declared_value'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field declared_value cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['declared_value']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field declared_value exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['declared_value'])) && !ctype_digit(trim($value['declared_value']))) {
                            $failed[$arr_key]['Error_Message'][] = "Field declared_value must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field declared_value is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("quantity", $value)) {
                        if ($value['quantity'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field quantity cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['quantity']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field quantity exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['quantity'])) && !ctype_digit(trim($value['quantity'])) || trim($value['quantity']) <= '0') {
                            $failed[$arr_key]['Error_Message'][] = "Field quantity must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field quantity is missing.";
                        $errorFlag = 1;
                    }

                    if (array_key_exists("weight", $value)) {
                        if ($value['weight'] == '') {
                            $failed[$arr_key]['Error_Message'][] = "Field weight cannot be left empty.";
                            $errorFlag = 1;
                        }

                        if (strlen($value['weight']) > 191) {
                            $failed[$arr_key]['Error_Message'][] = "Max allowed length for field weight exceeded. It should be less than 191 characters.";
                            $errorFlag = 1;
                        }

                        if (!is_numeric(trim($value['weight'])) && !ctype_digit(trim($value['weight'])) || trim($value['weight']) <= '0') {
                            $failed[$arr_key]['Error_Message'][] = "Field weight must contain positive numbers only.";
                            $errorFlag = 1;
                        }
                    } else {
                        $failed[$arr_key]['Error_Message'][] = "Field weight is missing.";
                        $errorFlag = 1;
                    }

                    //return $failed;
                } // if(array_key_exists("awb",$value) && $value['awb'] != '') ends here.
                else {
                    $arr_key = (isset($value['consignee_info']['consignee_name']) && $value['consignee_info']['consignee_name'] != '') ? 'consignee_name= ' . trim($value['consignee_info']['consignee_name']) : 'No. ' . $i;
                    //echo $arr_key; die;
                    $failed[$arr_key]['Error_Message'] = "AWB not set or left empty.";
                    $errorFlag = 1;

                    //return $failed;
                }
                //return $failed;
                if ($errorFlag != 1) {
                    $awbSeries = $awbSeries + 1;
                    if ($value['payment_mode'] == 'Prepaid')
                        $awb = $data['customer_code'] . 'SXMP' . $awbSeries;
                    else
                        $awb = $data['customer_code'] . 'SXMC' . $awbSeries;

                    $value['awb_no'] = $awb;
                    $dataToPush[] = $value;
                    $success[] = ['awb_no' => $value['awb_no'], 'order_id' => $value['order_id']];
                    //$success['order_id'][]=$value['order_id'];
                    //$success[]=$success; 
                }
            } // foreach ($data['shipments'] as $value) ends here.
        } // if(isset($data['shipments']) && !empty($data['shipments'])) ends here.
        else {
            return $this->response->errorNotFound('No data found');
        }

        File::put($filePath, $awbSeries);
        $responseApi = array();

        if (!empty($success))
            $responseApi['success'] = $success;

        if (!empty($failed))
            $responseApi['failed'] = $failed;

        $dataToPush = json_encode($dataToPush);
        $file = time() . '_file.json';
        $destinationPath = storage_path() . "/app/ClubFactory/json/";
        if (!is_dir($destinationPath)) {
            mkdir($destinationPath, 0777, true);
        }
        File::put($destinationPath . $file, $dataToPush);

        return $this->response->withItem($responseApi, new ConsignmentClubFactoryTransformer());
    } // public function uploadConsignmentsClubFactory(Request $request) ends here.

    public function setConsVolWeight(Request $request)
    {
        $data = $request->all();

        if (!isset($data['api_key']))
            return response()->json(['successful' => 'false', 'message' => 'API Key Required', 'errors' => ['API Key Required']]);

        if (trim($data['api_key']) != 'D53KTaAky8IQzdwDVhOy')
            return response()->json(['successful' => 'false', 'message' => 'Invalid API Key', 'errors' => ['Invalid API Key']]);

        if (!isset($data['awb']) || trim($data['awb']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field awb is required', 'errors' => ['Field awb is required']]);

        if (!isset($data['length']) || trim($data['length']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field length is required', 'errors' => ['Field length is required']]);

        if (!isset($data['height']) || trim($data['height']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field height is required', 'errors' => ['Field height is required']]);

        if (!isset($data['Width']) || trim($data['Width']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field Width is required', 'errors' => ['Field Width is required']]);

        if (!isset($data['weight']) || trim($data['weight']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field weight is required', 'errors' => ['Field weight is required']]);

        if (!isset($data['deviceId']) || trim($data['deviceId']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field deviceId is required', 'errors' => ['Field deviceId is required']]);

        if (!isset($data['Date']) || trim($data['Date']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field Date is required', 'errors' => ['Field Date is required']]);

        if (!isset($data['Time']) || trim($data['Time']) == '')
            return response()->json(['successful' => 'false', 'message' => 'Field Time is required', 'errors' => ['Field Time is required']]);
        //return "faraz";
        $consignment = Consignment::select('id', 'awb')->where('awb', trim($data['awb']))->orderBy('updated_at', 'desc')->first();
        if (!$consignment) {
            return response()->json(['successful' => 'false', 'message' => 'Consignment Not Found', 'errors' => ['Consignment Not Found']]);
        }

        //$consignment = Consignment::findorFail($id);
        $lwh = trim($data['length']) . 'X' . trim($data['Width']) . 'X' . trim($data['height']);
        $consignment->updateUntouched(
            [
                'lwh' => $lwh,
                'vol_weight' => trim($data['weight']),
            ]
        );

        return response()->json(['successful' => 'true', 'message' => null, 'errors' => []]);
    }

    public function updateNdrClient(Request $request)
    {
        if (!isset($request->api_key) || $request->api_key == '') {
            return $this->response->errorNotFound('API Key Required');
        }

        $valid_keys = array('RFyon1NTJiqsIoNRL8Zr');

        if (!in_array(trim($request->api_key), $valid_keys)) {
            return $this->response->errorNotFound('Invalid API Key');
        }

        if (!isset($request->customer_code) || $request->customer_code == '') {
            return $this->response->withError('Customer Code Field is compulsory.', 422);
        }

        $consignment = Consignment::select('id', 'awb', 'current_status', 'remarks', 'last_updated_by', 'branch', 'drs_code', 'bag_code')->where('awb', trim($request->awb))->where('customer_name', trim($request->customer_code))->first();

        if (!$consignment) {
            return $this->response->errorNotFound('Shipment Not Found.');
        }

        if ($consignment->current_status == \Config::get('constants.outScanbranch') && $consignment->remarks == 'OFD Reinitiated By Client Due To Fake Remarks') {
            return $this->response->withError('NDR already updated by client for this shipment.', 422);
        }

        if ($consignment->current_status != \Config::get('constants.deliveryStatus3')) {
            return $this->response->withError('Shipment cannot be updated at this stage.', 422);
        }

        if ($consignment->current_status == \Config::get('constants.deliveryStatus3') && $consignment->remarks == 'Order Cancelled By Client') {
            return $this->response->withError('Shipment has already been cancelled by client.', 422);
        }
        $fake_remarks_by = trim($consignment->last_updated_by);
        $branch = trim($consignment->branch);
        $drs_code = trim($consignment->drs_code);
        $bag_code = trim($consignment->bag_code);

        ConsignmentUpdate::create([
            'consignment_id' => $consignment->id,
            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
            'location' => "Client Location",
            'last_updated_by' => trim($request->input('customer_code')) . " - NDR API",
            'current_status' => \Config::get('constants.outScanbranch'),
            'drs_code' => $drs_code,
            'bag_code' => $bag_code,
            'remarks' => 'OFD Reinitiated By Client Due To Fake Remarks'
        ]);

        $consignment = Consignment::findorFail($consignment->id);
        $consignment->update([
            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
            'last_updated_by' => trim($request->input('customer_code')) . " - NDR API",
            'current_status' => \Config::get('constants.outScanbranch'),
            'prev_status' => $consignment->current_status,
            'remarks' => 'OFD Reinitiated By Client Due To Fake Remarks'
        ]);

        NdrClientUpdate::create([
            'consignment_id' => $consignment->id,
            'client_name' => trim($request->input('customer_code')),
            'fake_remarks_by' => $fake_remarks_by,
            'branch' => $branch,
            'drs_code' => $drs_code
        ]);

        return $this->response->withItem($consignment, new NdrClientUpdateTransformer());
    }

    public function addMultipleConsignmentPackets(Request $request)
    {
        // echo "<pre>"; print_r($_REQUEST); die;
        $validator = \Validator::make(
            $request->all(),

            [
                'shippers_reference_number' => 'bail|required|unique:consignments,order_id',
            ],
            [
                'shippers_reference_number.required' => 'Order id is required.',
                'shippers_reference_number.unique' => 'Order id has already been taken.'
            ]

        );

        if ($validator->fails()) {
            return response()->json($validator->messages(), 200);
        }

        if (!isset($request->no_of_box) || $request->no_of_box == '' || $request->no_of_box == '0') {
            return $this->response->errorNotFound('No of box is Required Field and shouold be grater than 0');
        }

        if (trim($request->input('api_key')) == 'c41c30a32ee11f6e514e' || trim($request->input('api_key')) == 'Ke39sqMoK9Fhk2jwi5Id') {
            if (!isset($request->vol_weight) || $request->vol_weight == '')
                return $this->response->errorNotFound('Volumetric Weight is required.');
            else
                $vol_wt = trim($request->vol_weight);
        }
        if (!isset($request->customer_code) || $request->customer_code == '') {
            return $this->response->errorNotFound('Customer Code is required.');
        }

        $pymt_mode = strtolower(trim($request->input('payment_mode')));

        if ($pymt_mode !== 'cod') {
            if ($pymt_mode !== 'prepaid') {
                $err = "Payment mode is require field and it should Prepaid or COD only";
                return $this->response->errorInternalError($err);
            }
        }

        if (strtolower(trim($request->customer_code)) == 'nmbs' || strtolower(trim($request->customer_code)) == '1mghs' || strtolower(trim($request->customer_code)) == 'shcs' || strtolower(trim($request->customer_code)) == 'pckr' || strtolower(trim($request->customer_code)) == 'nyka' || strtolower(trim($request->customer_code)) == 'itl' || strtolower(trim($request->customer_code)) == 'miko' || strtolower(trim($request->customer_code)) == 'intgs' || strtolower(trim($request->customer_code)) == 'grwsle' || strtolower(trim($request->customer_code)) == 'tgf' || strtolower(trim($request->customer_code)) == 'nykaa-d' || strtolower(trim($request->customer_code)) == 'nykaafashion') {
            if (!isset($request->pickup_location_name) || $request->pickup_location_name == '') {
                return $this->response->errorNotFound('Pickup Location Name is required.');
            }

            if (!isset($request->pickup_location_address) || $request->pickup_location_address == '') {
                return $this->response->errorNotFound('Pickup Location Address is required.');
            }

            if (!isset($request->pickup_location_contact_number) || $request->pickup_location_contact_number == '') {
                return $this->response->errorNotFound('Pickup Location Contact Number is required.');
            }

            if (!isset($request->pickup_location_city) || $request->pickup_location_city == '') {
                return $this->response->errorNotFound('Pickup Location City is required.');
            }

            if (!isset($request->pickup_location_pincode) || $request->pickup_location_pincode == '') {
                return $this->response->errorNotFound('Pickup Location Pincode is required.');
            }
        }

        if (trim($request->input('payment_mode')) == 'COD' && trim($request->input('cod_amount')) <= 0 || trim($request->input('payment_mode')) == 'COD' && trim($request->input('cod_amount')) == null || trim($request->input('payment_mode')) == 'COD' && trim($request->input('cod_amount')) == '') {
            $err = "COD amount field cannot be blank or 0";
            return $this->response->errorInternalError($err);
        } elseif (trim($request->input('box_weightkgs')) <= 0 || trim($request->input('box_weightkgs')) == '' || trim($request->input('box_weightkgs')) == null) {
            $err = "box_weightkgs field cannot be blank or 0";
            return $this->response->errorInternalError($err);
        }
        if (trim($request->input('consignee_name')) == null || trim($request->input('consignee_name')) == '') {
            $err = "Consignee field cannot be blank.";
            return $this->response->errorInternalError($err);
        }
        if ($request->input('consignee_address_line_1') == null || $request->input('consignee_address_line_1') == '') {
            $err = "Consignee Address cannot be blank.";
            return $this->response->errorInternalError($err);
        }

        if ($request->input('consignee_pincode') == '' || $request->input('consignee_pincode') == null) {
            return $this->response->errorNotFound('Pincode is required field.');
        }

        if ($request->input('consignee_phone_number') == '' || $request->input('consignee_phone_number') == null) {
            return $this->response->errorNotFound('Consignee Phone Number is required field.');
        }
        if ($request->input('consignee_mobile') == '' || $request->input('consignee_mobile') == null) {
            return $this->response->errorNotFound('Consignee Mobile is required field.');
        }
        if ($request->input('consignee_city') == '' || $request->input('consignee_city') == null) {
            return $this->response->errorNotFound('Consignee Mobile is required field.');
        }

        $pincode = trim($request->input('consignee_pincode'));

        if (isset($pincode) && !empty($pincode)) {
            $check_branch = BranchPincode::where('pincode', $pincode)->first();
        }
        if (isset($check_branch)) {
            $check_branch = trim($check_branch->branch);
            if ($check_branch == '' || $check_branch == 'ODA') {
                $check_branch = 'TBA';
            }
        } else {
            $check_branch = 'TBA';
        }



        $success = array();
        $failure = array();


        for ($i = 1; $i <= $request->no_of_box; $i++) {

            if (isset($_REQUEST['api_key']) && $_REQUEST['api_key'] != '') {
                if (trim($request->input('api_key')) == 'qT1FwV1wUeDtUz6uzCkl' || trim($request->input('api_key')) == 'c41c30a32ee11f6e514e' || trim($request->input('api_key')) == '1mmENvHGJ1l5lxSRaqZp' || trim($request->input('api_key')) == '9PnpAtXeMdhyQTNKUzVp' || trim($request->input('api_key')) == 'Ke39sqMoK9Fhk2jwi5Id' || trim($request->input('api_key')) == 'RFyon1NTJiqsIoNRL8Zr' || trim($request->input('api_key')) == 'wxZpfKhKwDwuIykMHC7V' || trim($request->input('api_key')) == 'tneWnnRMAKLNC9DPZA0j' || trim($request->input('api_key')) == '6R13bYPzfBaVbQbtgvSm' || trim($request->input('api_key')) == 'sO2FKotKz1v17LfIZz7v' || trim($request->input('api_key')) == 'RqD5ZeJmJQGikXJSbukx' || trim($request->input('api_key')) == 'qJxVfw5ZRT3PGhpwmGIQ' || trim($request->input('api_key')) == 'DxPsJWnZidMPHmsfZuyV' || trim($request->input('api_key')) == '9Msnc8WF6v7xpVvfIuPI' || trim($request->input('api_key')) == 'Gu49dh4Gwri87xEk7Hw0' || trim($request->input('api_key')) == 'spYonAOpRiQNXSforOut') {
                    $consignment = new Consignment;
                } else {
                    return $this->response->errorNotFound('Invalid API Key');
                }
            } else {
                return $this->response->errorNotFound('API Key Required');
            }

            $consignment->pickup_location_name = trim($request->input('pickup_location_name'));
            $consignment->pickup_location_contact_number = trim($request->input('pickup_location_contact_number'));
            $consignment->pickup_location_address = trim($request->input('pickup_location_address'));
            $consignment->pickup_location_city = trim($request->input('pickup_location_city'));
            $consignment->pickup_location_pincode = trim($request->input('pickup_location_pincode'));


            $consignment->consignee = trim($request->input('consignee_name'));
            $consignment->consignee_address = $request->input('consignee_address_line_1') . '' . $request->input('consignee_address_line_2') . ' ' . $request->input('consignee_address_line_3') . ' ' . $request->input('consignee_address_line_4');


            $currAwb = DB::table('awb_series')->where('customer_name', trim($request->customer_code))->first();
            if (!empty($currAwb)) {
                if ($i == 1) {
                    $temp0 = sprintf("%06d", $currAwb->awb + 1);
                }
                $temp = sprintf("%06d", $currAwb->awb + 1);
                if (strtolower(trim($request->input('payment_mode'))) == 'cod') {
                    $consignment->awb = 'NYKAADMC' . $temp0 . "-$i";
                } elseif (strtolower(trim($request->input('payment_mode'))) == 'prepaid') {
                    $consignment->awb = 'NYKAADMP' . $temp0 . "-$i";
                }
            }



            $consignment->data_received_date = \Carbon\Carbon::now()->toDateString();
            $consignment->order_id = trim($request->input('shippers_reference_number'));
            $consignment->customer_name = strtoupper(trim($request->input('customer_code')));
            $consignment->collectable_value = (strtolower(trim($request->input('payment_mode'))) == "prepaid") ? '0' : trim($request->input('cod_amount'));
            $consignment->payment_mode = (strtolower(trim($request->input('payment_mode'))) == "prepaid") ? 'Prepaid' : 'COD';
            $consignment->item_description = trim($request->input('content_description'));


            $consignment->destination_city = trim($request->input('consignee_city'));
            $consignment->pincode = trim($request->input('consignee_pincode'));
            $consignment->state = '';
            $consignment->mobile = trim($request->input('consignee_phone_number')) . ' / ' . trim($request->input('consignee_mobile'));
            $consignment->current_status = 'Soft Data Upload';
            $consignment->prev_status = '';
            $consignment->prev_sub_status = '';
            $consignment->last_updated_on = \Carbon\Carbon::now()->toDateString();
            $consignment->last_updated_by = trim($request->input('customer_code')) . ' - API';
            $consignment->pcs = trim($request->input('piece'));
            $consignment->weight = trim($request->input('box_weightkgs'));
            $consignment->price = trim($request->input('declared_value'));
            $consignment->branch = $check_branch;
            $consignment->client_vol_weight = isset($vol_wt) ? $vol_wt : null;

            if (strtolower($request->payment_mode) == 'cod') {
                if ($i == 1) {
                    $consignment->collectable_value = trim($request->input('cod_amount'));
                } else {
                    $consignment->collectable_value = '0.1';
                }
            }

            if ($consignment->save()) {
                $insertedId = $consignment->id;

                ConsignmentUpdate::create([
                    'consignment_id' => $insertedId,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => $request->input('customer_code') . ' - Location',
                    'last_updated_by' => $request->input('customer_code') . ' - API',
                    'current_status' => 'Soft Data Upload',
                    'remarks' => '',
                    'bag_code' => '',
                    'drs_code' => ''

                ]);

                $success[] = $consignment;

                DB::table('awb_series')
                    ->where('customer_name', $request->customer_code)
                    ->update(array('awb' => $temp0));
            } else {
                $failure[] = array('order_id' => $consignment->order_id, 'message' => 'Something is wrong with creating order.');
            }
        }

        if (isset($success)) {
            foreach ($success as $key => $temp) {
                if ($key == 0) {
                    $temp["is_primary"] = "true";
                } else {
                    $temp["is_primary"] = "false";
                }
                unset($temp["id"]);
            }
        }

        if (isset($failure)) {
            $failure = array_map("unserialize", array_unique(array_map("serialize", $failure)));
        }

        return response()->json(['success' => $success, 'failure' => $failure]);
    }

    public function trackMultipleConsignmentPackets(Request $request)
    {

        if ($request->awb == '') {
            return response(array('error' => 'true', 'success' => 'false', 'messege' => 'awb is require field', 'data' => []));
        }
        if ($request->api_key == '') {
            return response(array('error' => 'true', 'success' => 'false', 'messege' => 'api key is require field', 'data' => []));
        }
        if (trim($request->api_key) != 'Gu49dh4Gwri87xEk7Hw0') {
            return response(array('error' => 'true', 'success' => 'false', 'messege' => 'invalid api key', 'data' => []));
        }

        $awb = $request->awb;

        $awb = substr($awb, 0, -2);

        $consignments = DB::table('consignments')->select('id', 'awb', 'order_id', 'data_received_date', 'pickup_location_name', 'pickup_location_contact_number', 'pickup_location_address', 'pickup_location_city', 'pickup_location_pincode', 'pcs', 'customer_name', 'collectable_value', 'price', 'payment_mode', 'item_description', 'consignee', 'consignee_address', 'destination_city', 'pincode', 'current_status', 'remarks', 'no_of_attempts', 'last_updated_on', 'last_updated_by', 'branch', 'delivered_date_time', 'pickup_date', 'inscan_date', 'rto_date', 'created_at', 'updated_at')->where('awb', 'like', $awb . '%')->get()->toArray();

        $myConsignments = array();
        if (!empty($consignments)) {
            foreach ($consignments as $key => $cons) {
                ($cons->remarks == null) ? $cons->remarks = '' : $cons->remarks;
                ($cons->delivered_date_time == null) ? $cons->delivered_date_time = '' : $cons->delivered_date_time;
                ($cons->pickup_date == null) ? $cons->pickup_date = '' : $cons->pickup_date;
                ($cons->inscan_date == null) ? $cons->inscan_date = '' : $cons->inscan_date;
                ($cons->rto_date == null) ? $cons->rto_date = '' : $cons->rto_date;

                $updates = DB::table('consignment_updates')->select('last_updated_on', 'location', 'last_updated_by', 'current_status', 'remarks', 'created_at', 'updated_at')->where('consignment_id', $cons->id)->get();
                $myConsignments[] = array('shipment' => $cons, 'history' => $updates);
                unset($cons->id);
            }
            return response(array('error' => 'false', 'success' => 'true', 'messege' => 'data fetched successfully', 'data' => $myConsignments));
        } else {
            return response(array('error' => 'true', 'success' => 'false', 'messege' => 'no order associated with this awb', 'data' => []));
        }
    }

    public function doPickup(Request $request)
    {
        //return $request->all();

        if (!isset($request->api_key) || $request->api_key == '') {
            return $this->response->errorNotFound('API Key Required');
        }

        $valid_keys = array('RFyon1NTJiqsIoNRL8Zr');

        if (!in_array(trim($request->api_key), $valid_keys)) {
            return $this->response->errorNotFound('Invalid API Key');
        }

        if (!isset($request->awb) || $request->awb == '') {
            return $this->response->withError('AWB Field is compulsory.', 422);
        }

        if (!isset($request->c_code) || $request->c_code == '') {
            return $this->response->withError('Customer Code Field is compulsory.', 422);
        }

        $shipment = ReadyToPickup::select('id', 'awb')->where('awb', trim($request->awb))->first();

        if ($shipment) {
            return $this->response->errorNotFound('Already Marked For Pickup');
        }

        $consignment = Consignment::select('id', 'awb')->where('awb', trim($request->awb))->where('customer_name', trim($request->c_code))->first();

        if (!$consignment) {
            return $this->response->errorNotFound('Shipment Not Found.');
        }

        ReadyToPickup::create([
            'awb' => trim($request->awb),
            'client' => trim($request->c_code),
            'notified' => 0
        ]);

        return $this->response->withItem($consignment, new DoPickupTransformer());
    }

    public function getDeliveryTat(Request $request)
    {
        //return $request->all();

        if (!isset($request->api_key) || $request->api_key == '') {
            return $this->response->errorNotFound('API Key Required');
        }

        $valid_keys = array('RFyon1NTJiqsIoNRL8Zr');
        $pickup_cities = array('mum', 'del', 'bang', 'kol');

        if (!in_array(trim($request->api_key), $valid_keys)) {
            return $this->response->errorNotFound('Invalid API Key');
        }

        if (!isset($request->pincode) || $request->pincode == '') {
            return $this->response->withError('AWB Field is compulsory.', 422);
        }

        if (!isset($request->pick_city_code) || $request->pick_city_code == '') {
            return $this->response->withError('Customer Code Field is compulsory.', 422);
        }

        if (!in_array(strtolower(trim($request->pick_city_code)), $pickup_cities)) {
            return $this->response->errorNotFound('Invalid pick_city_code. Must contain any one of these (mum, del, bang, kol');
        }

        $column_name = strtolower(trim($request->pick_city_code)) . "_tat";
        //return $column_name;

        $tat = BranchPincodeTat::select($column_name)->where('pincode', trim($request->pincode))->first();

        $hours = $tat->$column_name;
        $date_today = \Carbon\Carbon::today()->toDateString();
        $MyDateCarbon = \Carbon\Carbon::parse($date_today);
        $final_date = $MyDateCarbon->addHours($hours)->toDateString();
        $data = ['hours' => $hours, 'date' => $final_date];

        if (!$tat) {
            return $this->response->errorNotFound('Data Not Found.');
        }
        return $this->response->withItem($data, new PincodeTatTransformer());
    }
    
    public function getModifiedLabel(Request $request)
    {
        Log::info("invoiceDate: {$request->invoiceDate}");
        // 1. Find the order using the AWB number provided in the URL.
        $validator = Validator::make($request->all(), [
            'awb' => 'required|string|exists:orders,awb',
            'invoiceId' => 'required|string',
            'invoiceDate' => 'required|date_format:d-m-Y',
            'gstNumber' => 'required|string',
            'shipFrom' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // MODIFICATION: Get the AWB from the request payload
        $awb = $request->input('awb');
        $order = Order::where('awb', $awb)->orWhere('delivery_partner_awb', $awb)->first();

        if (!$order) {
            return response()->json(['error' => 'Order not found.'], 404);
        }

        // 2. Check if the original Amazon label exists.
        $base64Label = $order->label;
        if (empty($base64Label)) {
            return response()->json(['error' => 'Label data not found for this order.'], 404);
        }

        // Check if the QR code string from Urbanic exists.
        $qrCodeString = $order->qr_code_string;
        if (empty($qrCodeString)) {
            return response()->json(['error' => 'QR code data from Urbanic not found for this order.'], 404);
        }

        try {
            // 3. Decode the Base64 string to get the raw PDF data.
            $pdfContent = base64_decode(trim($base64Label), true);

            if ($pdfContent === false || strlen($pdfContent) === 0) {
                Log::error("Failed to decode Base64 label for AWB {$awb}. The stored data is invalid or resulted in an empty string.");
                return response()->json(['error' => 'Could not decode the label. The stored data is invalid or empty.'], 500);
            }

            // --- PDF RECONSTRUCTION PROCESS ---

            $pdf = new Fpdi();
            $pageCount = $pdf->setSourceFile(\setasign\Fpdi\PdfParser\StreamReader::createByString($pdfContent));
            $templateId = $pdf->importPage(1);
            $size = $pdf->getTemplateSize($templateId);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($templateId);

            // --- Get and place the new invoice date ---
            $invoiceDate = $request->input('invoiceDate');

            if ($invoiceDate) {
                // Step 1: Hide the original invoice date with a white rectangle.
                $pdf->SetFillColor(255, 255, 255);
                // You may need to adjust these X, Y, width, and height coordinates.
                $pdf->Rect(72, 57, 26, 5, 'F');

                // Step 2: Write the new invoice date in the same position.
                $pdf->SetFont('helvetica', 'B', 7);
                $pdf->SetXY(72, 59);
                $pdf->Cell(0, 0, 'INV_DATE: ' . $invoiceDate);
            }

            $invoiceId = $request->input('invoiceId');

            if ($invoiceId) {
                // Step 1: Hide the original invoice date with a white rectangle.
                $pdf->SetFillColor(255, 255, 255);
                // You may need to adjust these X, Y, width, and height coordinates.
                $pdf->Rect(47, 57, 22, 5, 'F');

                // Step 2: Write the new invoice date in the same position.
                $pdf->SetFont('helvetica', 'B', 7.5);
                $pdf->SetXY(46, 59);
                $pdf->Cell(0, 0, $invoiceId);
            }

            $gstNumber = $request->input('gstNumber');

            if ($gstNumber) {
                // Step 1: Hide the original invoice date with a white rectangle.
                $pdf->SetFillColor(255, 255, 255);
                // You may need to adjust these X, Y, width, and height coordinates.
                $pdf->Rect(7.5, 58, 22, 4, 'F');

                // Step 2: Write the new invoice date in the same position.
                $pdf->SetFont('helvetica', 'B', 7.5);
                $pdf->SetXY(7.5, 59);
                $pdf->Cell(0, 0, $gstNumber);
            }

            $shipFrom = $request->input('shipFrom');

            if ($shipFrom) {
                // Step 1: Hide the original invoice date with a white rectangle.
                $pdf->SetFillColor(255, 255, 255);
                // You may need to adjust these X, Y, width, and height coordinates.
                $pdf->Rect(2, 87.5, 82, 7, 'F');

                // Step 2: Write the new invoice date in the same position.
                $pdf->SetFont('helvetica', 'B', 6);
                $pdf->SetXY(2, 88.5);

                // $shipFromText = 'Ship From: ' . trim($order->pickup_location_name) . ", " . trim($order->pickup_location_address) . " - " . trim($order->pickup_location_pincode);
                $shipFromText = 'Ship From: ENVOGUE STYLES GLOBAL LLP, ' . trim($order->pickup_location_address) . " - " . trim($order->pickup_location_pincode);
                // Define the width of the text box (in mm)
                $width = 100;

                // Define the height of a single line of text (in mm)
                $lineHeight = 4;

                // Use MultiCell to print the text. It will automatically wrap when it hits the width boundary.
                $pdf->MultiCell($width, $lineHeight, $shipFromText, 0, 'L');
                // $pdf->Cell(0, 0, 'Ship From: ' . trim($order->pickup_location_name) . ',\n\n' . trim($order->pickup_location_address));
            }

            
            // --- Add Custom Text ---
            $pdf->SetFont('helvetica', '', 8);
            $textX = 2;
            $textY = 70;
            $lineHeight = 3;

            // Write the HSN Code
            // $textY += $lineHeight;
            // $pdf->SetXY($textX, $textY);
            // $pdf->SetFont('helvetica', 'B', 7);
            // $pdf->Cell(20, 0, 'HSN:');
            // $pdf->SetFont('helvetica', '', 7);
            // $pdf->Cell(0, 0, $order->hs_code);

            // Write the Total GST
            $textY += $lineHeight;
            $pdf->SetXY($textX, $textY);
            $pdf->SetFont('helvetica', 'B', 7);
            $pdf->Cell(20, 0, 'Total GST:');
            $pdf->SetFont('helvetica', '', 7);
            $pdf->Cell(0, 0, $order->gst_total_tax);

            // --- MODIFICATION 2: Add Qty and Total Amount ---
            $textY += $lineHeight;
            $pdf->SetXY($textX, $textY);
            $pdf->SetFont('helvetica', 'B', 7);
            $pdf->Cell(20, 0, 'Total Qty:');
            $pdf->SetFont('helvetica', '', 7);
            $pdf->Cell(0, 0, $order->pcs);

            $textY += $lineHeight;
            $pdf->SetXY($textX, $textY);
            $pdf->SetFont('helvetica', 'B', 7);
            $pdf->Cell(20, 0, 'Total Amount:');
            $pdf->SetFont('helvetica', '', 7);
            $pdf->Cell(0, 0, number_format($order->price, 2));
            // $pdf->Cell(0, 0, number_format($order->price * $order->pcs, 2));

            // --- Create and place the product details table ---
        
        // Step 1: Draw a white rectangle to hide the original text
        $pdf->SetFillColor(255, 255, 255);
        $pdf->Rect(2, 101, 95, 25, 'F'); // Increased height to cover more area

        // Step 2: Build and render the new HTML table on top
        $pdf->SetFont('helvetica', '', 7);
        $totalAmount = number_format($order->price, 2);
        // $totalAmount = number_format($order->price * $order->pcs, 2);

        // 1. Explode the string into an array
        $hsnCodes = explode(',', $order->hs_code);

        // 2. Trim whitespace from each code and get unique values
        $uniqueHsnCodes = array_unique(array_map('trim', $hsnCodes));

        // 3. Implode the unique array back into a string
        $uniqueHsnString = implode(', ', $uniqueHsnCodes);
        
        $html = '<table border="0" cellpadding="2" style="width:62%">' .
                '<thead>' .
                '<tr style="font-weight: bold; background-color: #f0f0f0;">' .
                '<th width="50%">Product & HSN</th>' .
                '<th width="25%" align="right">Price</th>' .
                '<th width="25%" align="right">Total</th>' .
                '</tr>' .
                '</thead>' .
                '<tbody>' .
                '<tr>' .
                '<td width="50%">SKU: ' . $order->sku . '<br>HSN: ' . $uniqueHsnString . '</td>' .
                '<td width="25%" align="right">INR<br>' . $order->price . '</td>' .
                '<td width="25%" align="right">INR<br>' . $totalAmount . '</td>' .
                '</tr>' .
                '<tr style="font-weight: bold;">' .
                '<td width="50%">Total</td>' .
                '<td width="25%" align="right">INR</td>' .
                '<td width="25%" align="right">' . $totalAmount . '</td>' .
                '</tr>' .
                '</tbody>' .
                '</table>';

        $pdf->SetXY(3, 103);
        $pdf->writeHTML($html, true, false, true, false, '');


            // --- Barcode Generation & Placement on the SAME page ---
            $pdf->SetAutoPageBreak(false, 0);
            $barcodeWidth = 35;
            $barcodeHeight = 10;
            $qrCodeSize = 25;
            $rightMargin = 5;
            $bottomMargin = 20;
            $gap = -2;

            $qrCodeY = $size['height'] - $bottomMargin - $qrCodeSize;
            $qrCodeX = $size['width'] - $rightMargin - $qrCodeSize;
            $barcodeY = $qrCodeY - $gap - $barcodeHeight;
            $barcodeX = $size['width'] - $rightMargin - $barcodeWidth;

            $generatorSVG = new BarcodeGeneratorSVG();
            $awbBarcodeSVG = $generatorSVG->getBarcode($order->delivery_partner_awb, $generatorSVG::TYPE_CODE_128);
            $pdf->ImageSVG('@' . $awbBarcodeSVG, $barcodeX, $barcodeY, $barcodeWidth, $barcodeHeight);

            $qrCodeImage = base64_decode($qrCodeString);
            $pdf->Image('@' . $qrCodeImage, $qrCodeX, $qrCodeY, $qrCodeSize, $qrCodeSize, 'PNG');

            // --- MODIFICATION 3: Add text below QR code ---
            $pdf->SetFont('helvetica', 'I', 10); // Italic, small font
            $captionX = $qrCodeX;
            $captionY = $qrCodeY + $qrCodeSize + -2; // 1mm below the QR code
            $pdf->SetXY($captionX, $captionY);
            $pdf->MultiCell($qrCodeSize, 0, "For invoice,\nscan the QR code", 0, 'L'); // Centered text


            // --- SAVE AND OUTPUT ---
            if (ob_get_level()) {
                ob_end_clean();
            }
            
            $finalPdfContent = $pdf->Output('S');
            
            $order->update([
                'custom_label' => base64_encode($finalPdfContent)
            ]);

            return response($finalPdfContent, 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="modified_label.pdf"');

        } catch (\Exception $e) {
            Log::error("Failed to generate modified label for AWB {$awb}. Details: " . $e->getMessage());
            return response()->json([
                'error' => 'An error occurred while generating the label.',
                'details' => $e->getMessage()
            ], 500);
        }
    }

    public function showInvoice(Request $request, $awb)
    {
        $order = Order::where('awb', $awb)->firstOrFail();

        // This line works for GET query parameters as well.
        $invoiceNumber = $request->input('invoiceNumber');

        // Pass both the order and the invoiceNumber to the view.
        return view('invoices.urbanic.invoice', [
            'order' => $order,
            'invoiceNumber' => $invoiceNumber
        ]);
    }

    public function handleAmazonShipmentUpdate(Request $request)
    {
        // API Key Authentication
        // if (!isset($request->api_key) || $request->api_key == '') {
        //     Log::warning('Amazon NDR webhook request missing API key');
        //     return response()->json(['error' => 'API Key Required'], 401);
        // }

        // $valid_keys = array('0JcnVvczdBJhZGzIV4qo');
        
        // if (!in_array(trim($request->api_key), $valid_keys)) {
        //     Log::warning('Amazon NDR webhook request with invalid API key: ' . $request->api_key);
        //     return response()->json(['error' => 'Invalid API Key'], 401);
        // }

        // 1. Get the full notification payload from the request.
        $payload = $request->all();

        // 2. Log the incoming data for debugging purposes.
        Log::info('Amazon webhook received: ', $payload);

        // 3. Dispatch a job to process the notification in the background.
        // This allows you to return a fast response to Amazon.
        ProcessAmazonWebhook::dispatch($payload);

        // Add a log message after dispatching to confirm execution continues.
        Log::info('Job ProcessAmazonWebhook dispatched successfully to the queue.');

        // 4. Immediately return a 200 OK response to acknowledge receipt.
        return response()->json(['status' => 'success'], 200);
    }

    public function handleAmazonShipmentNdrUpdate(Request $request)
    {
        // API Key Authentication
        // if (!isset($request->api_key) || $request->api_key == '') {
        //     Log::warning('Amazon NDR webhook request missing API key');
        //     return response()->json(['error' => 'API Key Required'], 401);
        // }

        // $valid_keys = array('0JcnVvczdBJhZGzIV4qo');
        
        // if (!in_array(trim($request->api_key), $valid_keys)) {
        //     Log::warning('Amazon NDR webhook request with invalid API key: ' . $request->api_key);
        //     return response()->json(['error' => 'Invalid API Key'], 401);
        // }

        // It is critical to implement Amazon's signature verification here
        // to ensure the request is authentic. This is a placeholder for that logic.

        // 1. Get the full notification payload from the request.
        // $payload = $request->all();

        // 2. Log the incoming data for debugging purposes.
        // Log::info('Amazon NDR webhook received: ', $payload);

        // 3. Dispatch a job to process the notification in the background.
        // This allows you to return a fast response to Amazon.
        // ProcessAmazonNdrWebhook::dispatch($payload);

        // Add a log message after dispatching to confirm execution continues.
        // Log::info('Job ProcessAmazonNdrWebhook dispatched successfully to the queue.');

        // 4. Immediately return a 200 OK response to acknowledge receipt.
        return response()->json(['status' => 'success'], 200);
    }
}
