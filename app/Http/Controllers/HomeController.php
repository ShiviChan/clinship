<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Order;
use App\OrderUpdate;
use App\Drs;
use Illuminate\Support\Facades\Input;
use Excel;
use Charts;
use DB;
use App\User;
use App\Charts\OrderDashboardChart;

class HomeController extends Controller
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
	 * Show the application dashboard.
	 *
	 * @return \Illuminate\Http\Response
	 */
	public function index(Request $request)
	{
		ini_set('max_execution_time', 12000);
		ini_set('memory_limit', '512M');

		$customers = User::where('user_type', '5')->get();
		$branches = User::where('user_type', '4')->where('is_searchable', '1')->orderBy('username', 'asc')->get();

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
		//DB::enableQueryLog();
		$delivered = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->orderBy('updated_at');
		//dd(DB::getQueryLog());
		$undelivered = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus3'))->orderBy('updated_at');



		$ofd = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.outScanbranch'))->orderBy('updated_at');


		$firstAttempt = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->where('no_of_attempts', '=', '1');

		$moreAttempt = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->where('no_of_attempts', '>', '1');

		/* For Mandate OFD*/
		$today = \Carbon\Carbon::today()->toDateString();
		//if($request->has('branch')); exit();

		$resultsUn = Consignment::select(DB::raw('awb, payment_mode, collectable_value, customer_name, consignee, pincode, mobile, created_at, branch, current_status, last_updated_on, inscan_date, inscan_by, last_updated_by, first_attempt_date, remarks, no_of_attempts, undelivered_reason, substring_index(substring_index(remarks,"On", -1), "On", 1) as FDD'))
			->where('current_status', \Config::get('constants.deliveryStatus3'))
			->where('remarks', '!=', 'Order Cancelled By Customer')
			->where('remarks', '!=', 'Order Cancelled By Client')
			->where('remarks', '!=', 'Shipment Lost');
		if ($request->has('branch'))
			$resultsUn = $resultsUn->where('branch', $request->input('branch'));
		$mandateUndelivered = $resultsUn->whereDate('first_attempt_date', '<', $today)
			->whereDate('last_updated_on', '!=', $today)
			->havingRaw("FDD<=date('" . $today . "')")
			->get();

		//echo "<pre>";print_r($mandateUndelivered->toArray());die;

		$resultsOFD =  Consignment::select(DB::raw('awb, payment_mode, collectable_value, customer_name, consignee, pincode, mobile, created_at, branch, current_status, last_updated_on, inscan_date, inscan_by, last_updated_by, first_attempt_date, remarks, no_of_attempts, undelivered_reason, substring_index(substring_index(remarks,"On", -1), "On", 1) as FDD'))
			->where('current_status', \Config::get('constants.outScanbranch'))
			->where('remarks', '!=', 'Order Cancelled By Customer')
			->where('remarks', '!=', 'Order Cancelled By Client')
			->where('remarks', '!=', 'Shipment Lost');
		if ($request->has('branch'))
			$resultsOFD = $resultsOFD->where('branch', $request->input('branch'));
		$mandateOFD = $resultsOFD->whereDate('first_attempt_date', '<', $today)
			->whereDate('last_updated_on', '!=', $today)
			//->whereDate('last_updated_on', '=' ,$today)
			->havingRaw("FDD<=date('" . $today . "')")
			->get();

		$mandateUndelivered = collect($mandateUndelivered);
		$mandatePending = $mandateUndelivered->merge($mandateOFD);
		$mandatePending->all();

		$resultsD = Consignment::select(DB::raw('awb, payment_mode, collectable_value, customer_name, consignee, pincode, mobile, created_at, branch, current_status, last_updated_on, inscan_date, inscan_by, last_updated_by, first_attempt_date, remarks, no_of_attempts, undelivered_reason, substring_index(substring_index(remarks,"On", -1), "On", 1) as FDD'))
			->where('current_status', \Config::get('constants.deliveryStatus1'));
		if ($request->has('branch'))
			$resultsD = $resultsD->where('branch', $request->input('branch'));
		$mandateDelivered = $resultsD->whereDate('first_attempt_date', '<', $today)
			->whereDate('last_updated_on', '=', $today)
			->havingRaw("FDD<=date('" . $today . "')")
			->get();

		//echo "<pre>";print_r($mandatePending->toArray());die;
		/* For Mandate OFD End*/

		if ($request->has('branch')) {
			$delivered = $delivered->where('branch', $request->input('branch'));
			$undelivered = $undelivered->where('branch', $request->input('branch'));
			$ofd = $ofd->where('branch', $request->input('branch'));
			$firstAttempt = $firstAttempt->where('branch', $request->input('branch'));
			$moreAttempt = $moreAttempt->where('branch', $request->input('branch'));
		}

		$delivered = $delivered->count();
		$undelivered = $undelivered->count();
		$ofd = $ofd->count();
		$firstAttempt = $firstAttempt->count();
		$moreAttempt = $moreAttempt->count();

		$mandatePending = $mandatePending->count();
		$mandateDelivered = $mandateDelivered->count();



		return view('home', [
			"delivered" => $delivered,
			"undelivered" => $undelivered,
			"ofd" => $ofd,
			"firstAttempt" => $firstAttempt,
			"moreAttempt" => $moreAttempt,
			"branches" => $branches,
			"mandatePending" => $mandatePending,
			"mandateDelivered" => $mandateDelivered,
		]);
	}



	public function exportExcel(Request $request)
	{

		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		//echo Input::get('branch'); exit();

		if (Input::get('date_from')) {
			$date_from = Input::get('date_from');
		} else {
			$date_from = \Carbon\Carbon::today()->toDateString();
		}

		//
		if (Input::get('date_to')) {
			$date_to = Input::get('date_to');
		} else {
			$date_to = \Carbon\Carbon::today()->toDateString();
		}

		$MyDateCarbon = \Carbon\Carbon::parse($date_to);
		$date_to = $MyDateCarbon->addDays(1)->toDateString();


		//DB::enableQueryLog();

		$type = Input::get('type');
		switch ($type) {
			case 'Delivered':
				# code...
				$columns = [
					'awb',
					'payment_mode',
					'collectable_value',
					'customer_name',
					'consignee',
					'pincode',
					'mobile',
					'created_at',
					'branch',
					'current_status',
					'updated_at',
					'remarks',
					'no_of_attempts',
				];

				$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->orderBy('updated_at', 'desc');
				break;
			case 'Undelivered':
				# code...

				$columns = [
					'awb',
					'payment_mode',
					'collectable_value',
					'customer_name',
					'consignee',
					'pincode',
					'mobile',
					'created_at',
					'branch',
					'current_status',
					'updated_at',
					'remarks',
					'no_of_attempts',
				];

				$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus3'))->orderBy('updated_at', 'desc');
				break;

			case 'On Route':
				# code...

				$columns = [
					'awb',
					'payment_mode',
					'collectable_value',
					'customer_name',
					'consignee',
					'pincode',
					'mobile',
					'created_at',
					'branch',
					'current_status',
					'updated_at',
					'remarks',
					'no_of_attempts',
				];

				$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.outScanbranch'))->orderBy('updated_at', 'desc');
				break;
			case 'Collected':
				# code...
				$columns = [
					'awb',
					'payment_mode',
					'collectable_value',
					'branch',
					'current_status',
					'updated_at',
				];

				$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->where('payment_mode', 'COD')->orderBy('updated_at', 'desc');
				break;
			case 'Pending':
				# code...
				$columns = [
					'awb',
					'payment_mode',
					'collectable_value',
					'branch',
					'current_status',
					'updated_at',
				];

				$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.outScanbranch'))->where('payment_mode', 'COD')->orderBy('updated_at', 'desc');
				break;
			case 'undeliveredAnalysis':
				# code...
				$columns = [
					'awb',
					'payment_mode',
					'collectable_value',
					'customer_name',
					'consignee',
					'pincode',
					'mobile',
					'created_at',
					'branch',
					'current_status',
					'updated_at',
					'remarks',
					'no_of_attempts',
				];

				$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus3'))->where('remarks', 'like', Input::get('undeliveredReason'))->orderBy('updated_at', 'desc');
				break;
			case 'tatDelhi':
				# code...
				$columns = [
					'awb',
					'customer_name',
					'created_at',
					'branch',
					'current_status',
				];

				if (Input::get('tatStatus') == "On Time") {
					$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereIn('branch', array('Jasola', 'Ghaziabad', 'Rangpuri', 'Noida', 'Dwarka', 'Old Delhi', 'Faridabad'))->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) <= 24')->orderBy('updated_at', 'desc');
				} elseif (Input::get('tatStatus') == "1-2 Days") {
					$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereIn('branch', array('Jasola', 'Ghaziabad', 'Rangpuri', 'Noida', 'Dwarka', 'Old Delhi', 'Faridabad'))->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) > 24')->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) <= 48')->orderBy('updated_at', 'desc');
				} else
					$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereIn('branch', array('Jasola', 'Ghaziabad', 'Rangpuri', 'Noida', 'Dwarka', 'Old Delhi', 'Faridabad'))->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) > 48')->orderBy('updated_at', 'desc');
				break;
			case 'tatOutsideDelhi':
				# code...
				$columns = [
					'awb',
					'customer_name',
					'created_at',
					'branch',
					'current_status',
				];

				if (Input::get('tatStatus') == "On Time") {
					$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereNotIn('branch', array('Jasola', 'Ghaziabad', 'Rangpuri', 'Noida', 'Dwarka', 'Old Delhi', 'Faridabad'))->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) <= 48')->orderBy('updated_at', 'desc');
				} elseif (Input::get('tatStatus') == "2-3 Days") {
					$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereNotIn('branch', array('Jasola', 'Ghaziabad', 'Rangpuri', 'Noida', 'Dwarka', 'Old Delhi', 'Faridabad'))->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) > 48')->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) <= 72')->orderBy('updated_at', 'desc');
				} else
					$results = Consignment::whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to)->where('current_status', \Config::get('constants.deliveryStatus1'))->whereNotIn('branch', array('Jasola', 'Ghaziabad', 'Rangpuri', 'Noida', 'Dwarka', 'Old Delhi', 'Faridabad'))->whereRaw('TIMESTAMPDIFF(HOUR, created_at, updated_at) > 72')->orderBy('updated_at', 'desc');
				break;

			case 'Mandate Pending':
				# code...
				$columns = [
					'awb', 'payment_mode', 'collectable_value', 'customer_name', 'consignee', 'pincode', 'mobile', 'created_at', 'branch', 'current_status', 'last_updated_on', 'inscan_date', 'inscan_by', 'last_updated_by', 'first_attempt_date', 'remarks', 'no_of_attempts', 'undelivered_reason',
				];

				$today = \Carbon\Carbon::today()->toDateString();

				$resultsUn = Consignment::select(DB::raw('awb, payment_mode, collectable_value, customer_name, consignee, pincode, mobile, created_at, branch, current_status, last_updated_on, inscan_date, inscan_by, last_updated_by, first_attempt_date, remarks, no_of_attempts, undelivered_reason, substring_index(substring_index(remarks,"On", -1), "On", 1) as FDD'))
					->where('current_status', \Config::get('constants.deliveryStatus3'))
					->where('remarks', '!=', 'Order Cancelled By Customer')
					->where('remarks', '!=', 'Order Cancelled By Client')
					->where('remarks', '!=', 'Shipment Lost');
				if ($request->has('branch'))
					$resultsUn = $resultsUn->where('branch', $request->input('branch'));
				$mandateUndelivered = $resultsUn->whereDate('first_attempt_date', '<', $today)
					->whereDate('last_updated_on', '!=', $today)
					->havingRaw("FDD<=date('" . $today . "')");

				$resultsOFD = Consignment::select(DB::raw('awb, payment_mode, collectable_value, customer_name, consignee, pincode, mobile, created_at, branch, current_status, last_updated_on, inscan_date, inscan_by, last_updated_by, first_attempt_date, remarks, no_of_attempts, undelivered_reason, substring_index(substring_index(remarks,"On", -1), "On", 1) as FDD'))
					->where('current_status', \Config::get('constants.outScanbranch'))
					->where('remarks', '!=', 'Order Cancelled By Customer')
					->where('remarks', '!=', 'Order Cancelled By Client')
					->where('remarks', '!=', 'Shipment Lost');
				if ($request->has('branch'))
					$resultsOFD = $resultsOFD->where('branch', $request->input('branch'));
				$mandateOFD = $resultsOFD->whereDate('first_attempt_date', '<', $today)
					->whereDate('last_updated_on', '!=', $today)
					->havingRaw("FDD<=date('" . $today . "')");
				break;

			case 'Mandate Clear':
				# code...
				$columns = [
					'awb', 'payment_mode', 'collectable_value', 'customer_name', 'consignee', 'pincode', 'mobile', 'created_at', 'branch', 'current_status', 'last_updated_on', 'inscan_date', 'inscan_by', 'last_updated_by', 'first_attempt_date', 'remarks', 'no_of_attempts', 'undelivered_reason',
				];

				$today = \Carbon\Carbon::today()->toDateString();
				//echo $request->has('branch'); exit;
				$resultsD = Consignment::select(DB::raw('awb, payment_mode, collectable_value, customer_name, consignee, pincode, mobile, created_at, branch, current_status, last_updated_on, inscan_date, inscan_by, last_updated_by, first_attempt_date, remarks, no_of_attempts, undelivered_reason, substring_index(substring_index(remarks,"On", -1), "On", 1) as FDD'))
					->where('current_status', \Config::get('constants.deliveryStatus1'));
				if ($request->has('branch'))
					$resultsD = $resultsD->where('branch', $request->input('branch'));
				$results = $resultsD->whereDate('first_attempt_date', '<', $today)
					->whereDate('last_updated_on', '=', $today)
					->havingRaw("FDD<=date('" . $today . "')");
				break;

			default:
				# code...
				break;
		}


		//if($request->has('branch'))
		if ($request->has('branch') && (Input::get('type') != "Mandate Clear" && Input::get('type') != "Mandate Pending"))
			$results = $results->where('branch', $request->input('branch'))->orderBy('updated_at', 'desc');

		if ($request->has('customer_name'))
			$results = $results->where('customer_name', $request->input('customer_name'))->orderBy('updated_at', 'desc');

		if (Input::get('type') == "Delivered" or Input::get('type') == "Undelivered" or Input::get('type') == "Collected" or Input::get('type') == "Pending" or Input::get('type') == "undeliveredAnalysis" or Input::get('type') == "Un-Attempted") {
			$consignments = $results->get();

			$dev_boy = array();
			foreach ($consignments as $result) {
				$temp = Drs::select('delivery_boy')->where('id', $result->drs_id)->first();
				if ($temp)
					$dev_boy[] = $temp->delivery_boy;
				else
					$dev_boy[] = "";
			}
			$consignments = $results->get($columns);
			$temps = $consignments->toArray();
			$i = 0;
			foreach ($temps as &$temp) {
				$temp['delivery_boy'] = $dev_boy[$i];
				$i++;
			}
			$data = collect($temps);
		} else {
			$data_filter = array();
			if (isset($mandateUndelivered) && !empty($mandateUndelivered)) {
				$mandateUndelivered = $mandateUndelivered->get($columns);
				$mandateOFD = $mandateOFD->get($columns);

				$mandateUndelivered = collect($mandateUndelivered);
				$mandatePending = $mandateUndelivered->merge($mandateOFD);
				//$results = $mandatePending->all();
				$data = $mandatePending->toArray();
			} else {
				$consignments = $results->get($columns);
				$data = $consignments->toArray();
				//$results = $results->get()->toArray();			
				//echo '<pre>'; print_r($data); exit();
			}

			foreach ($data as $key => $value) {
				$data_filter[] = array_except($data[$key], ['FDD']);
			}
			$data = $data_filter;
		}


		return Excel::create($type . '_report', function ($excel) use ($data) {

			$excel->sheet('data', function ($sheet) use ($data) {

				$sheet->fromArray($data, null, 'A1', false, false);
				// Add before first row
				if (Input::get('type') == "Delivered" or Input::get('type') == "Undelivered" or Input::get('type') == "undeliveredAnalysis" or Input::get('type') == "Un-Attempted") {
					$sheet->prependRow(1, array(
						'Air waybill No',
						'Payment Mode',
						'COD Amount',
						'Shipper ( Client Name )',
						'Consignee Name',
						'Pincode',
						'Consignee Contact',
						'Process Date',
						'Branch Name',
						'Current Status',
						'Updated Date',
						'Remarks',
						'No Of Attempt',
						'Delivery Boy Name',
					));
				} elseif (Input::get('type') == "tatDelhi" or Input::get('type') == "tatOutsideDelhi") {
					$sheet->prependRow(1, array(
						'Air waybill No',
						'Shipper ( Client Name )',
						'Created Date',
						'Branch Name',
						'Current Status',
					));
				} elseif (Input::get('type') == "Mandate Clear" or Input::get('type') == "Mandate Pending") {
					$sheet->prependRow(1, array(
						'Air waybill No',
						'Payment Mode',
						'COD Amount',
						'Shipper ( Client Name )',
						'Consignee Name',
						'Pincode',
						'Consignee Contact',
						'Process Date',
						'Branch Name',
						'Current Status',
						'Last Updated Date',
						'Pickup Date',
						'In Scanned By',
						'Last Updated By',
						'Fist Attempt Date',
						'Remarks',
						'No Of Attempt',
						'Undelivered Reason',
						//'Delivery Boy Name',
					));
				} else {
					$sheet->prependRow(1, array(
						'Air waybill No',
						'Payment Mode',
						'COD Amount',
						'Branch Name',
						'Current Status',
						'Updated Date',
						'Delivery Boy Name',
					));
				}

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

	public function orderDashboard(Request $request)
	{
		if ($request->has('first_date')) {
			$from_date = $firstDate = $request->first_date;
		} else {
			$from_date = $firstDate = \Carbon\Carbon::today()->subDays(30)->toDateString();
		}

		if ($request->has('last_date')) {
			$to_date = $lastDate = $request->last_date;
		} else {
			$to_date = $lastDate = \Carbon\Carbon::today()->toDateString();
		}
		//echo ''. $from_date .'//'. $to_date;die;

		$stats = Order::selectRaw('
			COUNT(*) as total_booked,
			COUNT(CASE WHEN mapped_status LIKE "Soft Data Upload" THEN 1 END) as booked,
			COUNT(CASE WHEN mapped_status LIKE "Booked" THEN 1 END) as ready_for_pickup,
			COUNT(CASE WHEN mapped_status LIKE "In Transit" THEN 1 END) as in_transit,
			COUNT(CASE WHEN mapped_status LIKE "Out for Delivery" THEN 1 END) as ofd,
			COUNT(CASE WHEN mapped_status LIKE "Delivered" THEN 1 END) as delivered,
			COUNT(CASE WHEN mapped_status LIKE "Undelivered" THEN 1 END) as undelivered,
			COUNT(CASE WHEN rto_initiated = 1 THEN 1 END) as rto,
			COUNT(CASE WHEN payment_mode LIKE "COD" THEN 1 END) as total_cod_orders,
			COUNT(CASE WHEN payment_mode LIKE "Prepaid" THEN 1 END) as total_prepaid_orders,
			COALESCE(SUM(CASE WHEN cod_remittance_id IS NULL AND payment_mode LIKE "COD" AND mapped_status LIKE "Delivered" THEN collectable_value END), 0) as total_cod_to_be_remitted,
			COALESCE(SUM(CASE WHEN cod_remittance_id IS NOT NULL AND payment_mode LIKE "COD" AND mapped_status LIKE "Delivered" THEN collectable_value END), 0) as total_cod_remitted
		')->whereDate('created_at', '>=', $from_date)
		  ->whereDate('created_at', '<=', $to_date)
		  ->first();

		$totalBooked = $stats->total_booked;
		$booked = $stats->booked;
		$bookedPercent = $totalBooked == 0 ? 0 : ($booked / $totalBooked) * 100;

		$readyForPickup = $stats->ready_for_pickup;
		$readyForPickupPercent = $totalBooked == 0 ? 0 : ($readyForPickup / $totalBooked) * 100;

		$inTransit = $stats->in_transit;
		$inTransitPercent = $totalBooked == 0 ? 0 : ($inTransit / $totalBooked) * 100;

		$ofd = $stats->ofd;
		$ofdPercent = $totalBooked == 0 ? 0 : ($ofd / $totalBooked) * 100;

		$delivered = $stats->delivered;
		$deliveredPercent = $totalBooked == 0 ? 0 : ($delivered / $totalBooked) * 100;

		$undelivered = $stats->undelivered;
		$undeliveredPercent = $totalBooked == 0 ? 0 : ($undelivered / $totalBooked) * 100;

		$rto = $stats->rto;
		$rtoPercent = $totalBooked == 0 ? 0 : ($rto / $totalBooked) * 100;

		$totalCodOrders = $stats->total_cod_orders;
		$totalPrepaidOrders = $stats->total_prepaid_orders;
		$totalCodToBeRemitted = $stats->total_cod_to_be_remitted;
		$totalCodRemitted = $stats->total_cod_remitted;

		$data = [
			'totalBooked' => $totalBooked,
			'Booked' => $booked,
			'bookedPercent' => $bookedPercent,
			'Ready For Pickup' => $readyForPickup,
			'readyForPickupPercent' => $readyForPickupPercent,
			'In Transit' => $inTransit,
			'inTransitPercent' => $inTransitPercent,
			'Out For Delivery' => $ofd,
			'ofdPercent' => $ofdPercent,
			'Delivered' => $delivered,
			'deliveredPercent' => $deliveredPercent,
			'Undelivered' => $undelivered,
			'undeliveredPercent' => $undeliveredPercent,
			'RTO' => $rto,
			'rtoPercent' => $rtoPercent,
			'totalCodOrders' => $totalCodOrders,
			'totalPrepaidOrders' => $totalPrepaidOrders,
			'totalCodToBeRemitted' => $totalCodToBeRemitted,
			'totalCodRemitted' => $totalCodRemitted,
			'firstDate' => $firstDate,
			'lastDate' => $lastDate
		];

		//print_r($data);die;

		return view('order-dashboard', compact('data'));
	}
}
