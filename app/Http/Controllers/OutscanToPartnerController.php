<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Drs;
use App\User;
use DB;
use App\DpPincode;
use GuzzleHttp\Client;
use Auth;

class OutscanToPartnerController extends Controller
{
	public function __construct()
	{
		$this->middleware('auth');
	}

	public function outToPartner(Request $request)
	{
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '1024M');
		$method = $request->method();

		if ($request->isMethod('get')) {
			return view('outScanToPartner.partner');
		} else {
			$awbs = preg_split("/(\r\n|\n|\r)/", $request->txtwaybill);
			$success = $notfounds = $errorMsgs = $apiError = array();
			foreach ($awbs as $awb) {
				$consignment = Consignment::where('awb', 'like', $awb)->first();
				//echo "<pre>";print_r($consignment->toArray());die;
				if ($consignment) {
					if ($consignment->current_status == \Config::get('constants.inScanhub')) {

						$mobile = $consignment->mobile;
						$mobile = substr(trim($mobile), 0, 10);

						if (trim($request->partner) == 'Delhivery') {
							$data = 'format=json&data={
						  "shipments": [{
						    "add": "' . trim($consignment->consignee_address) . '",
						    "address_type": "home",
						    "phone": "' . $mobile . '",
						    "payment_mode": "' . trim($consignment->payment_mode) . '",
						    "name": "ASNM Care",
						   	"pin": ' . trim($consignment->pincode) . ',
						    "order": "' . trim($consignment->awb) . '",

						    "consignee_gst_amount": "",
						    "integrated_gst_amount": "",
						    "ewbn": "",
						    "consignee_gst_tin": "",
						    "seller_gst_tin": "",
						    "client_gst_tin": "",
						    "hsn_code": "",
						    "gst_cess_amount": "",

						    "client": "ASNMSURFACE-B2C",
						    "tax_value": "",
						    "seller_tin": "",
						    "seller_gst_amount": "",
						    "seller_inv": "",
						    "city": "",
						    "commodity_value": "",
						    "weight": "",
						    "return_state": "",
						    "document_number": "",
						    "od_distance": "",
						    "sales_tax_form_ack_no": "",
						    "document_type": "",
						    "seller_cst": "",
						    "seller_name": "",
						    "fragile_shipment": "false",
						    "return_city": "' . trim($consignment->inscan_by) . '",
						    "return_phone": "1234567890",
						    "shipment_height": 10,
						    "shipment_width": 11,
						    "shipment_length": 12,
						    "category_of_goods": "categoryofgoods",
						    "cod_amount": ' . trim($consignment->collectable_value) . ',
						    "return_country": "returncountry",
						    "document_date": "for ewaybill-datetime,mandatory in case of ewbn",
						    "taxable_amount": "for ewaybill-taxable_amount in case of multiple items only",
						    "products_desc": "for ewaybill-mandatory,incase of intra-state required only",
						    "state": "' . trim($consignment->destination_city) . '",
						    "dangerous_good": "False",
						    "waybill": "",
						    "consignee_tin": "consigneetin",
						    "order_date": "' . \Carbon\Carbon::now() . '",
						    "return_add": "returnaddress",
						    "total_amount": ' . trim($consignment->price) . ',
						    "seller_add": "selleradd",
						    "country": "India",
						    "return_pin": "110025",
						    "return_name": "name",
						    "supply_sub_type": "for ewaybill-supply_sub_type,mandatory in case of ewbn",
						    "plastic_packaging" :"true",
						    "quantity": "' . trim($consignment->pcs) . '"
						  }],
						  "pickup_location": {
						    "name": "ASNM SURFACE",
						    "city": "New Delhi",
						    "pin": "pin-code",
						    "country": "India",
						    "phone": "9718253372",
						    "add": "address-of-warehouse"
						  }
						}';
							// echo $data;
							// die;
							$client = new Client();
							$res = $client->post('https://staging-express.delhivery.com/api/cmu/create.json', [
								'body' => $data,
								'headers' => [
									'Content-Type' => 'application/json',
									'Authorization' => 'Token 2427f8b0c91c4c4196a71638ac9b1b10d1f53f52'
								]
							]);
							echo "<pre>";
							$finalResults = json_decode($res->getBody());
							print_r($finalResults->packages[0]->status);
							if ($finalResults->packages[0]->status == 'Fail')
								echo $finalResults->packages[0]->remarks[0];
							else {
								if ($finalResults->packages[0]->remarks[0] == '')
									echo "empty string";
								else
									echo "blank space";
							}
							die('faraz');
							$finalResults = json_decode($res->getBody());
							/*if(strtolower(trim(Auth::user()->branch)) == 'securaexmover')
							echo "<pre>";print_r($finalResults->response);die('faraz');*/
							if (isset($finalResults->response[0]->success) && $finalResults->response[0]->success == 'Uploaded.') {
								if (trim($consignment->branch) == "TBA" || trim($consignment->branch) == "NA" || trim($consignment->branch) == "Other") {
									$pcode = trim($consignment->pincode);
									//echo $pcode;die;
									//DB::enableQueryLog();

									$result = User::where('user_type', '9')->where('name', $request->partner)->where('is_active', 1)->where('is_searchable', 1)->with(array('dp_pincodes' => function ($q) use ($pcode) {
										$q->select('id', 'branch', 'user_id')->where('pincode', $pcode);
										//echo "<pre>";print_r($query->toArray());die("khan"); 
									}))->orderBy('updated_at', 'desc')->first();
									//dd(DB::getQueryLog());
									//echo "<pre>";print_r($result->toArray());die("test");
									$brnch = $result->dp_pincodes[0]->branch;
								} else {
									$brnch = $consignment->branch;
								}
								//echo $brnch;die;
								if (trim(Auth::user()->username) == 'aman-hub-indore') {
									ConsignmentUpdate::create([
										'consignment_id' => $consignment->id,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'location' => 'Indore',
										'last_updated_by' => Auth::user()->username,
										'current_status' => \Config::get('constants.outForDP'),
										'remarks' => ''
									]);
								} else {
									ConsignmentUpdate::create([
										'consignment_id' => $consignment->id,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'location' => (Auth::user()->username == "faisal-hub") ? 'Mumbai' : 'New Delhi',
										'last_updated_by' => Auth::user()->username,
										'current_status' => \Config::get('constants.outForDP'),
										'remarks' => ''
									]);
								}

								Consignment::where('id', $consignment->id)
									->update([
										'delivery_partner_awb' => $finalResults->response[0]->awbno,
										'delivery_partner' => $request->partner,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username,
										'current_status' => \Config::get('constants.outForDP'),
										'prev_status' => \Config::get('constants.inScanhub'),
										'branch' => $brnch,
										'first_attempt_date' => \Carbon\Carbon::now()->toDateString()
									]);

								$success[$awb] = $request->partner;
							} else {
								$apiError[$awb] = $finalResults->response[0]->error;
								//echo "<pre>";print_r($apiError);die('faraz');
							}
						} elseif ($request->partner == 'Online Express') { //faraz 
							//echo "<pre>";print_r($consignment->toArray());die; 


							if (trim($consignment->customer_name) == "SHDL") {
								$c_user = "SECURAEX MOVER PRIVATE LIMITED(Jiva Ayurveda)";
								$c_clientName = "SECURAEX MOVER PRIVATE LIMITED(Jiva Ayurveda)";
								$c_authUser = "SECURAEX MOVER PRIVATE LIMITED(Jiva Ayurveda)";
								$c_authPass = "4879fcc05d0681841e0aba3f275d227e";
							} elseif (trim($consignment->customer_name) == "1MG") {
								$c_user = "SECURAEX MOVER PRIVATE LIMITED (1MG)";
								$c_clientName = "SECURAEX MOVER PRIVATE LIMITED (1MG)";
								$c_authUser = "SECURAEX MOVER PRIVATE LIMITED (1MG)";
								$c_authPass = "c3f2beea393b87abec9518dd0a0e7aa9";
							} elseif (strtolower(trim($consignment->customer_name)) == "abstract internet") {
								$c_user = "SECURAEX MOVER PRIVATE LIMITED(Abstractinternet)";
								$c_clientName = "SECURAEX MOVER PRIVATE LIMITED(Abstractinternet)";
								$c_authUser = "SECURAEX MOVER PRIVATE LIMITED(Abstractinternet)";
								$c_authPass = "191606aeff40aff7da39a8399579207f";
							} else {
								$c_user = "SECURAEX MOVER PRIVATE LIMITED";
								$c_clientName = "SECURAEX MOVER PRIVATE LIMITED";
								$c_authUser = "SECURAEX MOVER PRIVATE LIMITED";
								$c_authPass = "f7684c08c71213231623e8def5aaaf88";
							}
							$data = array(
								"type" => "regular",
								"result" => [array(
									"AWB NO" => $consignment->awb,
									"REFRENCE NO" => ($consignment->order_id != '' || $consignment->order_id != null) ? $consignment->order_id : $consignment->awb,
									"SKU CODE" => "dummmy SKU",
									"CLIENT NAME" => $c_clientName,
									"CONSIGNEE NAME" => $consignment->consignee,
									"ADDRESS" => $consignment->consignee_address,
									"ORIGIN" => "Delhi",
									"DESTINATION" => $consignment->destination_city,
									"PINCODE" => $consignment->pincode,
									"MOBILE NO" => $mobile,
									"MODE" => $consignment->payment_mode,
									"WEIGHT" => $consignment->weight,
									"DECLARE VALUE" => $consignment->price,
									"CALLECTABLE AMOUNT" => $consignment->collectable_value,
									"BOOKING DATE" => \Carbon\Carbon::now()->toDateString(),
									"QUANTITY" => $consignment->pcs,
									"DELIVERY DATE" => "",
									"HUB ADDRESS" => "New Delhi",
								)],
								"branch_id" => "1",
								"user" => $c_user,
								"from_api" => "y",
							);

							$data = json_encode($data);
							//echo "<pre>"; print_r($data);die;
							$client = new Client();
							$res = $client->post('http://onlinexpress.co.in/admin/services/booking', [
								'headers' => [
									'Content-Type' => 'application/json',
									'AUTH_USER' => $c_authUser,
									'AUTH_PW' => $c_authPass
								],
								'body' => $data
							]);
							//die("khan2");
							//echo "<pre>";print_r(json_decode($res->getBody()));die('faraz');
							$finalResults = json_decode($res->getBody());

							//echo $finalResults->failedDetails[0];die;
							//echo "<pre>";print_r($finalResults);die('khan');
							/*if(Auth::user()->username == 'pune-maharashtra')
						echo "<pre>";print_r($finalResults);die('faraz');*/
							if (isset($finalResults->success) && $finalResults->success == "1") {
								if (trim($consignment->branch) == "TBA" || trim($consignment->branch) == "NA" || trim($consignment->branch) == "Other") {
									$pcode = trim($consignment->pincode);
									//echo $pcode;die;
									//DB::enableQueryLog();

									$result = User::where('user_type', '9')->where('name', $request->partner)->where('is_active', 1)->where('is_searchable', 1)->with(array('dp_pincodes' => function ($q) use ($pcode) {
										$q->select('id', 'branch', 'user_id')->where('pincode', $pcode);
										//echo "<pre>";print_r($query->toArray());die("khan"); 
									}))->orderBy('updated_at', 'desc')->first();
									//dd(DB::getQueryLog());
									//echo "<pre>";print_r($result->toArray());
									if (isset($result->dp_pincodes) && count($result->dp_pincodes) >= 1)
										$brnch = $result->dp_pincodes[0]->branch;
									else
										$brnch = $consignment->branch;

									//echo "<br>".$brnch; die("khan");
								} else {
									$brnch = $consignment->branch;
								}
								//echo $brnch;die('faraz');
								ConsignmentUpdate::create([
									'consignment_id' => $consignment->id,
									'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
									'location' => (Auth::user()->username == "faisal-hub") ? 'Mumbai' : 'New Delhi',
									'last_updated_by' => Auth::user()->username,
									'current_status' => \Config::get('constants.outForDP'),
									'bag_code' => $consignment->bag_code,
									'remarks' => ''
								]);

								Consignment::where('id', $consignment->id)
									->update([
										'delivery_partner' => $request->partner,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username,
										'current_status' => \Config::get('constants.outForDP'),
										'prev_status' => \Config::get('constants.inScanbranch'),
										'bag_code'        => $consignment->bag_code,
										'bag_id'          => $consignment->bag_id,
										'branch' => $brnch
									]);
								$success[$awb] = $request->partner;
							} elseif (isset($finalResults->failed) && $finalResults->failed == "1") { //die("khan3");
								$mssg = substr($finalResults->failedDetails[0], strpos($finalResults->failedDetails[0], "-") + 2);
								$apiError[$awb] = 'API Error - ' . $mssg;
							} else {
								$apiError[$awb] = 'Unknown API Error';
							}
						} // elseif($request->partner == 'Online Express') ENDS here
						else {
							$client = new Client();
							$strLen = strlen($consignment->item_description);

							$data = array(
								[
									'Awbno' => $consignment->awb,
									'brand_name' => ($strLen > 90) ? substr($consignment->item_description, 0, 80) : $consignment->item_description,
									'product_name' => ($strLen > 90) ? substr($consignment->item_description, 0, 80) : $consignment->item_description,
									'Order_ID' => $consignment->order_id,
									'Drop_City' => $consignment->destination_city,
									'Drop_State' => $consignment->destination_city,
									'Drop_Address' => $consignment->consignee_address,
									'Drop_Landmark' => "N/A",
									'Drop_Pincode' => $consignment->pincode,
									'Drop_Phoneno' => $mobile,
									'Drop_Alt_Phoneno' => $mobile,
									'Drop_Name' => $consignment->consignee,
									'Drop_Emailid' => "N/A",
									'Pickup_City' => "New Delhi",
									'Pickup_State' => "Delhi",
									'Pickup_Address' => "Sector 19 B, Dwarka",
									'Pickup_Landmark' => "Dwarka",
									'Pickup_Pincode' => "110075",
									'Pickup_Phoneno' => "9818354141",
									'Pickup_Alt_Phoneno' => "9818354141",
									'Pickup_Name' => "Subhrajyoti Mishra",
									'Pickup_Emailid' => "subhrajyoti@securaex.com",
									'ServiceType' => ($consignment->payment_mode == "COD") ? "COD" : "PAID",
									'Schedule_date' => \Carbon\Carbon::now()->toDateString(),
									'From_Time' => "10:35",
									'To_Time' => "10:35",
									"Secret_code" => "12345",
									'Reference_id' => $consignment->order_id,
									'Shipment_value' => $consignment->collectable_value,
									'Length' => "1",
									'Breadth' => "1",
									'Height' => "1",
									'Weight' => ($consignment->weight < 0.26) ? "1" : $consignment->weight,
									'Quantity' => $consignment->pcs,
								]
							);

							$data = json_encode($data);
							//echo "<pre>";print_r($data);die;
							$res = $client->post(
								'http://123.108.45.4/Securaex_API/api/Product',
								[
									'headers' => [
										'Content-Type' => 'application/json',
									],

									'body' => $data, // or 'json' => [...]
								]
							);
							//echo gettype ($res->getBody());die;
							$finalResults = json_decode($res->getBody());
							$finalResults = json_decode($finalResults);
							//echo gettype ( $finalResults );die;
							//echo "<pre>";print_r($finalResults[0]->status);die;

							if (isset($finalResults[0]->status) && $finalResults[0]->status == "Accepted") {
								if (trim($consignment->branch) == "TBA" || trim($consignment->branch) == "NA" || trim($consignment->branch) == "Other") {
									$pcode = trim($consignment->pincode);
									//echo $pcode;die;
									//DB::enableQueryLog();

									$result = User::where('user_type', '9')->where('name', $request->partner)->where('is_active', 1)->where('is_searchable', 1)->with(array('dp_pincodes' => function ($q) use ($pcode) {
										$q->select('id', 'branch', 'user_id')->where('pincode', $pcode);
										//echo "<pre>";print_r($query->toArray());die("khan"); 
									}))->orderBy('updated_at', 'desc')->first();
									//dd(DB::getQueryLog());
									//echo "<pre>";print_r($result->toArray());die("test");
									$brnch = $result->dp_pincodes[0]->branch;
								} else {
									$brnch = $consignment->branch;
								}

								ConsignmentUpdate::create([
									'consignment_id' => $consignment->id,
									'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
									'location' => (Auth::user()->username == "faisal-hub") ? 'Mumbai' : 'New Delhi',
									'last_updated_by' => Auth::user()->username,
									'current_status' => \Config::get('constants.outForDP'),
									'bag_code' => $consignment->bag_code,
									'remarks' => ''
								]);

								Consignment::where('id', $consignment->id)
									->update([
										'delivery_partner' => $request->partner,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username,
										'current_status' => \Config::get('constants.outForDP'),
										'prev_status' => \Config::get('constants.inScanbranch'),
										'bag_code'        => $consignment->bag_code,
										'bag_id'          => $consignment->bag_id,
										'branch' => $brnch
									]);
								$success[$awb] = $request->partner;
							} elseif (isset($finalResults[0]->status) && $finalResults[0]->status != "Accepted") {
								$apiError[$awb] = 'API Error - ' . $finalResults[0]->reason;
							} else
								$apiError[$awb] = 'Unknown API Error';
						} // else($request->partner == 'Online Express') ENDS here
					} // if($consignment->current_status == \Config::get('constants.inScanhub')) ENDS Here
					else
						$errorMsgs[] = $awb;
				} // if($consignment) ENDS Here
				else
					$notfounds[] =	$awb;
			} // foreach($awbs as $awb) ENDS Here
			return view('outScanToPartner.partner', compact('success', 'apiError', 'errorMsgs', 'notfounds'));
		} //if ($request->isMethod('get')) ELSE ends here
	} // public function outToPartner(Request $request) ENDS Here
} // Main class ENDS Here
