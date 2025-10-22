<?php

namespace App\Http\Controllers;

use DB;
use Auth;

use App\User;
use App\Order;
use App\Warehouse;
use App\OrderUpdate;
use GuzzleHttp\Client;
use App\DeliveryPartner;
use App\UserPreference;
use App\AggrDeliveryPartner;
use Barryvdh\DomPDF\Facade as PDF;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use Excel;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Validator;

class DeliveryPartnerController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function assignDeliveryPartner(Request $request)
    {

        $consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');

        if ($request->has('courier'))
            $consignments = $consignments->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');
        $consignments = $consignments->paginate(75);
        $warehouses = Warehouse::where('is_active', 1)->get();
        $couriers = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->distinct()->get(['pickup_location_pincode']);
        return view('assignDeliveryPartner.partner', compact('consignments', 'warehouses', 'couriers'));
    }

    public function doAssignDeliveryPartner(Request $request)
    {
        if (isset($request->dpAssign)) {
            //return "order selected";
            $orders = $request->dpAssign;
            $success = $errorMsgs = $apiError = array();
            $warehouse = Warehouse::find($request->warehouse);
            //echo "<pre>";print_r($warehouse);die;
            $delPartner = strtolower(trim($request->partner));
            if ($delPartner == "smartr") {

                foreach ($orders as $order) {
                    $con = Order::where("id", $order)->first();
                    //$wght = ceil($con->weight);
                    $wght = $con->weight;
                    $mobile = $con->mobile;
                    $mobile = substr(trim($mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    $productType = strtolower($con->payment_mode) == 'cod' ? 'ACC' : 'ACP';
                    $collectableValue = strtolower($con->payment_mode) == 'cod' ? $con->collectable_value : '0';
                    $data = [
                        [
                            "packageDetails" => [
                                "awbNumber" => "",
                                "orderNumber" => "$con->awb",
                                "productType" => "$productType",
                                "collectableValue" => "$collectableValue",
                                // "declaredValue" => "$con->price",
                                "declaredValue" => "3000",
                                "itemDesc" => "$item_name",
                                //"dimensions" => "$con->length~$con->width~$con->height~$con->pcs~$wght~0/",
                                // "dimensions" => "$con->length~$con->width~$con->height~1~$wght~0/",
                                "dimensions" => "20~25~5~1~0.5~0/",
                                "pieces" => "1",
                                // "weight" => "$wght",
                                "weight" => "0.5",
                                "invoiceNumber" => ""
                            ],
                            "deliveryDetails" => [
                                "toName" => "$con->consignee",
                                "toAdd" => "$con->consignee_address",
                                "toCity" => "$con->destination_city",
                                "toState" => "$con->state",
                                "toPin" => "$con->pincode",
                                "toMobile" => "$mobile",
                                "toAddType" => "",
                                "toLat" => "",
                                "toLng" => "",
                                "toEmail" => ""
                            ],
                            "pickupDetails" => [
                                "fromName" => "$warehouse->warehouse_name",
                                "fromAdd" => "$warehouse->warehouse_address",
                                "fromCity" => "$warehouse->warehouse_city",
                                "fromState" => "$warehouse->warehouse_state",
                                "fromPin" => "$warehouse->warehouse_pincode",
                                "fromMobile" => "$warehouse->warehouse_contact",
                                "fromAddType" => "",
                                "fromLat" => "",
                                "fromLng" => "",
                                "fromEmail" => ""
                            ],
                            "returnDetails" => [
                                "rtoName" => "$warehouse->warehouse_name",
                                "rtoAdd" => "$warehouse->warehouse_address",
                                "rtoCity" => "$warehouse->warehouse_city",
                                "rtoState" => "$warehouse->warehouse_state",
                                "rtoPin" => "$warehouse->warehouse_pincode",
                                "rtoMobile" => "$warehouse->warehouse_contact",
                                "rtoAddType" => "",
                                "rtoLat" => "",
                                "rtoLng" => "",
                                "rtoEmail" => ""
                            ],
                            "additionalInformation" => [
                                "customerCode" => "GGNJANGOES001",
                                "essentialFlag" => "",
                                "otpFlag" => "",
                                "dgFlag" => "",
                                "isSurface" => "false",
                                "isReverse" => "false",
                                "sellerGSTIN" => "",
                                "sellerERN" => ""
                            ]
                        ]
                    ];
                    //echo json_encode($data);die;
                    //echo "<pre>";print_r($data);die;

                    $client = new Client();
                    $res = $client->post('https://api.smartr.in/api/v1/get-token/', [
                        \GuzzleHttp\RequestOptions::JSON => ['username' => 'GGNJANGOES001', 'password' => 'KizDfXx8VAIgaZkQYxgM'],
                        'verify' => false
                    ]);
                    $finalResults = json_decode($res->getBody(), true);
                    if ($finalResults['success']) {
                        // echo $finalResults['data']['access_token'];die;
                        $client = new Client();
                        $res = $client->post('https://api.smartr.in/api/v1/add-order/', [
                            \GuzzleHttp\RequestOptions::JSON => $data,
                            'headers' => [
                                'Content-Type' => 'application/json',
                                'Authorization' => 'Bearer ' . $finalResults['data']['access_token']
                            ],
                            'verify' => false
                        ]);

                        $finalResults = json_decode($res->getBody(), true);
                        //echo "<pre>";print_r($finalResults);die;
                        if ($finalResults['success']) {
                            if (count($finalResults['total_success']) === 0) {
                                // list is empty.
                                //echo "<pre>";print_r($finalResults);die;
                                $apiError[$con->awb] = "Order creation API error. " . $finalResults['total_failure'][0]['error'];
                            } else {
                                //echo "<pre>";print_r($finalResults);

                                OrderUpdate::create([
                                    'order_id' => $con->id,
                                    'location' => Auth::user()->username,
                                    'last_updated_by' => Auth::user()->username,
                                    'current_status' => 'Booked',
                                    'remarks' => 'Order booked'
                                ]);
                                $con->update([
                                    'delivery_partner_awb' => trim($finalResults['total_success'][0]['awbNumber']),
                                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                    'last_updated_by' => Auth::user()->username,
                                    'delivery_partner' => 'Smartr',
                                    'prev_status' => '',
                                    'current_status' => 'Booked',
                                    'mapped_status' => 'Booked',
                                    'mapped_codes' => 'PENP',
                                    'remarks' => 'Order booked',
                                    'warehouse_id' => $warehouse->id,
                                    'label' => '',
                                    'manifest' => ''
                                    // 'label' => trim($finalResults['total_success'][0]['labelURL']),
                                    // 'manifest' => trim($finalResults['total_success'][0]['packageStickerURL'])
                                ]);
                                $success[$con->awb] = "Booked";
                            }
                        } else {
                            $apiError[$con->awb] = "Order creation API error";
                        }
                    } else {
                        $apiError[$con->awb] = "Token generation API error. " . $finalResults['message'];
                        //echo "API error";die;
                    }
                } // End of foreach($orders as $order)
            } elseif ($delPartner == "delhivery") {
                foreach ($orders as $order) {
                    $con = Order::where("id", $order)->first();
                    $mobile = $con->mobile;
                    $mobile = substr(trim($mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    $paymentMode = strtolower($con->payment_mode) == 'cod' ? 'COD' : 'Prepaid';
                    // $wght = $con->updated_weight == null ? $con->weight * 1000 : $con->updated_weight * 1000;
                    // $height = $con->updated_height != null ? $con->updated_height : $con->height;
                    // $width = $con->updated_width != null ? $con->updated_width : $con->width;
                    // $length = $con->updated_length != null ? $con->updated_length : $con->length;
                    $wght = 1600;
                    $height = 15;
                    $width = 36;
                    $length = 26;
                    $data = 'format=json&data={
                    "shipments": [{
                      "add": "' . clean($con->consignee_address) . '",
                      "address_type": "",
                      "phone": "' . $mobile . '",
                      "payment_mode": "' . $paymentMode . '",
                      "name": "' . $con->consignee . '",
                      "pin": ' . $con->pincode . ',
                      "order": "' . $con->awb . '",
                  
                      "consignee_gst_amount": "",
                      "integrated_gst_amount": "",
                      "ewbn": "",
                      "consignee_gst_tin": "",
                      "seller_gst_tin": "",
                      "client_gst_tin": "",
                      "hsn_code": "",
                      "gst_cess_amount": "",
                      "shipping_mode" : "Surface",
                      "client": "JANGOES SURFACE",
                      "tax_value": "",
                      "seller_tin": "",
                      "seller_gst_amount": "",
                      "seller_inv": "",
                      "city": "' . $con->destination_city . '",
                      "commodity_value": "1999",
                      "weight": "' . $wght . '",
                      "return_state": "' . $warehouse->warehouse_state . '",
                      "document_number": "",
                      "od_distance": "",
                      "sales_tax_form_ack_no": "",
                      "document_type": "",
                      "seller_cst": "",
                      "seller_name": "",
                      "fragile_shipment": "",
                      "return_city": "' . $warehouse->warehouse_city . '",
                      "return_phone": "' . $warehouse->warehouse_contact . '",
                      "qc": "",
                      "shipment_height": ' . $height . ',
                      "shipment_width": ' . $width . ',
                      "shipment_length": ' . $length . ',
                      "category_of_goods": "",
                      "cod_amount": ' . $con->collectable_value . ',
                      "return_country": "India",
                      "document_date": "",
                      "taxable_amount": "",
                      "products_desc": "' . $item_name . '",
                      "state": "' . $con->state . '",
                      "dangerous_good": "False",
                      "waybill": "",
                      "consignee_tin": "",
                      "order_date": "",
                      "return_add": "' . clean($warehouse->warehouse_address) . '",
                      "total_amount": "1999",
                      "seller_add": "selleradd",
                      "country": "India",
                      "return_pin": "' . $warehouse->warehouse_pincode . '",
                      "extra_parameters": "",
                      "return_name": "' . $warehouse->warehouse_name . '",
                      "supply_sub_type": "",
                      "plastic_packaging" :"",
                      "quantity": "1"
                    }],
                    "pickup_location": {
                      "name": "' . $warehouse->warehouse_name . '",
                      "city": "' . $warehouse->warehouse_city . '",
                      "pin": "' . $warehouse->warehouse_pincode . '",
                      "country": "India",
                      "phone": "' . $warehouse->warehouse_contact . '",
                      "add": "' . clean($warehouse->warehouse_address) . '"
                    }
                  }';

                    // echo $data;die;
                    $client = new Client();
                    $res = $client->post('https://track.delhivery.com/api/cmu/create.json', [
                        'body' => $data,
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Token 65065038dbe27ed885f39aa3bfb744749f9a570e',
                            'Cookie' => 'sessionid=ze4ncds5tobeyynmbb1u0l6ccbpsmggx'
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    //echo "<pre>";print_r($finalResults);die;
                    if (!$finalResults['success']) {
                        if (count($finalResults['packages']) > 0) {
                            $apiError[$con->awb] = $finalResults['packages'][0]['remarks'][0];
                        } else {
                            $apiError[$con->awb] = $finalResults['rmk'];
                        }
                        //echo "<pre>";print_r($apiError);die;
                    } else {
                        // success code will go here
                        OrderUpdate::create([
                            'order_id' => $con->id,
                            'location' => Auth::user()->username,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => 'Booked',
                            'remarks' => 'Order booked'
                        ]);
                        $con->update([
                            'delivery_partner_awb' => trim($finalResults['packages'][0]['waybill']),
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'delivery_partner' => 'Delhivery',
                            'prev_status' => '',
                            'current_status' => 'Booked',
                            'mapped_status' => 'Booked',
                            'mapped_codes' => 'PENP',
                            'remarks' => 'Order booked',
                            'warehouse_id' => $warehouse->id,
                            'label' => '',
                            'manifest' => ''
                            // 'label' => trim($finalResults['total_success'][0]['labelURL']),
                            // 'manifest' => trim($finalResults['total_success'][0]['packageStickerURL'])
                        ]);
                        $success[$con->awb] = "Booked";
                        //return "success";
                    }
                }
            } elseif (in_array($delPartner, ["delhivery surface (below 1.5kg)", "delhivery surface (above 1.5kg)", "delhivery express"])) {
                foreach ($orders as $order) {
                    $con = Order::where("id", $order)->first();
                    $mobile = $con->mobile;
                    $mobile = substr(trim($mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    $paymentMode = strtolower($con->payment_mode) == 'cod' ? 'COD' : 'Prepaid';
                    // $wght = $con->updated_weight == null ? $con->weight * 1000 : $con->updated_weight * 1000;
                    // $height = $con->updated_height != null ? $con->updated_height : $con->height;
                    // $width = $con->updated_width != null ? $con->updated_width : $con->width;
                    // $length = $con->updated_length != null ? $con->updated_length : $con->length;
                    $wght = strtolower(trim($request->partner)) == "delhivery surface (above 1.5kg)" ? 1600 : 500;
                    $height = strtolower(trim($request->partner)) == "delhivery surface (above 1.5kg)" ? 15 : 03;
                    $width = strtolower(trim($request->partner)) == "delhivery surface (above 1.5kg)" ? 36 : 25;
                    $length = strtolower(trim($request->partner)) == "delhivery surface (above 1.5kg)" ? 26 : 30;
                    $shipping_mode = strtolower(trim($request->partner)) == "delhivery express" ? "Express" : "Surface";
                    $data = 'format=json&data={
                    "shipments": [{
                      "add": "' . clean($con->consignee_address) . '",
                      "address_type": "",
                      "phone": "' . $mobile . '",
                      "payment_mode": "' . $paymentMode . '",
                      "name": "' . $con->consignee . '",
                      "pin": ' . $con->pincode . ',
                      "order": "' . $con->awb . '",
                  
                      "consignee_gst_amount": "",
                      "integrated_gst_amount": "",
                      "ewbn": "",
                      "consignee_gst_tin": "",
                      "seller_gst_tin": "",
                      "client_gst_tin": "",
                      "hsn_code": "",
                      "gst_cess_amount": "",
                      "shipping_mode" : "'.$shipping_mode.'",
                      "client": "7d4769-JangoesCareLLP-do",
                      "tax_value": "",
                      "seller_tin": "",
                      "seller_gst_amount": "",
                      "seller_inv": "",
                      "city": "' . $con->destination_city . '",
                      "commodity_value": ' . (strtolower($con->payment_mode) == "cod" ? $con->collectable_value : "4999") . ',
                      "weight": "' . $wght . '",
                      "return_state": "' . $warehouse->warehouse_state . '",
                      "document_number": "",
                      "od_distance": "",
                      "sales_tax_form_ack_no": "",
                      "document_type": "",
                      "seller_cst": "",
                      "seller_name": "",
                      "fragile_shipment": "",
                      "return_city": "' . $warehouse->warehouse_city . '",
                      "return_phone": "' . $warehouse->warehouse_contact . '",
                      "qc": "",
                      "shipment_height": ' . $height . ',
                      "shipment_width": ' . $width . ',
                      "shipment_length": ' . $length . ',
                      "category_of_goods": "",
                      "cod_amount": ' . (strtolower($con->payment_mode) == "cod" ? $con->collectable_value : "4999") . ',
                      "return_country": "India",
                      "document_date": "",
                      "taxable_amount": "",
                      "products_desc": "' . $item_name . '",
                      "state": "' . $con->state . '",
                      "dangerous_good": "False",
                      "waybill": "",
                      "consignee_tin": "",
                      "order_date": "",
                      "return_add": "' . clean($warehouse->warehouse_address) . '",
                      "total_amount": ' . (strtolower($con->payment_mode) == "cod" ? $con->collectable_value : "4999") . ',
                      "seller_add": "selleradd",
                      "country": "India",
                      "return_pin": "' . $warehouse->warehouse_pincode . '",
                      "extra_parameters": "",
                      "return_name": "' . $warehouse->warehouse_name . '",
                      "supply_sub_type": "",
                      "plastic_packaging" :"",
                      "quantity": "1"
                    }],
                    "pickup_location": {
                      "name": "' . $warehouse->warehouse_name . '",
                      "city": "' . $warehouse->warehouse_city . '",
                      "pin": "' . $warehouse->warehouse_pincode . '",
                      "country": "India",
                      "phone": "' . $warehouse->warehouse_contact . '",
                      "add": "' . clean($warehouse->warehouse_address) . '"
                    }
                  }';

                    // echo $data;die;
                    $client = new Client();
                    $res = $client->post('https://track.delhivery.com/api/cmu/create.json', [
                        'body' => $data,
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Token ee95ad4180009f2954abe66937cbece61e01f77a',
                            'Cookie' => 'sessionid=ze4ncds5tobeyynmbb1u0l6ccbpsmggx'
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    //echo "<pre>";print_r($finalResults);die;
                    if (!$finalResults['success']) {
                        if (count($finalResults['packages']) > 0) {
                            $apiError[$con->awb] = $finalResults['packages'][0]['remarks'][0];
                        } else {
                            $apiError[$con->awb] = $finalResults['rmk'];
                        }
                        //echo "<pre>";print_r($apiError);die;
                    } else {
                        // success code will go here
                        OrderUpdate::create([
                            'order_id' => $con->id,
                            'location' => Auth::user()->username,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => 'Booked',
                            'remarks' => 'Order booked'
                        ]);
                        $con->update([
                            'delivery_partner_awb' => trim($finalResults['packages'][0]['waybill']),
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'delivery_partner' => trim($request->partner),
                            'prev_status' => '',
                            'current_status' => 'Booked',
                            'mapped_status' => 'Booked',
                            'mapped_codes' => 'PENP',
                            'remarks' => 'Order booked',
                            'warehouse_id' => $warehouse->id,
                            'label' => '',
                            'manifest' => ''
                            // 'label' => trim($finalResults['total_success'][0]['labelURL']),
                            // 'manifest' => trim($finalResults['total_success'][0]['packageStickerURL'])
                        ]);
                        $success[$con->awb] = "Booked";
                        //return "success";
                    }
                }
            } elseif (in_array($delPartner, ["reverse delhivery surface (below 1.5kg)", "reverse delhivery surface (above 1.5kg)", "reverse delhivery express"])) {
                foreach ($orders as $order) {
                    $con = Order::where("id", $order)->first();
                    $mobile = $con->mobile;
                    $mobile = substr(trim($mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    
                    if(strtolower($con->payment_mode) == 'pickup')
                        $paymentMode = 'Pickup';
                    elseif(strtolower($con->payment_mode) == 'reverse')
                        $paymentMode = 'Pickup';
                    else
                        $paymentMode = '';
                    
                    // $paymentMode = strtolower($con->payment_mode) == 'pickup' ? 'Pickup' : '';
                    // $paymentMode = 'Pickup';
                    
                    // $wght = $con->updated_weight == null ? $con->weight * 1000 : $con->updated_weight * 1000;
                    // $height = $con->updated_height != null ? $con->updated_height : $con->height;
                    // $width = $con->updated_width != null ? $con->updated_width : $con->width;
                    // $length = $con->updated_length != null ? $con->updated_length : $con->length;
                    // $shipping_mode = strtolower(trim($request->partner)) == "reverse delhivery express" ? "Express" : "Surface";
                    
                    $wght = strtolower(trim($request->partner)) == "reverse delhivery surface (above 1.5kg)" ? 1600 : 500;
                    $height = strtolower(trim($request->partner)) == "reverse delhivery surface (above 1.5kg)" ? 15 : 03;
                    $width = strtolower(trim($request->partner)) == "reverse delhivery surface (above 1.5kg)" ? 36 : 25;
                    $length = strtolower(trim($request->partner)) == "reverse delhivery surface (above 1.5kg)" ? 26 : 30;
                    $shipping_mode = strtolower(trim($request->partner)) == "reverse delhivery express" ? "Express" : "Surface";
                    
                    $data = 'format=json&data={
                    "shipments": [{
                      "add": "' . clean($con->consignee_address) . '",
                      "address_type": "",
                      "phone": "' . $mobile . '",
                      "payment_mode": "' . $paymentMode . '",
                      "name": "' . $con->consignee . '",
                      "pin": ' . $con->pincode . ',
                      "order": "' . $con->awb . '",
                  
                      "consignee_gst_amount": "",
                      "integrated_gst_amount": "",
                      "ewbn": "",
                      "consignee_gst_tin": "",
                      "seller_gst_tin": "",
                      "client_gst_tin": "",
                      "hsn_code": "",
                      "gst_cess_amount": "",
                      "shipping_mode" : "'.$shipping_mode.'",
                      "client": "7d4769-JangoesCareLLP-do",
                      "tax_value": "",
                      "seller_tin": "",
                      "seller_gst_amount": "",
                      "seller_inv": "",
                      "city": "' . $con->destination_city . '",
                      "commodity_value": 1999,
                      "weight": "' . $wght . '",
                      "return_state": "' . $warehouse->warehouse_state . '",
                      "document_number": "",
                      "od_distance": "",
                      "sales_tax_form_ack_no": "",
                      "document_type": "",
                      "seller_cst": "",
                      "seller_name": "",
                      "fragile_shipment": "",
                      "return_city": "' . $warehouse->warehouse_city . '",
                      "return_phone": "' . $warehouse->warehouse_contact . '",
                      "qc": "",
                      "shipment_height": ' . $height . ',
                      "shipment_width": ' . $width . ',
                      "shipment_length": ' . $length . ',
                      "category_of_goods": "",
                      "cod_amount": 1999,
                      "return_country": "India",
                      "document_date": "",
                      "taxable_amount": "",
                      "products_desc": "' . $item_name . '",
                      "state": "' . $con->state . '",
                      "dangerous_good": "False",
                      "waybill": "",
                      "consignee_tin": "",
                      "order_date": "",
                      "return_add": "' . clean($warehouse->warehouse_address) . '",
                      "total_amount": 1999,
                      "seller_add": "selleradd",
                      "country": "India",
                      "return_pin": "' . $warehouse->warehouse_pincode . '",
                      "extra_parameters": "",
                      "return_name": "' . $warehouse->warehouse_name . '",
                      "supply_sub_type": "",
                      "plastic_packaging" :"",
                      "quantity": "1"
                    }],
                    "pickup_location": {
                      "name": "' . $warehouse->warehouse_name . '",
                      "city": "' . $warehouse->warehouse_city . '",
                      "pin": "' . $warehouse->warehouse_pincode . '",
                      "country": "India",
                      "phone": "' . $warehouse->warehouse_contact . '",
                      "add": "' . clean($warehouse->warehouse_address) . '"
                    }
                  }';

                    // echo $data;die;
                    $client = new Client();
                    $res = $client->post('https://track.delhivery.com/api/cmu/create.json', [
                        'body' => $data,
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Token ee95ad4180009f2954abe66937cbece61e01f77a',
                            'Cookie' => 'sessionid=ze4ncds5tobeyynmbb1u0l6ccbpsmggx'
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    //echo "<pre>";print_r($finalResults);die;
                    if (!$finalResults['success']) {
                        if (count($finalResults['packages']) > 0) {
                            $apiError[$con->awb] = $finalResults['packages'][0]['remarks'][0];
                        } else {
                            $apiError[$con->awb] = $finalResults['rmk'];
                        }
                        // echo "<pre>";print_r($apiError);die;
                    } else {
                        // success code will go here
                        OrderUpdate::create([
                            'order_id' => $con->id,
                            'location' => Auth::user()->username,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => 'Booked',
                            'remarks' => 'Order booked'
                        ]);
                        $con->update([
                            'delivery_partner_awb' => trim($finalResults['packages'][0]['waybill']),
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'delivery_partner' => trim($request->partner),
                            'prev_status' => '',
                            'current_status' => 'Booked',
                            'mapped_status' => 'Booked',
                            'mapped_codes' => 'PENP',
                            'remarks' => 'Order booked',
                            'warehouse_id' => $warehouse->id,
                            'label' => '',
                            'manifest' => ''
                            // 'label' => trim($finalResults['total_success'][0]['labelURL']),
                            // 'manifest' => trim($finalResults['total_success'][0]['packageStickerURL'])
                        ]);
                        $success[$con->awb] = "Booked";
                        //return "success";
                    }
                }
            } elseif ($delPartner == "ecom express") {
                $client = new Client();
                foreach ($orders as $order) {
                    $con = Order::where("id", $order)->first();
                    $mobile = substr(trim($con->mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    $paymentMode = strtolower(trim($con->payment_mode)) == 'cod' ? 'COD' : 'PPD';
                    $wght = $con->weight * 1000;
                    //die("faraz");
                    $res = $client->request('POST', 'https://api.ecomexpress.in/apiv2/fetch_awb/', [
                        'form_params' => [
                            'username' => 'JANGOESCARELLP-EGS720385',
                            'password' => 'Rq5XVqvSuX',
                            'count' => '1',
                            'type' => $paymentMode == 'COD' ? 'COD' : 'PPD'
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    if ($finalResults['success'] == 'yes') {
                        $awb = $finalResults['awb'][0];
                        $data = array(
                            array(
                                "AWB_NUMBER" => "$awb",
                                "ORDER_NUMBER" => "$con->awb",
                                "PRODUCT" => "$paymentMode",
                                "CONSIGNEE" => "$con->consignee",
                                "CONSIGNEE_ADDRESS1" => "$con->consignee_address",
                                "CONSIGNEE_ADDRESS2" => "",
                                "CONSIGNEE_ADDRESS3" => "",
                                "DESTINATION_CITY" => "$con->destination_city",
                                "PINCODE" => "$con->pincode",
                                "STATE" => "$con->state",
                                "MOBILE" => "$mobile",
                                "TELEPHONE" => "$mobile",
                                "ITEM_DESCRIPTION" => "$item_name",
                                "PIECES" => $con->pcs,
                                "COLLECTABLE_VALUE" => $con->collectable_value,
                                "DECLARED_VALUE" => $con->price,
                                "ACTUAL_WEIGHT" => $con->weight,
                                "VOLUMETRIC_WEIGHT" => 0,
                                "LENGTH" => $con->length,
                                "BREADTH" => $con->width,
                                "HEIGHT" => $con->height,
                                "PICKUP_NAME" => "$warehouse->warehouse_name",
                                "PICKUP_ADDRESS_LINE1" => "$warehouse->warehouse_address",
                                "PICKUP_ADDRESS_LINE2" => "",
                                "PICKUP_PINCODE" => "$warehouse->warehouse_pincode",
                                "PICKUP_PHONE" => "$warehouse->warehouse_contact",
                                "PICKUP_MOBILE" => "$warehouse->warehouse_contact",
                                "RETURN_NAME" => "$warehouse->warehouse_name",
                                "RETURN_ADDRESS_LINE1" => "$warehouse->warehouse_address",
                                "RETURN_ADDRESS_LINE2" => "",
                                "RETURN_PINCODE" => "$warehouse->warehouse_pincode",
                                "RETURN_PHONE" => "$warehouse->warehouse_contact",
                                "RETURN_MOBILE" => "$warehouse->warehouse_contact",
                                "DG_SHIPMENT" => "false",
                                "ADDITIONAL_INFORMATION" => [
                                    "GST_TAX_CGSTN" => "",
                                    "GST_TAX_IGSTN" => "",
                                    "GST_TAX_SGSTN" => "",
                                    "SELLER_GSTIN" => "",
                                    "INVOICE_DATE" => "",
                                    "INVOICE_NUMBER" => "",
                                    "GST_TAX_RATE_SGSTN" => "",
                                    "GST_TAX_RATE_IGSTN" => "",
                                    "GST_TAX_RATE_CGSTN" => "",
                                    "GST_HSN" => "",
                                    "GST_TAX_BASE" => "",
                                    "GST_ERN" => "",
                                    "ESUGAM_NUMBER" => "",
                                    "ITEM_CATEGORY" => "",
                                    "GST_TAX_NAME" => "",
                                    "ESSENTIALPRODUCT" => "Y",
                                    "PICKUP_TYPE" => "WH",
                                    "OTP_REQUIRED_FOR_DELIVERY" => "Y",
                                    "RETURN_TYPE" => "WH",
                                    "GST_TAX_TOTAL" => "",
                                    "SELLER_TIN" => "",
                                    "CONSIGNEE_ADDRESS_TYPE" => "HOME",
                                    "CONSIGNEE_LONG" => "",
                                    "CONSIGNEE_LAT" => "",
                                    "what3words" => "tall.basically.flattered"
                                ]
                            )
                        );
                        // echo urldecode(urlencode(json_encode($data)));
                        // die;
                        $res2 = $client->request('POST', 'https://api.ecomexpress.in/apiv2/manifest_awb/', [
                            'form_params' => [
                                'username' => 'JANGOESCARELLP-EGS720385',
                                'password' => 'Rq5XVqvSuX',
                                'json_input' => json_encode($data)
                            ]
                        ]);

                        $finalResults2 = json_decode($res2->getBody(), true);

                        if ($finalResults2['shipments'][0]['success']) {
                            //echo $finalResults2['shipments'][0]['awb'] . "<br>";

                            // success code will go here
                            OrderUpdate::create([
                                'order_id' => $con->id,
                                'location' => Auth::user()->username,
                                'last_updated_by' => Auth::user()->username,
                                'current_status' => 'Booked',
                                'remarks' => 'Order booked'
                            ]);
                            $con->update([
                                'delivery_partner_awb' => trim($finalResults2['shipments'][0]['awb']),
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'delivery_partner' => 'ECOM Express',
                                'prev_status' => '',
                                'current_status' => 'Booked',
                                'mapped_status' => 'Booked',
                                'mapped_codes' => 'PENP',
                                'remarks' => 'Order booked',
                                'warehouse_id' => $warehouse->id
                            ]);
                            $success[$con->awb] = "Booked";
                        } else {
                            $apiError[$con->awb] = $finalResults2['shipments'][0]['reason'];
                        }
                        // echo $finalResults2['shipments'][0]['reason'] . "<br>";
                        // echo "<pre>";
                        // print_r($finalResults2);
                        // die;
                    } else {
                        $apiError[$con->awb] = "AWB auto generation API error";
                    }
                }  // End of foreach ($orders as $order)
            } else {
                //Jangoes code
                $client = new Client();
                foreach ($orders as $order) {
                    $con = Order::where("id", $order)->first();
                    $mobile = substr(trim($con->mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    $paymentMode = strtolower(trim($con->payment_mode)) == 'cod' ? 'COD' : 'Prepaid';
                    //die("faraz");
                    $res = $client->request('POST', 'https://hub.jangoes.com/api/addconsignment', [
                        'form_params' => [
                            'api_key' => '1n7xJH1tsfg55J433X6H',
                            'awb' => '',
                            'shippers_reference_number' => $con->awb,
                            'customer_code' => 'JANGOS',
                            'cod_amount' => $con->collectable_value,
                            'payment_mode' => $paymentMode,
                            'content_description' => $item_name,
                            'consignee_name' => $con->consignee,
                            'consignee_address_line_1' => $con->consignee_address,
                            'consignee_city' => $con->destination_city,
                            'consignee_pincode' => $con->pincode,
                            'consignee_phone_number' => $mobile,
                            'piece' => $con->pcs,
                            'box_weightkgs' => $con->weight,
                            'declared_value' => $con->price
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    // echo "<pre>";
                    // print_r($finalResults['data']['message']);
                    // die;
                    if ($finalResults['data']['message'] == 'Data Successfully Inserted') {
                        OrderUpdate::create([
                            'order_id' => $con->id,
                            'location' => Auth::user()->username,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => 'Booked',
                            'remarks' => 'Order booked'
                        ]);
                        $con->update([
                            'delivery_partner_awb' => trim($finalResults['data']['awb']),
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'delivery_partner' => 'Jangoes',
                            'prev_status' => '',
                            'current_status' => 'Booked',
                            'mapped_status' => 'Booked',
                            'mapped_codes' => 'PENP',
                            'remarks' => 'Order booked',
                            'warehouse_id' => $warehouse->id
                        ]);
                        $success[$con->awb] = "Booked";
                    } else {
                        $apiError[$con->awb] = "Order creation API error";
                    }
                }
            }
        } else {
            return "no order were selected";
        }
        //$consignments = Order::where('current_status', 'Soft Data Upload')->get();
        $consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');

        if ($request->has('courier'))
            $consignments = $consignments->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');
        $consignments = $consignments->paginate(75);
        $couriers = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->distinct()->get(['pickup_location_pincode']);
        $warehouses = Warehouse::where('is_active', 1)->get();
        return view('assignDeliveryPartner.partner', compact('success', 'apiError', 'errorMsgs', 'consignments', 'warehouses', 'couriers'));
    }

    public function assignDeliveryPartnerNimbus(Request $request)
    {
        $token = DeliveryPartner::where('name', 'Nimbus Post')->first();
        if ($token && $token->token != null) {

            $client = new Client();
            $res = $client->get('https://api.nimbuspost.com/v1/courier', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $token->token
                ]
            ]);

            $finalResults = json_decode($res->getBody(), true);
            if ($finalResults['status'] == false) {
                $client = new Client();
                $res = $client->post('https://api.nimbuspost.com/v1/users/login', [
                    \GuzzleHttp\RequestOptions::JSON => ['email' => 'Manoj@jangoes.com', 'password' => 'Manoj@12345']
                ]);
                $finalResults = json_decode($res->getBody(), true);
                if ($finalResults["status"]) {
                    $token->update(["token" => trim($finalResults["data"])]);
                    $token = trim($finalResults["data"]);

                    $client = new Client();
                    $res = $client->get('https://api.nimbuspost.com/v1/courier', [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Bearer ' . $token
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    $couriers = $finalResults['data'];
                }
            } else {
                $couriers = $finalResults['data'];
            }
        } else {
            $client = new Client();
            $res = $client->post('https://api.nimbuspost.com/v1/users/login', [
                \GuzzleHttp\RequestOptions::JSON => ['email' => 'Manoj@jangoes.com', 'password' => 'Manoj@12345']
            ]);
            $finalResults = json_decode($res->getBody(), true);
            if ($finalResults["status"]) {
                $token->update(["token" => trim($finalResults["data"])]);
                $token = trim($finalResults["data"]);

                $client = new Client();
                $res = $client->get('https://api.nimbuspost.com/v1/courier', [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $token
                    ]
                ]);

                $finalResults = json_decode($res->getBody(), true);
                $couriers = $finalResults['data'];
            }
        }

        //$consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->get();
        $consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');

        if ($request->has('courier'))
            $consignments = $consignments->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');
        $consignments = $consignments->paginate(75);
        $couriers2 = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->distinct()->get(['pickup_location_pincode']);
        $warehouses = Warehouse::where('is_active', 1)->get();
        return view('assignDeliveryPartner.partnerNimbus', compact('consignments', 'couriers', 'warehouses', 'couriers2'));
    }

    public function doAssignDeliveryPartnerNimbus(Request $request)
    {
        //echo "<pre>";print_r($request->all());

        $partnerId = trim($request->partner);
        if (isset($request->dpAssign)) { // if any order is selected
            $orders = $request->dpAssign;
            $success = $notfounds = $errorMsgs = $apiError = array();
            $warehouse = Warehouse::find($request->warehouse);
            foreach ($orders as $order) {
                //echo $order;die;
                $con = Order::where("id", $order)->first();

                if ($con) {
                    
                    if($partnerId == 240 || $partnerId == 46){
                        $wght = 1600;
                        $height = 15;
                        $width = 36;
                        $length = 26;
                    } elseif($partnerId == 14) {
                        $wght = 500;
                        $height = 03;
                        $width = 25;
                        $length = 20;
                    } else {
                        $wght = $con->updated_weight == null ? $con->weight * 1000 : $con->updated_weight * 1000;
                        $length = $con->updated_length != null ? "$con->updated_length" : "$con->length";
                        $width = $con->updated_width != null ? "$con->updated_width" : "$con->width";
                        $height = $con->updated_height != null ? "$con->updated_height" : "$con->height";
                    }
                    
                    if(strtolower($con->payment_mode) == 'reverse' && in_array($partnerId, [74, 75, 92, 111])){
                        $itm_price = $con->price;
                        $qnty = $con->pcs;
                    } else {
                        // echo $con->payment_mode; die("inside else");
                        $itm_price = (strtolower($con->payment_mode) == 'cod') ? $con->collectable_value : 4999;
                        $qnty = "1";
                    }
                    
                    // echo $itm_price; die();
                    // $wght = $con->updated_weight == null ? $con->weight * 1000 : $con->updated_weight * 1000;
                    //echo "<pre>";print_r($con->toArray());die;
                    $mobile = $con->mobile;
                    $mobile = substr(trim($mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    // echo $item_name;die();
                    // $item_name = substr(trim($item_name), 0, 15);
                    $payment_mode = strtolower(trim($con->payment_mode));
                    $data = [
                        "order_number" => "$con->awb",
                        "shipping_charges" => "",
                        "discount" => "",
                        "cod_charges" => "",
                        "payment_type" => strtolower($con->payment_mode),
                        // "order_amount" => ($payment_mode == 'cod') ? $con->collectable_value : trim($con->price),
                        "order_amount" => $itm_price,
                        "package_weight" => $wght,
                        // "package_length" => $con->updated_length != null ? "$con->updated_length" : "$con->length",
                        // "package_breadth" => $con->updated_width != null ? "$con->updated_width" : "$con->width",
                        // "package_height" => $con->updated_height != null ? "$con->updated_height" : "$con->height",
                        "package_length" => $length,
                        "package_breadth" => $width,
                        "package_height" => $height,
                        "request_auto_pickup" => "yes",
                        "consignee" => [
                            "name" => "$con->consignee",
                            "address" => "$con->consignee_address",
                            "address_2" => "",
                            "city" => "$con->destination_city",
                            "state" => "$con->state",
                            "pincode" => "$con->pincode",
                            "phone" => "$mobile"
                        ],
                        "pickup" => [
                            "warehouse_name" => "$warehouse->warehouse_name",
                            "name" => "$warehouse->warehouse_name",
                            "address" => "$warehouse->warehouse_address",
                            "address_2" => "",
                            "city" => "$warehouse->warehouse_city",
                            "state" => "$warehouse->warehouse_state",
                            "pincode" => "$warehouse->warehouse_pincode",
                            "phone" => "$warehouse->warehouse_contact"
                        ],
                        "order_items" => [
                            [
                                "name" => "$item_name",
                                "qty" => $qnty,
                                // "price" => ($payment_mode == 'cod') ? $con->collectable_value : trim($con->price),
                                "price" => $itm_price,
                                "sku" => ""
                            ]
                        ],
                        "courier_id" => "$partnerId",
                        "is_insurance" => "0",
                        "tags" => ""
                    ];

                    // echo "<pre>";var_dump($data);die;
                    $token = DeliveryPartner::where('name', 'Nimbus Post')->first();

                    $client = new Client();
                    $res = $client->post('https://api.nimbuspost.com/v1/shipments', [
                        \GuzzleHttp\RequestOptions::JSON => $data,
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Bearer ' . $token
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    if ($finalResults['status'] == false && $finalResults['message'] == "Missing or invalid Token in request") {
                        $client = new Client();
                        $res = $client->post('https://api.nimbuspost.com/v1/users/login', [
                            \GuzzleHttp\RequestOptions::JSON => ['email' => 'Manoj@jangoes.com', 'password' => 'Manoj@12345']
                        ]);
                        $finalResults = json_decode($res->getBody(), true);
                        if ($finalResults["status"]) {
                            $token->update(["token" => trim($finalResults["data"])]);
                            $token = trim($finalResults["data"]);

                            $client = new Client();
                            $res = $client->post('https://api.nimbuspost.com/v1/shipments', [
                                \GuzzleHttp\RequestOptions::JSON => $data,
                                'headers' => [
                                    'Content-Type' => 'application/json',
                                    'Authorization' => 'Bearer ' . $token
                                ]
                            ]);

                            $finalResults = json_decode($res->getBody(), true);
                            //create shipment response returned success
                            //return $finalResults;
                            if (isset($finalResults['data'])) {
                                $response = $finalResults['data'];

                                OrderUpdate::create([
                                    'order_id' => $con->id,
                                    'location' => Auth::user()->username,
                                    'last_updated_by' => Auth::user()->username,
                                    'current_status' => 'Booked',
                                    'remarks' => 'Order booked'
                                ]);
                                $con->update([
                                    'delivery_partner_awb' => $response['awb_number'],
                                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                    'last_updated_by' => Auth::user()->username,
                                    'delivery_partner' => 'Nimbus Post - ' . $response['courier_name'],
                                    'prev_status' => '',
                                    'current_status' => 'Booked',
                                    'mapped_status' => 'Booked',
                                    'mapped_codes' => 'PENP',
                                    'remarks' => 'Order booked',
                                    'warehouse_id' => $warehouse->id,
                                    'label' => $response['label'],
                                    'manifest' => $response['manifest']
                                ]);
                                $success[$con->awb] = "Booked";
                            } else {
                                $errorMsgs[$con->awb] = $finalResults['message'];
                            }
                        } else {
                            $apiError[$con->awb] = "Login API Not Working";
                        }
                    } elseif ($finalResults['status'] == false) {
                        $failed[$con->awb] = $finalResults['message'];
                    } else {
                        //create shipment response returned success
                        $response = $finalResults['data'];

                        OrderUpdate::create([
                            'order_id' => $con->id,
                            'location' => Auth::user()->username,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => 'Booked',
                            'remarks' => 'Order booked'
                        ]);
                        $con->update([
                            'delivery_partner_awb' => $response['awb_number'],
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'delivery_partner' => 'Nimbus Post - ' . $response['courier_name'],
                            'prev_status' => '',
                            'current_status' => 'Booked',
                            'mapped_status' => 'Booked',
                            'mapped_codes' => 'PENP',
                            'warehouse_id' => $warehouse->id,
                            'label' => $response['label'],
                            'manifest' => $response['manifest']
                        ]);
                        $success[$con->awb] = "Booked";
                    } //till here
                }
            }
        } else {
            return "no order were selected";
        }

        // codes to get orders and courier list starts here

        $token = DeliveryPartner::where('name', 'Nimbus Post')->first();
        if ($token && $token->token != null) {

            $client = new Client();
            $res = $client->get('https://api.nimbuspost.com/v1/courier', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Authorization' => 'Bearer ' . $token->token
                ]
            ]);

            $finalResults = json_decode($res->getBody(), true);
            if ($finalResults['status'] == false) {
                $client = new Client();
                $res = $client->post('https://api.nimbuspost.com/v1/users/login', [
                    \GuzzleHttp\RequestOptions::JSON => ['email' => 'Manoj@jangoes.com', 'password' => 'Manoj@12345']
                ]);
                $finalResults = json_decode($res->getBody(), true);
                if ($finalResults["status"]) {
                    $token->update(["token" => trim($finalResults["data"])]);
                    $token = trim($finalResults["data"]);

                    $client = new Client();
                    $res = $client->get('https://api.nimbuspost.com/v1/courier', [
                        'headers' => [
                            'Content-Type' => 'application/json',
                            'Authorization' => 'Bearer ' . $token
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    $couriers = $finalResults['data'];
                }
            } else {
                $couriers = $finalResults['data'];
            }
        } else {
            $client = new Client();
            $res = $client->post('https://api.nimbuspost.com/v1/users/login', [
                \GuzzleHttp\RequestOptions::JSON => ['email' => 'Manoj@jangoes.com', 'password' => 'Manoj@12345']
            ]);
            $finalResults = json_decode($res->getBody(), true);
            if ($finalResults["status"]) {
                $token->update(["token" => trim($finalResults["data"])]);
                $token = trim($finalResults["data"]);

                $client = new Client();
                $res = $client->get('https://api.nimbuspost.com/v1/courier', [
                    'headers' => [
                        'Content-Type' => 'application/json',
                        'Authorization' => 'Bearer ' . $token
                    ]
                ]);

                $finalResults = json_decode($res->getBody(), true);
                $couriers = $finalResults['data'];
            }
        }

        //$consignments = Order::where('current_status', 'Soft Data Upload')->get();
        $consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');

        if ($request->has('courier'))
            $consignments = $consignments->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');
        $consignments = $consignments->paginate(75);
        $couriers2 = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->distinct()->get(['pickup_location_pincode']);
        $warehouses = Warehouse::where('is_active', 1)->get();
        // codes to get orders and courier list ends here

        return view('assignDeliveryPartner.partnerNimbus', compact('success', 'apiError', 'errorMsgs', 'couriers', 'consignments', 'warehouses', 'couriers2'));
    }

    public function assignDeliveryPartnerShipway(Request $request)
    {
        $client = new Client();
        $res = $client->get('https://app.shipway.com/api/getcarrier', [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'auth' => [
                'finance@jangoes.com',
                '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
            ]
        ]);

        $finalResults = json_decode($res->getBody(), true);
        // dd($finalResults);
        $couriers = $finalResults['message'];
        // dd($couriers);

        $res2 = $client->get('https://app.shipway.com/api/getwarehouses', [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'auth' => [
                'finance@jangoes.com',
                '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
            ]
        ]);

        $finalResults2 = json_decode($res2->getBody(), true);
        // dd($finalResults);
        $warehouses2 = $finalResults2['message'];
        $warehousePincodes = [];
        foreach ($warehouses2 as $key => $val) {
            $warehousePincodes[] = $val['pincode'];
        }

        //$consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->get();
        $consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');

        if ($request->has('courier'))
            $consignments = $consignments->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');
        $consignments = $consignments->paginate(75);
        $couriers2 = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->distinct()->get(['pickup_location_pincode']);
        $warehouses = Warehouse::where('is_active', 1)->whereNotIn('warehouse_pincode', $warehousePincodes)->get();
        return view('assignDeliveryPartner.partnerShipway', compact('consignments', 'couriers', 'warehouses', 'couriers2', 'warehouses2'));
    }

    public function doAssignDeliveryPartnerShipway(Request $request)
    {

        if (isset($request->dpAssign)) { // if any order is selected
            $partnerId = trim($request->partner);
            $client = new Client();
            $res = $client->get('https://app.shipway.com/api/getwarehouses?warehouseid=' . $request->warehouse, [
                'headers' => [
                    'Content-Type' => 'application/json'
                ],
                'auth' => [
                    'finance@jangoes.com',
                    '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
                ]
            ]);

            $finalResults = json_decode($res->getBody(), true);

            if (!is_array($finalResults['message']) && strtolower(trim($finalResults['message'])) === 'no warehouse found') {
                return "Warehouse does not exists";
            }

            $warehousePincode = trim($finalResults['message']['pincode']);
            $orders = $request->dpAssign;
            $success = $notfounds = $errorMsgs = $apiError = array();
            $warehouse = Warehouse::where('warehouse_pincode', $warehousePincode)->first();
            foreach ($orders as $order) {
                $con = Order::where("id", $order)->first();
                if ($con) {
                    $wght = $con->updated_weight == null ? $con->weight * 1000 : $con->updated_weight * 1000;
                    $mobile = $con->mobile;
                    $mobile = substr(trim($mobile), 0, 10);
                    $item_name = $con->updated_item_description != null ? $con->updated_item_description : $con->item_description;
                    $item_name = substr(trim($item_name), 0, 15);
                    $address = substr(trim($con->consignee_address), 0, 100);
                    $paymentType = strtolower($con->payment_mode) == 'cod' ? 'C' : 'P';
                    $payment_mode = strtolower(trim($con->payment_mode));
                    $data = [
                        "order_id" => "$con->awb",
                        "carrier_id" => $partnerId,
                        "warehouse_id" => $request->warehouse,
                        "return_warehouse_id" => $request->warehouse,
                        "products" => [
                            [
                                "product" => "$item_name",
                                "price" => ($payment_mode == 'cod') ? "$con->collectable_value" : "4999",
                                // "price" => ($payment_mode == 'cod') ? "$con->collectable_value" : "$con->price",
                                "amount" => "1",
                                "product_code" => "$con->awb"
                            ]
                        ],
                        "order_total" => ($payment_mode == 'cod') ? "$con->collectable_value" : "4999",
                        // "order_total" => ($payment_mode == 'cod') ? "$con->collectable_value" : "$con->price",
                        "payment_type" => "$paymentType",
                        "billing_address" => "$address",
                        "billing_address2" => "$address",
                        "billing_city" => "$con->destination_city",
                        "billing_state" => "$con->state",
                        "billing_country" => "India",
                        "billing_firstname" => "$con->consignee",
                        "billing_lastname" => "",
                        "billing_phone" => "$mobile",
                        "billing_zipcode" => "$con->pincode",
                        "shipping_address" => "$address",
                        "shipping_address2" => "$address",
                        "shipping_city" => "$con->destination_city",
                        "shipping_state" => "$con->state",
                        "shipping_country" => "India",
                        "shipping_firstname" => "$con->consignee",
                        "shipping_lastname" => "",
                        "shipping_phone" => "$mobile",
                        "shipping_zipcode" => "$con->pincode",
                        "order_weight" => "$wght",
                        "box_length" => $con->updated_length != null ? "$con->updated_length" : "$con->length",
                        "box_breadth" => $con->updated_width != null ? "$con->updated_width" : "$con->width",
                        "box_height" => $con->updated_height != null ? "$con->updated_height" : "$con->height",
                        "order_date" => \Carbon\Carbon::now()->toDateTimeString()
                    ];

                    // dd(json_encode($data));

                    $client = new Client();
                    $res = $client->get('https://app.shipway.com/api/getcarrier?carrierid=' . $request->partner, [
                        'headers' => [
                            'Content-Type' => 'application/json'
                        ],
                        'auth' => [
                            'finance@jangoes.com',
                            '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
                        ]
                    ]);

                    $finalResultsPartner = json_decode($res->getBody(), true);
                    // dd($finalResults);
                    $partnerName = $finalResultsPartner['message'][0]['name'];

                    $client = new Client();
                    $res = $client->post('https://app.shipway.com/api/v2orders', [
                        \GuzzleHttp\RequestOptions::JSON => $data,
                        'headers' => [
                            'Content-Type' => 'application/json'
                        ],
                        'auth' => [
                            'finance@jangoes.com',
                            '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
                        ]
                    ]);

                    $finalResults = json_decode($res->getBody(), true);
                    // dd($finalResults);
                    if ($finalResults['success'] == true && $finalResults['awb_response']['success'] == true) {
                        OrderUpdate::create([
                            'order_id' => $con->id,
                            'location' => Auth::user()->username,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => 'Booked',
                            'remarks' => 'Order booked'
                        ]);
                        $con->update([
                            'delivery_partner_awb' => $finalResults['awb_response']['AWB'],
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'delivery_partner' => 'Shipway - ' . $partnerName,
                            'prev_status' => '',
                            'current_status' => 'Booked',
                            'mapped_status' => 'Booked',
                            'mapped_codes' => 'PENP',
                            'remarks' => 'Order booked',
                            'warehouse_id' => $warehouse->id,
                            'label' => $finalResults['awb_response']['shipping_url']
                        ]);
                        $success[$con->awb] = "Booked";
                    } elseif ($finalResults['success'] == true && $finalResults['awb_response']['success'] == false) {
                        // var_dump($finalResults);
                        $error_messages = '';
                        foreach ($finalResults['awb_response']['error'] as $error) {
                            // echo '<br><br>' . $error;
                            $error_messages .= $error . ", ";
                        }
                        // die;
                        $errorMsgs[$con->awb] = $error_messages;
                    } elseif ($finalResults['success'] == false && $finalResults['awb_response']['success'] == true) {
                        $errorMsgs[$con->awb] = $finalResults['message'];
                    } else {
                        $errorMsgs[$con->awb] = $finalResults['message'];
                    }
                }
            }
        } else {
            return "no order were selected";
        }
        $client = new Client();
        $res = $client->get('https://app.shipway.com/api/getcarrier', [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'auth' => [
                'finance@jangoes.com',
                '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
            ]
        ]);
        $finalResults = json_decode($res->getBody(), true);
        $couriers = $finalResults['message'];
        $res2 = $client->get('https://app.shipway.com/api/getwarehouses', [
            'headers' => [
                'Content-Type' => 'application/json'
            ],
            'auth' => [
                'finance@jangoes.com',
                '9lCi30bOnS8L1u8H275MTh5EI2mqW6Po'
            ]
        ]);

        $finalResults2 = json_decode($res2->getBody(), true);
        // dd($finalResults);
        $warehouses2 = $finalResults2['message'];
        $warehousePincodes = [];
        foreach ($warehouses2 as $key => $val) {
            $warehousePincodes[] = $val['pincode'];
        }
        $consignments = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');
        if ($request->has('courier'))
            $consignments = $consignments->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');
        $consignments = $consignments->paginate(75);
        $couriers2 = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc')->distinct()->get(['pickup_location_pincode']);
        $warehouses = Warehouse::where('is_active', 1)->whereNotIn('warehouse_pincode', $warehousePincodes)->get();
        // codes to get orders and courier list ends here
        return view('assignDeliveryPartner.partnerShipway', compact('success', 'apiError', 'errorMsgs', 'couriers', 'consignments', 'warehouses', 'couriers2', 'warehouses2'));
    }

    public function printLabel(Request $request)
    {
        // echo "<pre>";
        // print_r($request->all());
        // die;

        if ($request->isMethod('post')) {
            $consignments = Order::where('current_status', 'Booked')->with(['users' => function ($query) {
                $query->with('user_preferences');
            }])->orderBy('updated_at', 'desc');

            if ($request->has('del_partner')) {
                $del_partner = $request->input('del_partner') ? implode(',', $request->input('del_partner')) : "";
                $consignments = $consignments->whereIn('delivery_partner', explode(',', $del_partner));
            }

            if ($request->has('customer_name')) {
                $customer_name = $request->input('customer_name') ? implode(',', $request->input('customer_name')) : "";
                $consignments = $consignments->whereIn('customer_name', explode(',', $customer_name));
            }

            $consignments = $consignments->paginate($request->recordPerPage);

            $customers = User::select('id','name', 'username')->where('user_type', '5')->orderBy('name')->get();

            $del_partners = Order::select('delivery_partner')->distinct()->get();

            return view('assignDeliveryPartner.printLable', compact('consignments', 'customers', 'del_partners'));
        }
        $consignments = Order::where('current_status', 'Booked')->with(['users' => function ($query) {
            $query->with('user_preferences');
        }])->orderBy('updated_at', 'desc')->paginate(10);
        // echo "<pre>"; print_r($consignments->toArray());die;
        $customers = User::select('name', 'username')->where('user_type', '5')->orderBy('name')->get();
        $del_partners = Order::select('delivery_partner')->distinct()->get();
        return view('assignDeliveryPartner.printLable', compact('consignments', 'customers', 'del_partners'));
    }

    public function doPrintLabel(Request $request)
    {
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');
        
        if (isset($request->dpAssign)) {
            $orders = DB::table('orders')
                ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
                ->whereIn('orders.id', $request->dpAssign)
                ->select('orders.*', 'warehouses.warehouse_name', 'warehouses.warehouse_address', 'warehouses.warehouse_state', 'warehouses.warehouse_city', 'warehouses.warehouse_pincode', 'warehouses.warehouse_contact')
                ->get();
            $isSmartr = true;

            foreach ($orders as $order) {
                
                $userPreferences = UserPreference::where('user_id', $order->user_id)->get(['section_name','is_visible']);
                // echo "<pre>"; print_r($userPreferences->toArray());die;
                $order->preferences = $userPreferences;
                //var_dump($order);die;
                if (strtolower(trim($order->delivery_partner)) == 'smartr') {

                    $order->org = 'DELH/BOMB';
                    $order->dst = 'PAT/BGP';

                    if ($isSmartr) {
                        $client = new Client();
                        $res = $client->post('https://api.smartr.in/api/v1/get-token/', [
                            \GuzzleHttp\RequestOptions::JSON => ['username' => 'GGNJANGOES001', 'password' => 'KizDfXx8VAIgaZkQYxgM'],
                            'verify' => false
                        ]);
                        $finalResults = json_decode($res->getBody(), true);
                        $isSmartr = false;
                    }
                    if ($finalResults['success']) {
                        $client = new Client();
                        $res = $client->get('https://api.smartr.in/api/v1/pincode/?pincode=' . $order->warehouse_pincode . ',' . $order->pincode, [
                            'headers' => [
                                'Content-Type' => 'application/json',
                                'Authorization' => 'Bearer ' . $finalResults['data']['access_token']
                            ],
                            'verify' => false
                        ]);

                        $finalResults2 = json_decode($res->getBody(), true);
                        //echo "<pre>";print_r($finalResults2);die;
                        if ($finalResults2['status']) {
                            //echo $finalResults2['data'][0]['route_code'];die;
                            if (count($finalResults2['data']) != 0) {
                                if (count($finalResults2['data']) == 2) {
                                    if ($finalResults2['data'][0]['pincode'] == $order->warehouse_pincode) {
                                        $order->org = $finalResults2['data'][0]['route_code'];
                                        $order->dst = $finalResults2['data'][1]['route_code'];
                                    } else {
                                        $order->org = $finalResults2['data'][1]['route_code'];
                                        $order->dst = $finalResults2['data'][0]['route_code'];
                                    }
                                } else {
                                    if ($finalResults2['data'][0]['pincode'] == $order->warehouse_pincode) {
                                        $order->org = $finalResults2['data'][0]['route_code'];
                                        $order->dst = 'Destination code not found';
                                    } else {
                                        $order->dst = $finalResults2['data'][0]['route_code'];
                                        $order->org = 'Origin code not found';
                                    }
                                }
                            } else {
                                $order->org = 'Origin code not found';
                                $order->dst = 'Destination code not found';
                            }
                        } else {
                            $order->org = 'Get Pincode API Error';
                            $order->dst = 'Get Pincode Error';
                        }
                    } else {
                        $order->org = 'Get Token API Error';
                        $order->dst = 'Get Token Error';
                    }
                }
            }
            // echo "<pre>"; print_r($orders->toArray()); die;
            $data['orders'] = $orders;
            $data['codes'] = ['ORG' => 'DELH/BOMB', 'DST' => 'PAT/BGP'];

            $customPaper = array(0, 0, 867.00, 583.80);

            $pdf = PDF::loadView('labels.my-label-view', $data)->setPaper($customPaper, 'landscape');

            //$pdf->setOption(['dpi' => 150, 'defaultFont' => 'sans-serif']);

            return $pdf->download('labels.pdf');
        } else {
            return "no order were selected";
        }
    }

    public function testPrintLabel()
    {
        //$consignments = Order::where('current_status', 'Booked')->get();
        $orders = DB::table('orders')
            ->join('warehouses', 'orders.warehouse_id', '=', 'warehouses.id')
            ->whereIn('orders.id', [1, 4])
            ->select('orders.*', 'warehouses.warehouse_name', 'warehouses.warehouse_address', 'warehouses.warehouse_state', 'warehouses.warehouse_city', 'warehouses.warehouse_pincode', 'warehouses.warehouse_contact')
            ->get();
        return view('labels.my-label-view', compact('orders'));
    }

    public function exportExcelAssignPartner(Request $request)
    {
        //echo "faraz";
        //die;
        ini_set('max_execution_time', 0);
        ini_set('memory_limit', '-1');
        $executionStartTime = microtime(true);

        $results = Order::where('current_status', 'Soft Data Upload')->orderBy('updated_at', 'desc');

        if ($request->has('courier'))
            $results = $results->where('pickup_location_pincode', $request->courier)->orderBy('updated_at', 'desc');


        $count = $results->count();
        return Excel::create('orders_data', function ($excel) use ($results, $executionStartTime, $request, $count) {
            $excel->sheet('data', function ($sheet) use ($results, $request) {
                $sheet->prependRow(
                    1,
                    array(
                        'Client Name',
                        'AWB',
                        'Order ID',
                        'Consignee Name',
                        'Consignee Address',
                        'Consignee City',
                        'Consignee Pincode',
                        'Consignee State',
                        'Consignee Mobile',
                        'Pickup Name',
                        'Pickup Address',
                        'Pickup City',
                        'Pickup Pincode',
                        'Pickup State',
                        'Pickup Mobile',
                        'Weight(kg)',
                        'Quantity',
                        'Declared Value',
                        'Item Description',
                        'COD Amount',
                        'Payment Mode',
                        'Length',
                        'Width',
                        'Height',
                        'Last Updated By',
                        'Last Updated At',
                        'Current Status'
                    )
                );
                $results->chunk(5000, function ($rows) use ($sheet, $request) {
                    // echo "<pre>";
                    // print_r($rows->toArray());
                    // die;
                    foreach ($rows as $row) {
                        // if ($row->warehouse == '') {
                        //     $warehouseName = '';
                        //     $warehouseAddress = '';
                        //     $warehouseCity = '';
                        //     $warehousePincode = '';
                        //     $warehouseState = '';
                        //     $warehouseMobile = '';
                        // } else {
                        //     $warehouseName = $row->warehouse->warehouse_name;
                        //     $warehouseAddress = $row->warehouse->warehouse_address;
                        //     $warehouseCity = $row->warehouse->warehouse_city;
                        //     $warehousePincode = $row->warehouse->warehouse_pincode;
                        //     $warehouseState = $row->warehouse->warehouse_state;
                        //     $warehouseMobile = $row->warehouse->warehouse_contact;
                        // }
                        $item_name = $row->updated_item_description != null ? $row->updated_item_description : $row->item_description;
                        $sheet->appendRow(
                            array(
                                $row->customer_name,
                                $row->awb,
                                $row->order_id,
                                $row->consignee,
                                $row->consignee_address,
                                $row->destination_city,
                                $row->pincode,
                                $row->state,
                                $row->mobile,
                                $row->pickup_location_name,
                                $row->pickup_location_address,
                                $row->pickup_location_city,
                                $row->pickup_location_pincode,
                                $row->pickup_location_state,
                                $row->pickup_location_contact_number,
                                $row->weight,
                                $row->pcs,
                                $row->price,
                                $item_name,
                                $row->collectable_value,
                                $row->payment_mode,
                                $row->length,
                                $row->width,
                                $row->height,
                                $row->last_updated_by,
                                $row->updated_at,
                                $row->mapped_status
                            )
                        );
                    } // foreach ($rows as $row) ends here.
                }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:AS1', function ($cells) {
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

                // Set width for multiple cells
                $sheet->setWidth(
                    array(
                        'A' => 20,
                        'B' => 20,
                        'D' => 20,
                        'E' => 20,
                        'F' => 20,
                        'G' => 20,
                        'H' => 20,
                        'I' => 20,
                        'K' => 20,
                        'L' => 20,
                        'M' => 20,
                        'N' => 20,
                        'O' => 20,
                        'P' => 20,
                        'Q' => 20,
                        'R' => 20,
                        'S' => 20,
                        'T' => 20,
                        'U' => 50,
                        'W' => 28,
                        'X' => 20,
                        'Y' => 50,
                        'Z' => 20,
                        'AA' => 20,
                        'AB' => 20,
                        'AC' => 20,
                        'AD' => 40,
                        'AE' => 40,
                        'AF' => 40,
                        'AG' => 70,
                        'AH' => 40,
                        'AI' => 40,
                    )
                );
            }); // $excel->sheet('consignments', function($sheet) use ($results) ends here.
            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
            //Log::info('Export order script took ' . $seconds . ' secs to execute.');
            $logMsg = $count . ' orders exported. List order export script took ' . $seconds . ' secs to execute.';
            $log = [$logMsg];
            $orderLog = new Logger('Orders');
            $orderLog->pushHandler(new StreamHandler(storage_path('app/logs/assign_to_psrtner_export.log')), Logger::INFO);
            $orderLog->info('Orders Export', $log);
        })->download('csv'); // Excel::create('hub_shipments_data', function($excel) use ($results,$executionStartTime) ends here.

    }
    
    public function courierPriority(){
        $couriers = AggrDeliveryPartner::where('is_active', 1)->orderBy('position')->get();
        return view('assignDeliveryPartner.courierPriority', compact('couriers'));
    }

    public function labelConfig(Request $request)
{
    if ($request->isMethod('get')) {
        // Fetch customers with their preferences
        $customers = User::where('user_type', 5)
            ->with('user_preferences')
            ->orderBy('name')
            ->get(['name', 'id']);

        return view('assignDeliveryPartner.labelConfig', compact('customers'));
    }

    if ($request->isMethod('post')) {
        // Validate the input structure
        $preferences = $request->input('preferences', []); 

        foreach ($preferences as $userName => $sections) {
            // Find user by name (to map userId) for saving preferences
            $user = User::where('name', $userName)->first();

            if ($user) {
                foreach ($sections as $section => $isVisible) {
                    // Update or create user preferences
                    UserPreference::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'section' => $section,
                        ],
                        [
                            'is_visible' => $isVisible,
                        ]
                    );
                }
            }
        }

        // Redirect back with a success message
        return redirect()->back()->with('success', 'Preferences saved successfully!');
    }

    return abort(405, 'Method Not Allowed');
}

}
