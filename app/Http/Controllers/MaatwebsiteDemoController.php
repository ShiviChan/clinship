<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Input;
use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Order;
use App\OrderUpdate;
use App\PickupOrder;
use App\PickupOrderUpdate;
use App\ReverseConsignment;
use App\ReverseConsignmentUpdate;
use App\BranchPincode;
use App\BranchPincodeTat;
use App\DpPincode;
use App\Customer;
use App\User;
use Excel;
use Auth;
use DB;

class MaatwebsiteDemoController extends Controller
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

	//

	/**
	 * Return View file
	 *
	 * @var array
	 */
	public function importExport()
	{
		return view('consignments.importExport');
	}

	public function importExport3Pl()
	{
		return view('consignments.importExport3Pl');
	}

	public function importTemp()
	{
		return view('consignments.importTemp');
	}

	public function reverseImportExport()
	{
		return view('reverse-consignments.reverseImportExport');
	}

	/**
	 * File Export Code
	 *
	 * @var array
	 */
	public function downloadExcel(Request $request)
	{
		$customers = User::where('user_type', '5')->get();
		return view('consignments.downloadExcel', compact('customers'));
		//return view('consignments.downloadExcel');
	}

	public function downloadExcelType(Request $request)
	{
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');
		$date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$MyDateCarbon = \Carbon\Carbon::parse($date_to);
		$date_to = $MyDateCarbon->addDays(1)->toDateString();

		$customer = Input::get('customer_name');
		//echo $customer; die;

		$columns = [
			'awb',
			'order_id',
			'item_description',
			'weight',
			'pcs',
			'payment_mode',
			'collectable_value',
			'price',
			'customer_name',
			'consignee',
			'consignee_address',
			'destination_city',
			'pincode',
			'mobile',
			'branch',
			'current_status',
			'created_at',
			'updated_at'
		];
		//DB::enableQueryLog();

		if ($customer == "all")
			$results = Consignment::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to)->with(
				array(
					'drs' => function ($query) {
						$query->select('id', 'delivery_boy');
					}
				)
			)->get($columns);
		else
			$results = Consignment::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to)->where('customer_name', $customer)->with(
				array(
					'drs' => function ($query) {
						$query->select('id', 'delivery_boy');
					}
				)
			)->get($columns);
		//dd(DB::getQueryLog());
		if (!$results->count()) {
			return back()->with('error', 'No Data Found.');
		}
		$data = $results->toArray();
		//echo "<pre>";print_r($data);die;
		return Excel::create('consignments_data', function ($excel) use ($data) {

			$excel->sheet('data', function ($sheet) use ($data) {
				//die("faraz");
				$sheet->fromArray($data, null, 'A1', false, false);
				// Add before first row

				$sheet->prependRow(
					1,
					array(
						'Air waybill No',
						'Reference No',
						'Item Description',
						'Weight(kg)',
						'Quantity',
						'Payment Mode',
						'COD Amount',
						'Declared Value',
						'Shipper ( Client Name )',
						'Consignee Name',
						'Consignee Address',
						'Destination City',
						'Pincode',
						'Consignee Contact',
						'Branch',
						'Current Status',
						'Created Date',
						'Updated Date',
					)
				);


				$sheet->cells('A1:AH1', function ($cells) {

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
		})->download('xls');
	}

	/**
	 * Import file into database Code
	 *
	 * @var array
	 */
	public function importExcel(Request $request)
	{ //die("faraz");
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();

				$temp = $duplicates = array();
				foreach ($org_arr as $org) {
					if (in_array(trim($org['awb']), $temp))
						$duplicates[] = trim($org['awb']);
					$temp[] = trim($org['awb']);
				}

				if (!empty($duplicates)) {
					foreach ($duplicates as $value) {
						foreach ($org_arr as $subKey => $subArray) {
							if (trim($subArray["awb"]) == trim($value)) {
								unset($org_arr[$subKey]);
							}
						}
					}
				}


				$date = \Carbon\Carbon::today()->subDays(30)->toDateString();

				//DB::enableQueryLog();


				$consignments = Consignment::select('awb')->whereDate('created_at', '>=', $date)->orderBy('updated_at', 'desc')->get();

				//dd(DB::getQueryLog());

				$table_data = $consignments->toArray();

				//echo "<pre>";print_r($table_data);die;

				foreach ($table_data as $key => $value) {
					foreach ($org_arr as $subKey => $subArray) {
						if ($subArray["awb"] == trim($value['awb'])) {
							$duplicates[] = trim($value['awb']);
							unset($org_arr[$subKey]);
						}
					}
				}
				//echo "<pre>";print_r($org_arr);die;
				//echo "<pre>";print_r($duplicates);die;
				if (!empty($org_arr)) {
					$mydata[] = $org_arr;

					foreach ($mydata as $key => $value) {

						if (!empty($value)) {

							foreach ($value as $v) {
								//dd($v);die();
								if (isset($v['awb']) && !empty($v['awb'])):

									$branch = BranchPincode::where('pincode', $v['consignee_pincode'])->first();
									if (isset($branch)) {
										$branch = $branch->branch;
										if ($branch == '' || $branch == 'ODA')
											$branch = 'TBA';
									} else {
										$branch = 'TBA';
									}
									if ($v['payment_mode'] == 'COD' && $v['cod_amount'] <= 0 || $v['payment_mode'] == 'COD' && $v['cod_amount'] == null || $v['payment_mode'] == 'COD' && $v['cod_amount'] == '') {

										$err = "COD amount field cannot be blank or 0 for AWB No. " . $v['awb'];
										return back()->with('error', $err);
									} elseif ($v['box_weightkgs'] <= 0 || $v['box_weightkgs'] == '' || $v['box_weightkgs'] == null) {

										$err = "BOX_WEIGHT(Kgs) field cannot be blank or 0 for AWB No. " . $v['awb'];
										return back()->with('error', $err);
									}

									$insert[] = [
										'data_received_date' => \Carbon\Carbon::now()->toDateString(),
										'awb' => trim($v['awb']),
										'order_id' => trim($v['shippers_reference_number']),
										'customer_name' => strtoupper(trim($v['customer_code'])),
										'collectable_value' => (strtolower(trim($v['payment_mode'])) == "prepaid") ? '0' : trim($v['cod_amount']),
										'payment_mode' => ucfirst(strtolower(trim($v['payment_mode']))),
										'item_description' => ($v['content_description'] == '') ? '-' : trim($v['content_description']),
										'consignee' => trim($v['consignee_name']),
										'consignee_address' => trim($v['consignee_address_line_1']) . ' ' . trim($v['consignee_address_line_2']) . ' ' . trim($v['consignee_address_line_3']) . ' ' . trim($v['consignee_address_line_4']),
										'destination_city' => trim($v['consignee_city']),
										'pincode' => trim($v['consignee_pincode']),
										'state' => '',
										'mobile' => trim($v['consignee_phone_number']) . ' / ' . trim($v['consignee_mobile']),
										'current_status' => 'Soft Data Upload',
										'prev_status' => '',
										'prev_sub_status' => '',
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username . ' - API',
										'pcs' => trim($v['piece']),
										'weight' => trim(strval($v['box_weightkgs'])),
										'prod_weight' => trim(strval($v['weight'])),
										'price' => trim($v['declared_value']),
										'branch' => trim($branch)
									];
								endif;
							}
						}
					}

					//echo "<pre>";print_r(json_encode($insert));die;
					if (!empty($insert)) {

						foreach ($insert as $in) {
							$consignment = Consignment::create($in);
							$insertedId = $consignment->id;

							ConsignmentUpdate::create([
								'consignment_id' => $insertedId,
								'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
								'location' => Auth::user()->branch,
								'last_updated_by' => Auth::user()->username . ' - API',
								'current_status' => 'Soft Data Upload',
								'remarks' => '',
								'bag_code' => '',
								'drs_code' => ''

							]);
						}
						if (!empty($duplicates)) {
							$awb = "";
							foreach ($duplicates as $value)
								$awb .= "$value, ";
							$awb = substr($awb, 0, -2);
							return back()->with('success', 'Records Inserted Successfully. Duplicates found and ignored - ' . $awb . '.');
						}

						return back()->with('success', 'Records Inserted Successfully.');
					}
				}
				$awb = "";
				foreach ($duplicates as $value)
					$awb .= "$value, ";
				$awb = substr($awb, 0, -2);
				return back()->with('success', 'Duplicates found and ignored - ' . $awb . '.');
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function importExcelTemp(Request $request)
	{

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();
			if (!empty($data) && $data->count()) {


				$mydata[] = $data->toArray();
				foreach ($mydata as $key => $value) {
					if (!empty($value)) {

						foreach ($value as $v) {
							if (isset($v['awb']) && !empty($v['awb'])):
								Consignment::WithoutTimestamps()->where('awb', $v['awb'])->update(['order_id' => $v['order']]);
							endif;
						}
					}
				}

				return back()->with('success', 'Records Inserted Successfully.');
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}



	public function reverseImportExcel(Request $request)
	{

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();
			//dd($temp);
			if (!empty($data) && $data->count()) {
				//echo "<pre>"; print_r($data->toArray()); die;
				$temp = $data->toArray();
				$temp2 = $temp[0]['air_waybill_number'];

				if (ReverseConsignment::where('awb', '=', $temp2)->exists()) {
					return back()->with('error', 'Duplicate Soft Data Entry.');
				} else {

					$mydata[] = $data->toArray();
					foreach ($mydata as $key => $value) {
						if (!empty($value)) {

							foreach ($value as $v) {

								if (isset($v['air_waybill_number']) && !empty($v['air_waybill_number'])):

									$branch = BranchPincode::where('pincode', $v['pincode'])->first();
									if (isset($branch)) {
										$branch = $branch->branch;
										if ($branch == '' || $branch == 'ODA')
											$branch = 'Other';
									} else {
										$branch = 'Other';
									}
									//echo "<pre>";print_r($v['datedd_mm_yyyy']);die;	
									//echo "<pre>"; 		
									//echo $dt = \Carbon\Carbon::parse($v['date_ddmmyyyy'])->toDateString(); die;
									$insert[] = [
										//'data_received_date' => \Carbon\Carbon::now()->toDateString(), 
										'data_received_date' => \Carbon\Carbon::parse($v['datedd_mm_yyyy'])->toDateString(),
										'awb' => trim($v['air_waybill_number']),
										'order_number' => $v['order_numberref_no.'],
										'customer_name' => $v['customer_code'],
										//'customer_code' => $v['customer_code'],
										'product' => $v['product'],
										'consignee' => $v['consignee'],
										'consignee_address' => $v['consignee_address1'] . ' ' . $v['consignee_address2'] . ' ' . $v['consignee_address3'],
										'destination_city' => $v['destination_city'],
										'pincode' => $v['pincode'],
										'state' => $v['state'],
										'mobile' => $v['mobile'] . ' / ' . $v['telephone'],
										'item_description' => $v['item_description'],
										'pcs' => $v['pieces'],
										'collectable_value' => $v['collectable_value'],
										'declared_value' => $v['declared_value'],
										'actual_weight' => $v['actual_weightg'],
										'volumetric_weight' => $v['volumetric_weightg'],
										'length' => $v['lengthcms'],
										'breadth' => $v['breadthcms'],
										'height' => $v['heightcms'],
										'issue_category' => $v['issue_category'],
										'merchant_id' => $v['merchant_id'],
										'merchant_name' => $v['merchant_name'],
										'merchant_mobile' => $v['merchant_mobile_no'],
										'merchant_address' => $v['merchant_address'],
										'merchant_city' => $v['merchant_city'],
										'merchant_state' => $v['merchant_state'],
										'merchant_pincode' => $v['merchant_pincode'],
										'request_id' => $v['reqid'],
										'request_type' => $v['requesttype'],
										'reason_of_return' => $v['reason_of_return'],
										'sku' => $v['sku'],
										'brand' => $v['brand'],
										'category' => $v['category'],
										'size' => $v['size'],
										'color' => $v['color'],
										'paytm_code' => $v['paytm_code'],
										'serial_or_imei_no' => $v['serialorimeino'],
										'current_status' => 'Soft Data Upload',
										'prev_status' => '',
										'branch' => $branch,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username . ' - API'
										/*'created_at' =>  \Carbon\Carbon::now()->toDateString(),
																																																														 'updated_at' =>  \Carbon\Carbon::now()->toDateString()*/
									];
								endif;
							}
						}
					}
				}

				if (!empty($insert)) {

					foreach ($insert as $in) {
						$consignment = ReverseConsignment::create($in);
						$insertedId = $consignment->id;

						ReverseConsignmentUpdate::create([
							'reverse_consignment_id' => $insertedId,
							'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
							'location' => 'New Delhi',
							'last_updated_by' => Auth::user()->username . ' - API',
							'current_status' => 'Soft Data Upload',
							'remarks' => '',
							'bag_code' => '',
							'drs_code' => ''

						]);
					}

					return back()->with('success', 'Insert Record successfully.');
				}
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	/**
	 * Push data into database
	 *
	 * @var array
	 */
	public function pushData(Request $request)
	{


		$data = $request['data'];

		if (!empty($data) && $data->count()) {
			//echo "<pre>"; print_r($data); die;			
			foreach ($data as $key => $value) {
				if (!empty($value)) {

					foreach ($value as $v) {

						if (isset($v['AirWayBillNO']) && !empty($v['AirWayBillNO'])):

							$branch = BranchPincode::where('pincode', $v['PickVendorPinCode'])->first();
							if (isset($branch)) {
								$branch = $branch->branch;
								if ($branch == '' || $branch == 'ODA')
									$branch = 'Other';
							} else {
								$branch = 'Other';
							}

							$insert[] = [
								'data_received_date' => \Carbon\Carbon::now()->toDateString(),
								//'data_received_date' => \Carbon\Carbon::parse($v['shipment_datedd_mm_yyyy'])->toDateString(),
								'awb' => $v['AirWayBillNO'],
								'order_id' => $v['ManifestID'],
								'customer_name' => $v['CustomerName'],
								'collectable_value' => $v['NetPayment'],
								'payment_mode' => $v['PaymentStatus'],
								/*'product' => $v['product'],*/
								'item_description' => $v['ProductDesc'],
								'consignee' => $v['CustomerName'],
								'consignee_address' => $v['CustomerAddress'],
								'destination_city' => $v['CustomerCity'],
								'pincode' => $v['ZipCode'],
								'destination_code' => $v['ZipCode'],
								'state' => $v['CustomerState'],
								'mobile' => $v['CustomerMobileNo'],
								'current_status' => 'Soft Data Upload',
								'prev_status' => '',
								'prev_sub_status' => '',
								//'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
								'last_updated_on' => \Carbon\Carbon::parse($v['shipment_datedd_mm_yyyy'])->toDateString(),
								//'last_updated_by' => Auth::user()->username . ' - API',

								'pcs' => $v['Quantity'],
								'weight' => $v['BillableWeight'],
								'price' => $v['ProductMRP'],


								'branch' => $branch,
								'shipper_name' => $v['PickupVendor'],
								'shipper_add1' => $v['PickVendorAddress'],
								'shipper_pin' => $v['PickVendorPinCode'],
								'shipper_tel_no' => $v['PickVendorPhoneNo'],
								'shipper_pin' => $v['PickVendorPinCode'],

								//'created_at' => \Carbon\Carbon::parse($v['shipment_datedd_mm_yyyy']),
								//'created_at' =>  \Carbon\Carbon::now()->toDateString(),
								// 'updated_at' =>  \Carbon\Carbon::now()->toDateString()
							];
						endif;
					}  //End inner loop
				} // end of if condition
			}


			if (!empty($insert)) {

				foreach ($insert as $in) {
					$consignment = Consignment::create($in);
					$insertedId = $consignment->id;

					ConsignmentUpdate::create([
						'consignment_id' => $insertedId,
						'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
						'location' => 'New Delhi',
						'last_updated_by' => Auth::user()->username . ' - API',
						'current_status' => 'Soft Data Upload',
						'remarks' => '',
						'bag_code' => '',
						'drs_code' => ''

					]);
				}

				return back()->with('success', 'Insert Record successfully.');
			}
		}

		return back()->with('error', 'Request body was empty.');
	}

	public function importPincodes()
	{
		return view('consignments.importPincodes');
	}

	public function uploadPincodes(Request $request)
	{

		if ($request->hasFile('import_file')) {

			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();

				$duplicates = array();

				$pinCodes = BranchPincode::all();

				$table_data = $pinCodes->toArray();
				//echo "<pre>"; print_r($table_data); die();
				foreach ($org_arr as $key => $value) {
					foreach ($table_data as $y) {
						//echo trim($y['pincode']).", ".trim($value['pincode']); die();
						if (trim($y['pincode']) == trim($value['pincode'])) {
							$duplicates[] = $value['pincode'];
							unset($org_arr[$key]);
						}
					}
				}
				//echo "<pre>"; print_r($duplicates); echo "<hr/>";
				//echo "<pre>"; print_r($org_arr); 
				$mydata[] = $org_arr;
				foreach ($mydata as $key => $value) {
					if (!empty($value)) {

						foreach ($value as $v) {

							if (isset($v['pincode']) && !empty($v['pincode'])):
								//echo trim($v['district']); die();
								$insert[] = [
									'pincode' => trim($v['pincode']),
									'state' => ucwords(strtolower(trim($v['state']))),
									'district' => ucwords(strtolower(trim($v['district']))),
									'branch' => ucwords(strtolower(trim($v['branch']))),
									'branch_code' => strtoupper(trim($v['branch_code'])),

								];
							endif;
						}
					}
				}

				if (!empty($insert)) {

					foreach ($insert as $in) {
						BranchPincode::create($in);
					}

					if (!empty($duplicates)) {
						$pincodes = "";
						foreach ($duplicates as $value)
							$pincodes .= "$value, ";
						$pincodes = substr($pincodes, 0, -2);
						return back()->with('success', 'Records Inserted Successfully. Duplicates Pin Codes found and ignored - ' . $pincodes . '.');
					}

					return back()->with('success', 'Records Inserted Successfully.');
				}
			}
		}
		//die("khan");
		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function importDpPincodes()
	{
		$dps = DB::table('aggr_delivery_partners')->get();
		return view('consignments.importDpPincodes', compact('dps'));
	}

	public function uploadDpPincodes(Request $request)
	{

		if ($request->hasFile('import_file')) {

			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();

				$duplicates = array();

				$pinCodes = BranchPincode::all();

				$table_data = $pinCodes->toArray();
				//echo "<pre>"; print_r($table_data); die();
				foreach ($org_arr as $key => $value) {
					foreach ($table_data as $y) {
						//echo trim($y['pincode']).", ".trim($value['pincode']); die();
						if (trim($y['pincode']) == trim($value['pincode'])) {
							$duplicates[] = $value['pincode'];
							unset($org_arr[$key]);
						}
					}
				}
				//echo "<pre>"; print_r($duplicates); echo "<hr/>";
				//echo "<pre>"; print_r($org_arr); die;
				$mydata[] = $org_arr;
				$notFounds = '';
				foreach ($mydata as $value) {
					//echo "<pre>";print_r($value);die;
					if (!empty($value)) {

						foreach ($value as $v) {
							//echo trim($v['dp_name']);die;
							//echo "<pre>";print_r($v);die;
							$dp_name = User::select('id')->where('name', trim($v['dp_name']))->where('user_type', '9')->first();
							//echo $dp_name->id;die;
							if ($dp_name) {
								if (isset($v['pincode']) && !empty($v['pincode'])):
									//echo trim($v['district']); die();
									$insert[] = [
										'user_id' => $dp_name->id,
										'pincode' => trim($v['pincode']),
										'state' => ucwords(strtolower(trim($v['state']))),
										'city' => ucwords(strtolower(trim($v['city']))),
										'branch' => ucwords(strtolower(trim($v['branch']))),

									];
								endif;
							} else {
								$notFounds .= $v['dp_name'] . ", ";
							}
						}
					}
				}
				//echo $notFounds;die;
				if (!empty($insert)) {

					foreach ($insert as $in) {
						DpPincode::create($in);
					}

					if (!empty($duplicates)) {
						$pincodes = "";
						foreach ($duplicates as $value)
							$pincodes .= "$value, ";
						$pincodes = substr($pincodes, 0, -2);
						return back()->with('success', 'Records Inserted Successfully. Duplicates Pin Codes found and ignored - ' . $pincodes . '.');
					}
					if ($notFounds != '')
						return back()->with('success', 'Records Inserted Successfully. Some Pin Codes - ' . $notFounds . ' ignored. Reason Delivery Partner has not been added to our database.');
					else
						return back()->with('success', 'Records Inserted Successfully.');
				} elseif ($notFounds != '') {
					//die("faraz");
					return back()->with('error', 'Pin Codes - ' . $notFounds . ' ignored. Reason Delivery Partner has not been added to our database.');
				} else {
					//die("khan");
					return back()->with('error', 'Please Check your file, Something is wrong there.');
				}
			}
		}
		//die("khan");
		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function importPincodesTat()
	{
		return view('consignments.importPincodesTat');
	}

	public function uploadPincodesTat(Request $request)
	{

		if ($request->hasFile('import_file')) {

			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();

				$duplicates = array();

				$pinCodes = BranchPincodeTat::all();

				$table_data = $pinCodes->toArray();
				//echo "<pre>"; print_r($table_data); die();
				foreach ($org_arr as $key => $value) {
					foreach ($table_data as $y) {
						//echo trim($y['pincode']).", ".trim($value['pincode']); die();
						if (trim($y['pincode']) == trim($value['pincode'])) {
							$duplicates[] = $value['pincode'];
							unset($org_arr[$key]);
						}
					}
				}
				//echo "<pre>"; print_r($duplicates); echo "<hr/>";
				//echo "<pre>"; print_r($org_arr); 
				$mydata[] = $org_arr;
				foreach ($mydata as $key => $value) {
					if (!empty($value)) {

						foreach ($value as $v) {

							if (isset($v['pincode']) && !empty($v['pincode'])):
								//echo trim($v['district']); die();
								$insert[] = [
									'pincode' => trim($v['pincode']),
									'del_tat' => trim($v['del_tat']),
									'mum_tat' => trim($v['mum_tat']),
									'bang_tat' => trim($v['bang_tat']),
									'kol_tat' => trim($v['kol_tat']),

								];
							endif;
						}
					}
				}

				if (!empty($insert)) {

					foreach ($insert as $in) {
						BranchPincodeTat::create($in);
					}

					if (!empty($duplicates)) {
						$pincodes = "";
						foreach ($duplicates as $value)
							$pincodes .= "$value, ";
						$pincodes = substr($pincodes, 0, -2);
						return back()->with('success', 'Records Inserted Successfully. Duplicates Pin Codes found and ignored - ' . $pincodes . '.');
					}

					return back()->with('success', 'Records Inserted Successfully.');
				}
			}
		}
		//die("khan");
		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function importExcelTest(Request $request)
	{ //die("faraz");
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {
				//echo "<pre>"; print_r($data); die;
				$mydata[] = $data->toArray();
				foreach ($mydata as $key => $value) {
					if (!empty($value)) {

						foreach ($value as $v) {
							//echo "<pre>";print_r($v);die;
							//echo $dt = \Carbon\Carbon::parse($v['date_ddmmyyyy'])->toDateString(); die;
							Consignment::where('awb', $v['awb'])->update(['collectable_value' => $v['price']]);
						}
					}
				}
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function changeBranch()
	{
		$branches = User::where('user_type', '4')->where('is_searchable', '1')->orderBy('username', 'asc')->get();
		return view('consignments.changeBranch', compact('branches'));
	}

	public function doChangeBranch(Request $request)
	{
		$datas = preg_split("/(\r\n|\n|\r)/", $request->awbs);

		if (!empty($datas)) {
			$founds = $notfounds = $errorFounds = array();
			foreach ($datas as $data) {
				//echo "<pre>";print_r($data);die("khan");
				$consignment = Consignment::select('id', 'awb', 'current_status')->where('awb', trim($data))->first();
				//echo $consignment->current_status;die;
				if ($consignment) {
					if ($consignment->current_status == \Config::get('constants.baggingCreated') || $consignment->current_status == \Config::get('constants.inScanbranch') || $consignment->current_status == \Config::get('constants.deliveryStatus3')) {
						$consignment->updateUntouched([
							'branch' => trim($request->to_branch),
						]);
						$founds[] = trim($consignment->awb);
					} else {
						$errorFounds[] = trim($consignment->awb);
					}
				} else
					$notfounds[] = trim($data);
			}
		}

		return redirect()->back()->with(['founds' => $founds, 'notfounds' => $notfounds, 'errorFounds' => $errorFounds]);
		//return view('consignments.changeBranch',compact('branches','founds','notfounds','errorFounds'));

	}

	// Code By Shivam 22 May 2021
	public function pickupImportExcel(Request $request)
	{
		// 		die("shivam");
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();




				$date = \Carbon\Carbon::today()->subDays(30)->toDateString();

				//DB::enableQueryLog();


				$PickupOrder = PickupOrder::select('seller_name')->whereDate('created_at', '>=', $date)->orderBy('updated_at', 'desc')->get();

				//dd(DB::getQueryLog());

				$table_data = $PickupOrder->toArray();

				// echo "<pre>";print_r($table_data);die;

				// echo "<pre>";print_r($org_arr);die;
				// echo "<pre>";print_r($duplicates);die;
				if (!empty($org_arr)) {
					// echo "shivam";die;
					$mydata[] = $org_arr;

					foreach ($mydata as $key => $value) {

						if (!empty($value)) {

							foreach ($value as $v) {
								// 			dd($v);die();
								if (isset($v['seller_name']) && !empty($v['seller_name'])):

									$branch = BranchPincode::where('pincode', $v['seller_pincode'])->first();
									if (isset($branch)) {
										$branch = $branch->branch;
										if ($branch == '' || $branch == 'ODA')
											$branch = 'TBA';
									} else {
										$branch = 'TBA';
									}


									$insert[] = [
										'seller_name' => trim($v['seller_name']),
										'client_name' => trim($v['client_name']),
										'seller_address' => trim($v['seller_address_line_1']) . ' ' . trim($v['seller_address_line_2']),
										'client_address' => trim($v['client_address_line_1']) . ' ' . trim($v['client_address_line_2']),
										'seller_pincode' => trim($v['seller_pincode']),
										'client_pincode' => trim($v['client_pincode']),
										'pickup_image' => trim($v['pickup_image']),
										'pickup_type' => trim($v['pickup_type']),
										'pickup_time' => trim($v['pickup_time']),
										'check_list' => trim($v['check_list']),
										'pickup_quantity' => trim($v['pickup_quantity']),
										'awb' => trim($v['awb']),
										'seller_contact_number' => trim($v['seller_mobile']),
										'client_contact_number' => trim($v['client_contact_number']),
										'current_status' => 'Soft Data Upload',
										'prev_status' => '',
										'manifest_image_url' => '',
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username . ' - API',
										'branch' => trim($branch)
									];
								endif;
							}
						}
					}

					//echo "<pre>";print_r(json_encode($insert));die;
					if (!empty($insert)) {

						foreach ($insert as $in) {
							$PickupOrder = PickupOrder::create($in);
							$insertedId = $PickupOrder->id;

							PickupOrderUpdate::create([
								'pickup_order_id' => $insertedId,
								'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
								'location' => Auth::user()->branch,
								'last_updated_by' => Auth::user()->username . ' - API',
								'current_status' => 'Soft Data Upload',
								'remarks' => '',
								'prs_code' => ''

							]);
						}

						return back()->with('success', 'Records Inserted Successfully.');
					}
				}
				// $awb="";
				// foreach($duplicates as $value)
				// 	$awb.= "$value, ";
				// $awb = substr($awb, 0, -2);
				return back()->with('success', 'Duplicates found and ignored .');
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}
	// Code End By SHivam

	public function importExcel3Pl(Request $request)
	{ //die("faraz");
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();

				$temp = $duplicates = array();
				foreach ($org_arr as $org) {
					if (in_array(trim($org['awb']), $temp))
						$duplicates[] = trim($org['awb']);
					$temp[] = trim($org['awb']);
				}

				if (!empty($duplicates)) {
					foreach ($duplicates as $value) {
						foreach ($org_arr as $subKey => $subArray) {
							if (trim($subArray["awb"]) == trim($value)) {
								unset($org_arr[$subKey]);
							}
						}
					}
				}


				$date = \Carbon\Carbon::today()->subDays(30)->toDateString();

				//DB::enableQueryLog();


				$consignments = Consignment::select('awb')->whereDate('created_at', '>=', $date)->orderBy('updated_at', 'desc')->get();

				//dd(DB::getQueryLog());

				$table_data = $consignments->toArray();

				//echo "<pre>";print_r($table_data);die;

				foreach ($table_data as $key => $value) {
					foreach ($org_arr as $subKey => $subArray) {
						if ($subArray["awb"] == trim($value['awb'])) {
							$duplicates[] = trim($value['awb']);
							unset($org_arr[$subKey]);
						}
					}
				}
				//echo "<pre>";print_r($org_arr);die;
				//echo "<pre>";print_r($duplicates);die;
				if (!empty($org_arr)) {
					$mydata[] = $org_arr;

					foreach ($mydata as $key => $value) {

						if (!empty($value)) {

							foreach ($value as $v) {
								//dd($v);die();
								if (isset($v['awb']) && !empty($v['awb'])):

									$branch = BranchPincode::where('pincode', $v['consignee_pincode'])->first();
									if (isset($branch)) {
										$branch = $branch->branch;
										if ($branch == '' || $branch == 'ODA')
											$branch = 'TBA';
									} else {
										$branch = 'TBA';
									}
									if ($v['payment_mode'] == 'COD' && $v['cod_amount'] <= 0 || $v['payment_mode'] == 'COD' && $v['cod_amount'] == null || $v['payment_mode'] == 'COD' && $v['cod_amount'] == '') {

										$err = "COD amount field cannot be blank or 0 for AWB No. " . $v['awb'];
										return back()->with('error', $err);
									} elseif ($v['box_weightkgs'] <= 0 || $v['box_weightkgs'] == '' || $v['box_weightkgs'] == null) {

										$err = "BOX_WEIGHT(Kgs) field cannot be blank or 0 for AWB No. " . $v['awb'];
										return back()->with('error', $err);
									}

									$insert[] = [
										'data_received_date' => \Carbon\Carbon::now()->toDateString(),
										'awb' => trim($v['awb']),
										'order_id' => trim($v['shippers_reference_number']),
										'customer_name' => strtoupper(trim($v['customer_code'])),
										'collectable_value' => (strtolower(trim($v['payment_mode'])) == "prepaid") ? '0' : trim($v['cod_amount']),
										'payment_mode' => ucfirst(strtolower(trim($v['payment_mode']))),
										'item_description' => ($v['content_description'] == '') ? '-' : trim($v['content_description']),
										'consignee' => trim($v['consignee_name']),
										'consignee_address' => trim($v['consignee_address_line_1']) . ' ' . trim($v['consignee_address_line_2']) . ' ' . trim($v['consignee_address_line_3']) . ' ' . trim($v['consignee_address_line_4']),
										'destination_city' => trim($v['consignee_city']),
										'pincode' => trim($v['consignee_pincode']),
										'state' => '',
										'mobile' => trim($v['consignee_phone_number']) . ' / ' . trim($v['consignee_mobile']),
										'current_status' => 'Soft Data Upload',
										'prev_status' => '',
										'prev_sub_status' => '',
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username . ' - API',
										'pcs' => trim($v['piece']),
										'weight' => trim(strval($v['box_weightkgs'])),
										'prod_weight' => trim(strval($v['weight'])),
										'price' => trim($v['declared_value']),
										'branch' => trim($branch)
									];
								endif;
							}
						}
					}

					//echo "<pre>";print_r(json_encode($insert));die;
					if (!empty($insert)) {

						foreach ($insert as $in) {
							$consignment = Consignment::create($in);

							$insertedId = $consignment->id;

							ConsignmentUpdate::create([
								'consignment_id' => $insertedId,
								'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
								'location' => Auth::user()->branch,
								'last_updated_by' => Auth::user()->username . ' - API',
								'current_status' => 'Soft Data Upload',
								'remarks' => '',
								'bag_code' => '',
								'drs_code' => ''

							]);
						}
						if (!empty($duplicates)) {
							$awb = "";
							foreach ($duplicates as $value)
								$awb .= "$value, ";
							$awb = substr($awb, 0, -2);
							return back()->with('success', 'Records Inserted Successfully. Duplicates found and ignored - ' . $awb . '.');
						}

						return back()->with('success', 'Records Inserted Successfully.');
					}
				}
				$awb = "";
				foreach ($duplicates as $value)
					$awb .= "$value, ";
				$awb = substr($awb, 0, -2);
				return back()->with('success', 'Duplicates found and ignored - ' . $awb . '.');
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function uploadExcel($type)
	{
		return view('orders.importExport', compact('type'));
	}

	public function doUploadExcel(Request $request)
	{ //die("doUploadExcel");
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();

				$temp = $duplicates = array();
				foreach ($org_arr as $org) {
					if (in_array(trim($org['awb']), $temp))
						$duplicates[] = trim($org['awb']);
					$temp[] = trim($org['awb']);
				}

				if (!empty($duplicates)) {
					foreach ($duplicates as $value) {
						foreach ($org_arr as $subKey => $subArray) {
							if (trim($subArray["awb"]) == trim($value)) {
								unset($org_arr[$subKey]);
							}
						}
					}
				}


				$date = \Carbon\Carbon::today()->subDays(30)->toDateString();

				//DB::enableQueryLog();


				$consignments = Order::select('awb')->whereDate('created_at', '>=', $date)->orderBy('updated_at', 'desc')->get();

				//dd(DB::getQueryLog());

				$table_data = $consignments->toArray();

				//echo "<pre>";print_r($table_data);die;

				foreach ($table_data as $key => $value) {
					foreach ($org_arr as $subKey => $subArray) {
						if ($subArray["awb"] == trim($value['awb'])) {
							$duplicates[] = trim($value['awb']);
							unset($org_arr[$subKey]);
						}
					}
				}
				//echo "<pre>";print_r($org_arr);die;
				//echo "<pre>";print_r($duplicates);die;
				if (!empty($org_arr)) {
					$mydata[] = $org_arr;

					foreach ($mydata as $value) {

						if (!empty($value)) {

							foreach ($value as $v) {
								$cust_code = User::where('username', 'like', trim($v['customer_code']))->where('is_active', 1)->first();
								if (!$cust_code) {
									//$err = "Wrong Customer Code";
									//return $this->response->errorInternalError($err);
									return back()->with('error', 'Wrong Customer Code for awb no. - ' . $v['awb']);
								}
								$cust_id = $cust_code->id;
								//dd($v);die();
								if (isset($v['awb']) && !empty($v['awb'])):


									if ($v['payment_mode'] == 'COD' && $v['cod_amount'] <= 0 || $v['payment_mode'] == 'COD' && $v['cod_amount'] == null || $v['payment_mode'] == 'COD' && $v['cod_amount'] == '') {
										$err = "COD amount field cannot be blank or 0 for AWB No. " . $v['awb'];
										return back()->with('error', $err);
									}
									if ($v['weightkgs'] <= 0 || $v['weightkgs'] == '' || $v['weightkgs'] == null) {
										$err = "WEIGHT field cannot be blank or 0 for AWB No. " . $v['awb'];
										return back()->with('error', $err);
									}

									$insert[] = [
										'awb' => trim($v['awb']),
										'order_id' => trim($v['order_id']),
										'customer_name' => strtoupper(trim($v['customer_code'])),
										'collectable_value' => (strtolower(trim($v['payment_mode'])) == "prepaid") ? '0' : trim($v['cod_amount']),
										'payment_mode' => ucfirst(strtolower(trim($v['payment_mode']))),
										'item_description' => ($v['content_description'] == '') ? '-' : trim($v['content_description']),
										'consignee' => trim($v['consignee_name']),
										'consignee_address' => trim($v['consignee_address_line_1']) . ' ' . trim($v['consignee_address_line_2']) . ' ' . trim($v['consignee_address_line_3']) . ' ' . trim($v['consignee_address_line_4']),
										'destination_city' => trim($v['consignee_city']),
										'pincode' => trim($v['consignee_pincode']),
										'state' => trim($v['consignee_state']),
										'mobile' => trim($v['consignee_mobile']),
										'pickup_location_name' => trim($v['pickup_name']),
										'pickup_location_address' => trim($v['pickup_address']),
										'pickup_location_city' => trim($v['pickup_city']),
										'pickup_location_pincode' => trim($v['pickup_pincode']),
										'pickup_location_state' => trim($v['pickup_state']),
										'pickup_location_contact_number' => trim($v['pickup_mobile']),
										'pcs' => trim($v['quantity']),
										'weight' => trim(strval($v['weightkgs'])),
										'price' => trim($v['declared_value']),
										'length' => trim($v['length']),
										'width' => trim($v['width']),
										'height' => trim($v['height']),
										'current_status' => 'Soft Data Upload',
										'mapped_status' => 'Soft Data Upload',
										'mapped_codes' => 'PENP',
										'remarks' => 'Soft Data Upload',
										'prev_status' => '',
										'user_id' => $cust_id,
										'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
										'last_updated_by' => Auth::user()->username . ' - API',

									];
								endif;
							}
						}
					}
					//echo "<pre>";print_r(json_encode($insert));die;
					if (!empty($insert)) {

						foreach ($insert as $in) {
							$consignment = Order::create($in);
							// echo $consignment->id;die("faraz");
							// $insertedId = $consignment->id;
							// die($consignment->id);
							$conUpdate = [
								'order_id' => $consignment->id,
								'location' => Auth::user()->branch,
								'last_updated_by' => Auth::user()->username . ' - API',
								'current_status' => 'Soft Data Upload',
								'remarks' => 'Soft Data Upload'
							];
							//echo "<pre>";print_r($conUpdate);die;
							//DB::enableQueryLog();
							OrderUpdate::create($conUpdate);
							//dd(DB::getQueryLog());
						}
						if (!empty($duplicates)) {
							$awb = "";
							foreach ($duplicates as $value)
								$awb .= "$value, ";
							$awb = substr($awb, 0, -2);
							return back()->with('success', 'Records Inserted Successfully. Duplicates found and ignored - ' . $awb . '.');
						}

						return back()->with('success', 'Records Inserted Successfully.');
					}
				}
				$awb = "";
				foreach ($duplicates as $value)
					$awb .= "$value, ";
				$awb = substr($awb, 0, -2);
				return back()->with('success', 'Duplicates found and ignored - ' . $awb . '.');
			}
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}

	public function doUploadExcelWeightDimension(Request $request)
	{ //die("doUploadExcel");
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');

		if ($request->hasFile('import_file')) {
			$path = $request->file('import_file')->getRealPath();

			$data = Excel::load($path, function ($reader) {
			})->get();

			if (!empty($data) && $data->count()) {

				$org_arr = $data->toArray();
				$notFounds = [];

				//echo "<pre>";print_r($duplicates);die;
				if (!empty($org_arr)) {
					$mydata[] = $org_arr;

					foreach ($mydata as $value) {

						if (!empty($value)) {

							foreach ($value as $v) {
                                // echo "<pre>";print_r($v);die;
								if (isset($v['awb']) && !empty($v['awb'])) {
									$order = Order::where('awb', 'like', trim($v['awb']))->first();
									if ($order) {
										if (trim($v['weight']) != '') {
											$order->updateUntouched([
												"updated_weight" => trim($v['weight'])
											]);
										}

										if (trim($v['length']) != '') {
											$order->updateUntouched([
												"updated_length" => trim($v['length'])
											]);
										}

										if (trim($v['width']) != '') {
											$order->updateUntouched([
												"updated_width" => trim($v['width'])
											]);
										}

										if (trim($v['height']) != '') {
											$order->updateUntouched([
												"updated_height" => trim($v['height'])
											]);
										}

										if (trim($v['item_description']) != '') {
											$order->updateUntouched([
												"updated_item_description" => trim($v['item_description'])
											]);
										}
									} else {
										$notFounds[] = trim($v['awb']);
									}
								}
							}
						}
					}
					//echo "<pre>";print_r(json_encode($insert));die;

					if (!empty($notFounds)) {
						$awb = "";
						foreach ($notFounds as $value)
							$awb .= "$value, ";
						$awb = substr($awb, 0, -2);
						return back()->with('success', 'Records Updated Successfully. These records could not be found - ' . $awb . '.');
					}

					return back()->with('success', 'Records Updated Successfully.');
				}
			}

			return back()->with('error', 'Please Check your file, Something is wrong there.');
		}

		return back()->with('error', 'Please Check your file, Something is wrong there.');
	}
}
