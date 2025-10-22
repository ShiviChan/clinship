<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ReverseConsignment;
use App\Drs;
use App\Bag;
use App\Warehouse;
use App\User;
use App\LastScan;
use App\ReverseDrs;
use GuzzleHttp\Client;
use App\DeliveryPartner;
use DB;
use App\ConsignmentUpdate;
use App\RtoBag;
use Illuminate\Support\Facades\Auth;
use App\Order;
use App\OrderUpdate;
use App\AggrDeliveryPartner;

class AjaxController extends Controller
{
	//

	public function searchConsignments(Request $request)
	{
		//echo $request->keywords; die("faraz");
		//$field = ($request->param == 'drd') ? 'data_received_date' : 'awb';
		$values = explode(' ', $request->keywords);
		//print_r($values);die;
		//DB::enableQueryLog();

		$consignments = Consignment::select('id', 'awb', 'customer_name', 'payment_mode', 'collectable_value', 'pincode', 'current_status', 'last_updated_by', 'branch', 'drs_id', 'no_of_attempts', 'rto_reason', 'is_locked', 'created_at', 'updated_at')->with(
			array(
				'drs' => function ($query) {
					$query->select('id', 'delivery_boy');
				}
			)
		)->whereIn('awb', $values)->paginate(10);
		//dd(DB::getQueryLog());

		return view('ajax.consignments-table', compact('consignments', 'field', 'value'));
	}

	public function loadOrderDashboardGraphs(Request $request)
	{
		//echo $request->keywords; die("faraz");
		$dateRange = explode(' - ', $request->keywords);
		$from_date = $dateRange[0];
		$to_date = $dateRange[1];
		//echo ''. $from_date .'//'. $to_date;die;

		$totalBooked = Order::whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$booked = Order::where('mapped_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$bookedPercent = $totalBooked == 0 ? 0 : ($booked / $totalBooked) * 100;

		// $totalReadyForPickup = Order::whereHas('order_updates', function($query) {
		// 	$query->where('current_status', 'like', 'Booked');
		// })->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$readyForPickup = Order::where('mapped_status', 'like', 'Booked')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$readyForPickupPercent = $totalBooked == 0 ? 0 : ($readyForPickup / $totalBooked) * 100;

		// $totalInTransit = Order::whereHas('order_updates', function($query) {
		// 	$query->where('current_status', 'like', 'In Transit');
		// })->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$inTransitPercent = $totalBooked == 0 ? 0 : ($inTransit / $totalBooked) * 100;

		// $totalOfd = Order::whereHas('order_updates', function($query) {
		// 	$query->where('current_status', 'like', 'Out for Delivery');
		// })->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$ofd = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$ofdPercent = $totalBooked == 0 ? 0 : ($ofd / $totalBooked) * 100;

		// $totalDelivered = Order::whereHas('order_updates', function($query) {
		// 	$query->where('current_status', 'like', 'Delivered');
		// })->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$deliveredPercent = $totalBooked == 0 ? 0 : ($delivered / $totalBooked) * 100;

		// $totalUndelivered = Order::whereHas('order_updates', function($query) {
		// 	$query->where('current_status', 'like', 'Undelivered');
		// })->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$undeliveredPercent = $totalBooked == 0 ? 0 : ($undelivered / $totalBooked) * 100;

		// $totalRto = Order::whereHas('order_updates', function($query) {
		// 	$query->where('current_status', 'like', 'RTO In Transit');
		// })->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$rto = Order::where('rto_initiated', 1)->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$rtoPercent = $totalBooked == 0 ? 0 : ($rto / $totalBooked) * 100;

		$totalCodOrders = Order::where('payment_mode', 'like', 'COD')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$totalPrepaidOrders = Order::where('payment_mode', 'like', 'Prepaid')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$totalCodToBeRemitted = Order::whereNull('cod_remittance_id')->where('payment_mode', 'like', 'COD')->where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();
		$totalCodRemitted = Order::whereNotNull('cod_remittance_id')->where('payment_mode', 'like', 'COD')->where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $from_date)->whereDate('created_at', '<=', $to_date)->count();

		$last30DaysFirstDate = \Carbon\Carbon::today()->subDays(30)->toDateString();
		$last30DaysLastDate = \Carbon\Carbon::today()->toDateString();

		$data = [
			'totalBooked' => $totalBooked,
			'booked' => $booked,
			'bookedPercent' => $bookedPercent,
			// 'totalReadyForPickup' => $totalReadyForPickup,
			'readyForPickup' => $readyForPickup,
			'readyForPickupPercent' => $readyForPickupPercent,
			// 'totalInTransit' => $totalInTransit,
			'inTransit' => $inTransit,
			'inTransitPercent' => $inTransitPercent,
			// 'totalOfd' => $totalOfd,
			'ofd' => $ofd,
			'ofdPercent' => $ofdPercent,
			// 'totalDelivered' => $totalDelivered,
			'delivered' => $delivered,
			'deliveredPercent' => $deliveredPercent,
			// 'totalUndelivered' => $totalUndelivered,
			'undelivered' => $undelivered,
			'undeliveredPercent' => $undeliveredPercent,
			// 'totalRto' => $totalRto,
			'rto' => $rto,
			'rtoPercent' => $rtoPercent,
			'totalCodOrders' => $totalCodOrders,
			'totalPrepaidOrders' => $totalPrepaidOrders,
			'totalCodToBeRemitted' => $totalCodToBeRemitted,
			'totalCodRemitted' => $totalCodRemitted,
			'last30DaysFirstDate' => $last30DaysFirstDate,
			'last30DaysLastDate' => $last30DaysLastDate
		];
		//return json_encode($data);
		return view('order-dashboard-graphs', compact('data'));
	}

	public function searchOrders(Request $request)
	{
		$values = explode(' ', $request->keywords);
		$consignments = Order::whereIn('awb', $values)->orWhereIn('delivery_partner_awb', $values)->paginate(100);
		return view('ajax.orders-table', compact('consignments', 'values'));
	}
	public function searchOrdersToAssign(Request $request)
	{
		$values = explode(' ', $request->keywords);
		$consignments = Order::whereIn('awb', $values)->orWhereIn('delivery_partner_awb', $values)->paginate(100);
		$warehouses = Warehouse::where('is_active', 1)->get();
		return view('ajax.orders-to-assign-table', compact('consignments', 'value', 'warehouses'));
	}
	public function searchOrdersToAssignNimbus(Request $request)
	{
		$values = explode(' ', $request->keywords);
		$consignments = Order::whereIn('awb', $values)->orWhereIn('delivery_partner_awb', $values)->paginate(100);
		$warehouses = Warehouse::where('is_active', 1)->get();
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
		return view('ajax.orders-to-assign-nimbus-table', compact('consignments', 'value', 'warehouses', 'couriers'));
	}

	public function searchOrdersToAssignShipway(Request $request)
	{
		$values = explode(' ', $request->keywords);
		$consignments = Order::whereIn('awb', $values)->orWhereIn('delivery_partner_awb', $values)->paginate(100);
		$warehouses = Warehouse::where('is_active', 1)->get();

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
		$warehouses = Warehouse::where('is_active', 1)->whereNotIn('warehouse_pincode', $warehousePincodes)->get();
		return view('ajax.orders-to-assign-shipway-table', compact('consignments', 'value', 'warehouses', 'couriers', 'warehouses2'));
	}

	public function printOrders(Request $request)
	{
		//echo $request->keywords; die("faraz");
		//$field = ($request->param == 'drd') ? 'data_received_date' : 'awb';
		$values = explode(' ', $request->keywords);
		//print_r($values);die;
		//DB::enableQueryLog();
		//$tmp= implode("', '", $values);


		$consignments = Order::whereIn('awb', $values)->orderByRaw('FIELD(awb, \'' . implode("', '", $values) . '\')')->paginate(500);
		//dd(DB::getQueryLog());

		return view('ajax.print-orders-table', compact('consignments', 'field', 'value'));
	}

	public function searchReverseConsignments(Request $request)
	{

		$field = ($request->param == 'drd') ? 'data_received_date' : 'awb';
		$value = $request->keywords;
		$consignments = ReverseConsignment::where($field, 'like', '%' . $request->keywords . '%')->paginate(10);
		$dev_boy = array();
		foreach ($consignments as $result) {
			$temp = ReverseDrs::select('delivery_boy')->where('id', $result->drs_id)->first();
			if ($temp)
				$dev_boy[] = $temp->delivery_boy;
			else
				$dev_boy[] = "";
		}

		//$consignment = Consignment::findorFail($request->keyword);
		return view('ajax.reverse-consignments-table', compact('consignments', 'dev_boy', 'field', 'value'));
	}

	/*public function verifyConsignment(Request $request){
																																																	 dd($request->keywords);
																																																	  $consignments = Consignment::where('awb', 'like', '%' . $request->keywords . '%')->first();
																																																	  $consignments = Consignment::where('awb', $request->keywords)->first();
																																																	 echo "faraz"; die;
																																																	 if ($consignments) {

																																																		 if($consignments->current_status != \Config::get('constants.softDataupload')):
																																																		 
																																																			 return response()->json(['status' => 'error' ,'message' => 'AWB NO : ' . $request->keywords .  ' is already scanned !']);         	
																																																					 
																																																		 endif;

																																																		 return response()->json(['status' => 'success' ,'data' => $consignments->toArray()]); 
																																																	 
																																																	 }else{
																																																		 return response()->json(['status' => 'error' ,'message' => 'AWB NO : ' . $request->keywords .  ' not found !']);         	
																																																	 }

																																																 }*/


	public function verifyConsignment(Request $request)
	{
		//dd($request->keywords);
		$awbs = array_map("trim", preg_split("/(\r\n|\n|\r)/", $request->keywords));
		//echo "<pre>";print_r($awbs);
		$consignments = Consignment::select('id', 'awb', 'current_status', 'prev_status', 'remarks', 'created_at', 'customer_name', 'pincode', 'branch', 'payment_mode', 'bag_id')->whereIn('awb', $awbs)->get();


		//echo "<pre>"; print_r($awbs); die;
		$founds = $notFounds = $alreadyScanneds = $cancelled = $temp = array();
		$cons_count = 0;
		$rto = array();
		//$data = array();
		if (!$consignments->isEmpty()) {
			$i = 1;
			foreach ($consignments as $consignment) {
				if ($i == 1)
					$cons_count = Consignment::where('bag_id', $consignment->bag_id)->count();

				$temp[] = $consignment->awb;
				//echo $consignment->prev_status;die;
				if (($consignment->current_status == \Config::get('constants.softDataupload') && $consignment->prev_status == '') || ($consignment->current_status == \Config::get('constants.shipmentPickedUp') && $consignment->prev_status == \Config::get('constants.outForPickup')) || ($consignment->current_status == \Config::get('constants.bagVerifiedHub') && $consignment->prev_status == \Config::get('constants.inTransitHub')) || ($consignment->current_status == \Config::get('constants.outForPickup') && $consignment->prev_status == \Config::get('constants.softDataupload')))
					//$alreadyScanneds[]=$awb;
					$founds[] = $consignment;
				elseif ($consignment->current_status == \Config::get('constants.deliveryStatus3') && trim($consignment->remarks) == 'Order Cancelled By Client') {
					$cancelled[] = $consignment->awb;
				} elseif ($consignment->current_status == 'Process to be RTO' && $consignment->prev_status == 'Undelivered') {
					$rto[] = $consignment->awb;
				} else {
					$alreadyScanneds[] = $consignment->awb;
					$lastScan = LastScan::where('awb', $consignment->awb)->get();
					if ($lastScan->isEmpty()) {
						$scan = new LastScan;
						$scan->awb = $consignment->awb;
						$scan->branch = Auth::user()->branch;
						$scan->last_updated_by = Auth::user()->username;
						$scan->save();
					} else {
						LastScan::where('awb', $consignment->awb)->update(['branch' => Auth::user()->branch, 'last_updated_by' => Auth::user()->username]);
					}
				}

				$i++;
			}
		} else {
			$notFounds = $awbs;
		}

		if (!empty($temp))
			$notFounds = array_diff($awbs, $temp);


		return response()->json(['status' => 'success', 'alreadyScanneds' => $alreadyScanneds, 'founds' => $founds, 'notFounds' => $notFounds, 'cancelled' => $cancelled, 'cons_count' => $cons_count, 'rto' => $rto]);
	}

	public function verifySingleConsignment(Request $request)
	{

		$awbs = array_map("trim", preg_split("/(\r\n|\n|\r)/", $request->keywords));
		// echo "<pre>";print_r($awbs);
		$consignments = Consignment::select('id', 'awb', 'current_status', 'prev_status', 'remarks', 'created_at', 'customer_name', 'pincode', 'branch', 'payment_mode', 'bag_id')->whereIn('awb', $awbs)->get();

		$sddPincodes = array('110005', '110008', '110015', '110027', '110060', '110055', '110028', '110007', '110009', '110033', '110034', '110035', '110052', '110088', '110054', '110084', '110085', '110089', '110036', '110042', '110018', '110026', '110041', '110063', '110086', '110087', '110056', '110081', '110083', '110017', '110016', '110030', '110074', '110070', '110029', '110049', '110062', '110080', '110021', '110022', '110023', '110057', '110066', '110067', '110068', '110078', '110059', '110043', '110058', '110075', '110077', '110045', '110010', '110038', '110046', '110061', '110071', '122002', '122006', '122007', '122008', '122009', '122010', '122011', '122015', '122016', '122017', '122018', '122019', '122022', '122010');


		//echo "<pre>"; print_r($awbs); die;
		$founds = $notFounds = $alreadyScanneds = $cancelled = $temp = $anotherStatus = array();
		$cons_count = 0;
		$rto = array();
		//$data = array();
		if (!$consignments->isEmpty()) {
			$i = 1;
			foreach ($consignments as $consignment) {
				if ($i == 1)
					$cons_count = Consignment::where('bag_id', $consignment->bag_id)->count();

				$temp[] = $consignment->awb;
				//echo $consignment->prev_status;die;
				if (($consignment->current_status == \Config::get('constants.softDataupload') && $consignment->prev_status == '') || ($consignment->current_status == \Config::get('constants.shipmentPickedUp') && $consignment->prev_status == \Config::get('constants.outForPickup')) || ($consignment->current_status == \Config::get('constants.bagVerifiedHub') && $consignment->prev_status == \Config::get('constants.inTransitHub')) || ($consignment->current_status == \Config::get('constants.outForPickup') && $consignment->prev_status == \Config::get('constants.softDataupload'))) {
					// $alreadyScanneds[]=$awb;
					ConsignmentUpdate::create([
						'consignment_id' => $consignment->id,
						'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
						'location' => Auth::user()->branch,
						'last_updated_by' => Auth::user()->username,
						'current_status' => ($consignment->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub'),
						'bag_code' => ($consignment->transit_to_hub == 1) ? $consignment->bag_code : null,
						//'drs_code' => ''
					]);
					// $consignment = Consignment::findorFail($consignment->id);
					Consignment::where('id', $consignment->id)
						->update([
							'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
							'last_updated_by' => Auth::user()->username,
							'prev_status' => trim($consignment->current_status),
							'current_status' => ($consignment->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub'),
							'inscan_date' => ($consignment->transit_to_hub == 1) ? $consignment->inscan_date : \Carbon\Carbon::now(),
							'inscan_by' => ($consignment->transit_to_hub == 1) ? $consignment->inscan_by : Auth::user()->username,
							'shipment_type' => in_array($consignment->pincode, $sddPincodes) ? "SDD" : null,
						]);

					$tempConsignments = Consignment::select('id', 'awb', 'current_status', 'prev_status', 'remarks', 'created_at', 'customer_name', 'pincode', 'branch', 'payment_mode', 'bag_id')->where('awb', $consignment->awb)->first();
					$founds[] = $tempConsignments;


					if (strtolower(trim($consignment->customer_name)) == "1mghs" || strtolower(trim($consignment->customer_name)) == "prpl" || strtolower(trim($consignment->customer_name)) == "shcs" || strtolower(trim($consignment->customer_name)) == "pckr" || strtolower(trim($consignment->customer_name)) == "nyka") {
						$pushToClientData[] = [
							'awb' => $tempConsignments->awb,
							'current_status' => ($tempConsignments->transit_to_hub == 1) ? \Config::get('constants.receivedAthub') : \Config::get('constants.inScanhub'),
							'remarks' => $tempConsignments->remarks,
							'customer_name' => $tempConsignments->customer_name,
							'updatedBy' => Auth::user()->username,
							'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
							'location' => Auth::user()->branch,
							'to_location' => $consignment->branch,
						];
					}

					if (isset($pushToClientData)) {
						$rawdata = json_encode($pushToClientData);
						DB::table('client_api_scheduler')->insert([
							'raw_data' => $rawdata,
							'updated_by' => Auth::user()->branch
						]);
					}

					return response()->json(['status' => 'success', 'alreadyScanneds' => $alreadyScanneds, 'founds' => $founds, 'notFounds' => $notFounds, 'cancelled' => $cancelled, 'cons_count' => $cons_count, 'rto' => $rto]);
				} else {
					$tempConsignments = Consignment::select('id', 'awb', 'current_status', 'prev_status', 'remarks', 'created_at', 'customer_name', 'pincode', 'branch', 'payment_mode', 'bag_id')->where('awb', $consignment->awb)->first();
					$anotherStatus[] = $consignment->awb . ' => ' . $tempConsignments->current_status;
					return response()->json(['status' => 'success', 'alreadyScanneds' => $alreadyScanneds, 'founds' => $founds, 'notFounds' => $notFounds, 'cancelled' => $cancelled, 'cons_count' => $cons_count, 'rto' => $rto, 'anotherStatus' => $anotherStatus]);
				}
				$i++;
			}
		} else {
			$notFounds = $awbs;
			return response()->json(['status' => 'success', 'alreadyScanneds' => $alreadyScanneds, 'founds' => $founds, 'notFounds' => $notFounds, 'cancelled' => $cancelled, 'cons_count' => $cons_count, 'rto' => $rto]);
		}

		// return response()->json(['status' => 'success', 'alreadyScanneds' => $alreadyScanneds, 'founds' => $founds, 'notFounds' => $notFounds, 'cancelled' => $cancelled, 'cons_count' => $cons_count, 'rto' => $rto]);
	}

	public function showbagging(Request $request)
	{

		$consignments = Consignment::select('id', 'awb', 'created_at', 'customer_name', 'pincode', 'branch', 'payment_mode')->where('awb', $request->keywords)->first();
		//echo "faraz"; die;
		if ($consignments)
			return response()->json(['status' => 'success', 'data' => $consignments->toArray()]);
		else
			return response()->json(['status' => 'error', 'message' => 'AWB NO : ' . $request->keywords . ' not found !']);
	}

	public function searchRtoConsignments(Request $request)
	{

		//$field = ($request->param == 'drd') ? 'data_received_date' : 'awb';

		$awbs = preg_split("/(\r\n|\n|\r)/", $request->keywords);

		//$consignments = Consignment::whereIn('awb', $awbs)->where('branch', Auth::user()->branch)->paginate(100);
		$consignments = Consignment::whereIn('awb', $awbs)->orderBy('updated_at', 'DESC')->whereNotNull('rto_awb')->paginate(100);
		return view('ajax.rto-consignments-table', compact('consignments'));
		//return response()->json(['status' => 'error' ,'message' => 'AWB NO : not found !']);

	}

	public function getBag(Request $request)
	{

		$date_from = \Carbon\Carbon::today()->toDateString();
		$MyDateCarbon = \Carbon\Carbon::parse($date_from);
		$date_to = $MyDateCarbon->addDays(1)->toDateString();

		$bag = Bag::select('bag_code')->where('to_branch', $request->branch)->whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to)->orderBy('id', 'desc')->first();

		if ($bag) {
			$arr = explode('/', $bag->bag_code);
		} else
			$arr = array('1');

		//print_r($arr);die;

		if (count($arr) == 4) {
			$last = $arr[3] + 1;
			$bag_code = "Bag/" . $request->branch . "/" . $date_from . "/" . $last;
		} else
			$bag_code = "Bag/" . $request->branch . "/" . $date_from . "/1";

		$bag_code = str_replace(" ", "-", trim($bag_code));

		/*Bag::create([
																																																																																																			  'bag_code' => $bag_code,
																																																																																																			  'to_branch' => $request->branch
																																																																																																		  ]);*/

		//echo $bagCode; die;

		return view('ajax.get-bag', compact('bag_code'));
	}

	public function getRtoBagCode(Request $request)
	{


		$date_from = \Carbon\Carbon::today()->toDateString();
		$MyDateCarbon = \Carbon\Carbon::parse($date_from);
		$date_to = $MyDateCarbon->addDays(1)->toDateString();

		$bag = RtoBag::select('bag_code')->where('hub', $request->hub)->whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to)->orderBy('id', 'desc')->first();

		if ($bag) {
			$arr = explode('/', $bag->bag_code);
		} else
			$arr = array('1');
		// echo '<pre>';
		// print_r($arr);
		// die;
		if (count($arr) == 5) {
			$last = $arr[4] + 1;
			$rtoBagCode = "RTO-Bag/" . Auth::user()->username . "/" . $request->hub . "/" . $date_from . "/" . $last;
		} else
			$rtoBagCode = "RTO-Bag/" . Auth::user()->username . "/" . $request->hub . "/" . $date_from . "/1";

		$rtoBagCode = str_replace(" ", "-", trim($rtoBagCode));

		//echo $bagCode; die;
		return response()->json(['rto_bag_code' => $rtoBagCode]);
	}

	public function shipmentInfo(Request $request)
	{
		$awbs = array_map("trim", preg_split("/(\r\n|\n|\r)/", $request->keywords));
		$consignments = Consignment::select('id', 'awb', 'current_status', 'prev_status', 'remarks', 'created_at', 'customer_name', 'pincode', 'branch', 'payment_mode')->whereIn('awb', $awbs)->get();
		$founds = $notFounds = $alreadyScanneds = $cancelled = $temp = array();
		$rto = array();
		if (!$consignments->isEmpty()) {
			foreach ($consignments as $consignment) {
				$temp[] = $consignment->awb;
				$founds[] = $consignment;
			}
		} else {
			$notFounds = $awbs;
		}
		if (!empty($temp))
			$notFounds = array_diff($awbs, $temp);
		return response()->json(['status' => 'success', 'alreadyScanneds' => $alreadyScanneds, 'founds' => $founds, 'notFounds' => $notFounds, 'cancelled' => $cancelled, 'rto' => $rto]);
	}

	public function getdata(Request $request)
	{
		ini_set('max_execution_time', '0');
		ini_set("memory_limit", "-1");
		ini_set("post_max_size", "2048M");
		ini_set("upload_max_filesize", "2048M");

		$results = Consignment::select('awb', 'order_id', 'weight', 'payment_mode', 'collectable_value', 'price', 'customer_name', 'consignee', 'destination_city', 'lwh', 'transport_type', 'pincode', 'mobile', 'branch', 'current_status', 'created_at', 'updated_at', 'first_attempt_date', 'no_of_attempts', 'remarks', 'undelivered_reason', 'last_updated_by', 'shipment_type', 'pickup_date', 'inscan_date', 'inscan_by', 'pickup_location_name', 'drs_id', 'vol_weight', 'cod_payment_response', 'bag_verified_date', 'shipment_received_at_branch_date', 'rto_date');
		if ($request->date_type == 'Updated Date') {
			$results = $results->whereDate('updated_at', '>=', $request->from_date)->whereDate('updated_at', '<=', $request->to_date)->with('drs:id,delivery_boy,mobile');
		} elseif ($request->date_type == 'Pickup Date') {
			$results = $results->whereDate('inscan_date', '>=', $request->from_date)->whereDate('inscan_date', '<=', $request->to_date)->with('drs:id,delivery_boy,mobile');
		} elseif ($request->date_type == 'Created Date') {
			$results = $results->whereDate('created_at', '>=', $request->from_date)->whereDate('created_at', '<=', $request->to_date)->with('drs:id,delivery_boy,mobile');
		} else {
			$emptyArr = array();
			return $emptyArr;
		}

		if ($request->has('branch')) {
			$results = $results->whereIn('branch', explode('|^|', $request->input('branch')))->orderBy('updated_at', 'desc');
		}

		if ($request->has('customer_name')) {
			$results = $results->whereIn('customer_name', explode('|^|', $request->input('customer_name')))->orderBy('updated_at', 'desc');
		}

		if ($request->has('current_status')) {
			$results = $results->whereIn('current_status', explode('|^|', $request->input('current_status')))->orderBy('updated_at', 'desc');
		}


		$results = $results->get()->toArray();

		foreach ($results as $key => &$row) {
			if ($row['cod_payment_response'] != null) {
				$transId = json_decode(trim($row['cod_payment_response']), true);
				if ($transId != null) {
					if (array_key_exists("OriginalBankRRN", $transId)) {
						$transId = trim($transId["OriginalBankRRN"]);
					} else {
						$transId = trim($transId["BankRRN"]);
					}
				}
			} else {
				$transId = '';
			}
			if (strpos(strtolower(trim($row['remarks'])), 'future delivery') !== false) {
				$row['remarks'] = 'customer asking for future delivery';
			}


			if (!isset($row['drs'])) {
				$row['cod_payment_response'] = $transId;
				$row['delivery_boy'] = 'No Delivery Boy';
				$row['rider_mobile'] = '';
				unset($row['drs']);
				unset($row['drs_id']);
			} else {
				$row['cod_payment_response'] = $transId;
				$row['delivery_boy'] = $row['drs']['delivery_boy'];
				$row['rider_mobile'] = $row['drs']['mobile'];
				unset($row['drs']);
				unset($row['drs_id']);
			}
			$row = array_map('strval', $row);
			$row = array_change_key_case($row, CASE_UPPER);
			$row = $this->array_key_replace('COD_PAYMENT_RESPONSE', 'TRANSACTION_ID', $row);
		}

		// $data = array();
		// $data = array('data' => $results);
		// // echo '<pre>';
		// // print_r($data);
		// // die;
		return $results;
	}
	public function array_key_replace($item, $replace_with, array $array)
	{
		$updated_array = [];
		foreach ($array as $key => $value) {
			if (!is_array($value) && $key == $item) {
				$updated_array = array_merge($updated_array, [$replace_with => $value]);
				continue;
			}
			$updated_array = array_merge($updated_array, [$key => $value]);
		}
		return $updated_array;
	}

	public function showSpecificBranchbagging(Request $request)
	{

		$data = Consignment::select('id', 'awb', 'branch', 'pincode', 'current_status', 'prev_status', 'created_at', 'customer_name', 'payment_mode')->where('awb', $request->keywords)->first();

		if (!empty($data)) {
			if (($data->current_status == 'In Scan - HUB' && $data->prev_status == 'Soft Data Upload') || ($data->current_status == 'In Scan - HUB' && $data->prev_status == 'Picked Up') || ($data->current_status == 'Shipment Received At HUB' && $data->prev_status == 'Bag Verified At HUB') || ($data->current_status == 'Shipment Received At HUB' && $data->prev_status == 'In Transit To HUB') || ($data->current_status == 'In Scan - HUB' && $data->prev_status == 'Out for Pickup')) {
				return response()->json(['status' => 'success', 'data' => $data]);
			} else {
				return response()->json(['status' => 'error', 'message' => "Step Missing :- $data->awb at $data->current_status", 'data' => array()]);
			}
		} else {
			return response()->json(['status' => 'error', 'message' => "AWB Not Found :- $request->keywords ", 'data' => array()]);
		}
	}

	public function ajax_receive_rto(Request $request)
	{
		$data = DB::table('consignments')->select('id', 'awb', 'branch', 'pincode', 'consignee', 'last_updated_by', 'current_status', 'prev_status', 'created_at', 'rto_date', 'customer_name', 'payment_mode')->where('awb', $request->keywords)->where('rto_bag_id', $request->rto_bag_id)->first();

		if (!empty($data)) {
			if (($data->current_status == 'RTO Bag Created' && $data->prev_status == 'Process to be RTO') || ($data->current_status == 'RTO Bag Transit To HUB' && $data->prev_status == 'RTO Bag Created') || ($data->current_status == 'RTO Bag Verified At HUB' && $data->prev_status == 'RTO Bag Transit To HUB')) {
				return response()->json(['status' => 'success', 'data' => $data]);
			} else {
				return response()->json(['status' => 'error', 'message' => "Step Missing :- $data->awb at $data->current_status", 'data' => array()]);
			}
		} else {
			return response()->json(['status' => 'error', 'message' => "AWB not found or belongs to another RTO bag :- $request->keywords ", 'data' => array()]);
		}
	}

	public function get_shipment_details(Request $request)
	{
		$consignment = DB::table('consignments')->select('id', 'awb', 'consignee', 'consignee_address', 'pincode', 'mobile')->where('awb', $request->awb)->first();
		if (!empty($consignment)) {
			return response()->json(['error' => 'false', 'message' => "AWB Details Found", 'data' => $consignment]);
		} else {
			return response()->json(['error' => 'true', 'message' => "AWB Details Not Found Or Invalid AWB", 'data' => array()]);
		}
	}
	public function getSenderDetails(Request $request)
	{
		if (isset($_GET['dropdownValue'])) {
			$dropdownValue = $_GET['dropdownValue'];
			$user = User::where('username', 'like', trim($dropdownValue))->with('user_address')->first();
			// Perform database query or logic to retrieve values
			// $user = [
			// 	"sender_name" => $user->username,
			// 	"sender_address" => $user->user_address->address,
			// 	"sender_city" => $user->user_address->City,
			// 	"sender_pincode" => $user->user_address->pincode,
			// 	"sender_state" => $user->user_address->state,
			// 	"sender_mobile" => $user->user_address->mobile
			// ];
			echo json_encode(
				array(
					"sender_name" => $user->username,
					"sender_address" => $user->user_address->address,
					"sender_city" => $user->user_address->city,
					"sender_pincode" => $user->user_address->pincode,
					"sender_state" => $user->user_address->state,
					"sender_mobile" => $user->user_address->mobile
				)
			);
			exit;
		}
	}
	
	public function saveCourierOrder(Request $request){
	   // echo "<pre>"; print_r($request->order); die;
	    foreach($request->order as $order){
	       AggrDeliveryPartner::where("id", $order["id"])->update(["position" => $order["position"]]);
	    }
	}


}
