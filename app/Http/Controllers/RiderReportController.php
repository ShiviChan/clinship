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


class RiderReportController extends Controller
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
        $branches = User::select('username')->where('user_type', '4')->where('is_searchable','1')->orderBy('username', 'asc')->get();    
        $date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$branch = Input::get('branch');
		$order_by = Input::get('order_by');
		$current_date = \Carbon\Carbon::today()->toDateString();
		
		if(!empty($date_from) && !empty($date_to))
		{
		  $current_date_from = $date_from;
		  $current_date_to = $date_to;
		}
		else
		{
			$current_date_from = \Carbon\Carbon::today()->toDateString();
		    $current_date_to = \Carbon\Carbon::today()->toDateString();
		}
		
		$results = DB::table('consignments') 
									->join('drs', 'consignments.drs_id', '=', 'drs.id')
						            ->select('drs.delivery_boy', 'drs.mobile', \DB::raw('count(*) delivered'),  'consignments.branch')
									->where(\DB::raw('date(consignments.updated_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(consignments.updated_at)'), '<=', $current_date_to)
									->where(\DB::raw('consignments.current_status'), 'Delivered');
									
		$total_ofd = DB::table('consignment_updates') 
							->select(\DB::raw('count(distinct consignment_id) total_ofd'),  'location')
							->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
							->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
							->whereIn('current_status', ['Out for Delivery']);
							
		 $total_shipments_recieved = DB::table('consignment_updates') 
							->select(\DB::raw('count(distinct consignment_id) total_shipments_recieved'),  'location')
							->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
							->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
							->whereIn('current_status', ['Shipment Received At BRANCH']);
														 
		$ofd_not_closed = DB::table('consignments') 
							->select(\DB::raw('count(*) ofd_not_closed'))
							->where(\DB::raw('date(updated_at)'), '>=', $current_date_from)
							->where(\DB::raw('date(updated_at)'), '<=', $current_date_to)
							->whereIn('current_status', ['Out for Delivery']);												 
		
        
        if(!empty($branch)) 
		{
			$results = $results->where(\DB::raw('consignments.branch'), $branch);
			$total_ofd = $total_ofd->where('location', $branch);
			$total_shipments_recieved = $total_shipments_recieved->where('location', $branch);
			$ofd_not_closed = $ofd_not_closed->where('branch', $branch);
		}			
		if(!empty($order_by))
		{
			$results = $results->groupBy(\DB::raw('drs.delivery_boy'))->orderBy($order_by)->get();
		}
		else
		{
			$results = $results->groupBy(\DB::raw('drs.delivery_boy')) ->orderBy('delivered', 'DSC')->get();
		}
		
		$branchy = $branch;
	    $total_ofd = $total_ofd->groupBy('location')->get();
		$total_shipments_recieved = $total_shipments_recieved->groupBy('location')->get();
		$ofd_not_closed = $ofd_not_closed->get();
		
		$total_ofd_array = array();
		$total_shipments_recieved_array = array();
		
		
		$total_ofd_count = 0;
		$total_receieved_count = 0;
		foreach($total_ofd as $row)
		{
			$total_ofd_array[strtolower($row->location)] = $row->total_ofd;
			$total_ofd_count = $total_ofd_count + $row->total_ofd;
		}
		foreach($total_shipments_recieved as $row)
		{
			$total_shipments_recieved_array[strtolower($row->location)] = $row->total_shipments_recieved;
			$total_receieved_count = $total_receieved_count + $row->total_shipments_recieved;
		}
		
		return view('rider_report.index', compact('results', 'branches', 'order_by', 'date_from', 'date_to', 'current_date', 'branchy', 'total_ofd_array', 
		                                          'total_shipments_recieved_array', 'total_ofd_count', 'total_receieved_count',
												  'ofd_not_closed'));
    }


    public function export(Request $request)
	{
		
		ini_set('max_execution_time', 1200);
		ini_set('memory_limit', '512M');
       
	    $date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$branch = Input::get('branch');
		$order_by = Input::get('order_by'); 
		$detailed_report = Input::get('report'); 
		
	        return Excel::create('Rider_delivery_performance', function($excel) use ($date_from, $date_to, $branch, $order_by, $detailed_report) {
            																			
            $excel->sheet('datas', function($sheet) use ($date_from,$date_to, $branch, $order_by, $detailed_report)
            {
				if(!empty($date_from) && !empty($date_to))
				{
				  $current_date_from = $date_from;
				  $current_date_to = $date_to;
				}
				else
				{
					$current_date_from = \Carbon\Carbon::today()->toDateString();
					$current_date_to = \Carbon\Carbon::today()->toDateString();
				}
				
				$results = DB::table('consignments') 
											->join('drs', 'consignments.drs_id', '=', 'drs.id')
											->select('drs.delivery_boy', 'drs.mobile', \DB::raw('count(*) delivered'),  'consignments.branch')
											->where(\DB::raw('date(consignments.updated_at)'), '>=', $current_date_from)
											->where(\DB::raw('date(consignments.updated_at)'), '<=', $current_date_to)
											->where(\DB::raw('consignments.current_status'), 'Delivered');
											
				$total_ofd = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) total_ofd'),  'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->whereIn('current_status', ['Out for Delivery']);
									
				 $total_shipments_recieved = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) total_shipments_recieved'),  'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->whereIn('current_status', ['Shipment Received At BRANCH']);
																 
				$ofd_not_closed = DB::table('consignments') 
									->select(\DB::raw('count(*) ofd_not_closed'))
									->where(\DB::raw('date(updated_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(updated_at)'), '<=', $current_date_to)
									->whereIn('current_status', ['Out for Delivery']);												 
				
				
				if(!empty($branch)) 
				{
					$results = $results->where(\DB::raw('consignments.branch'), $branch);
					$total_ofd = $total_ofd->where('location', $branch);
					$total_shipments_recieved = $total_shipments_recieved->where('location', $branch);
					$ofd_not_closed = $ofd_not_closed->where('branch', $branch);
				}			
				if(!empty($order_by))
				{
					$results = $results->groupBy(\DB::raw('drs.delivery_boy'))->orderBy($order_by)->get();
				}
				else
				{
					$results = $results->groupBy(\DB::raw('drs.delivery_boy')) ->orderBy('delivered', 'DSC')->get();
				}
				
				$branchy = $branch;
				$total_ofd = $total_ofd->groupBy('location')->get();
				$total_shipments_recieved = $total_shipments_recieved->groupBy('location')->get();
				$ofd_not_closed = $ofd_not_closed->get();
				
				$total_ofd_array = array();
				$total_shipments_recieved_array = array();
				
				
				$total_ofd_count = 0;
				$total_receieved_count = 0;
				foreach($total_ofd as $row)
				{
					$total_ofd_array[strtolower($row->location)] = $row->total_ofd;
					$total_ofd_count = $total_ofd_count + $row->total_ofd;
				}
				foreach($total_shipments_recieved as $row)
				{
					$total_shipments_recieved_array[strtolower($row->location)] = $row->total_shipments_recieved;
					$total_receieved_count = $total_receieved_count + $row->total_shipments_recieved;
				}	 
					 
					$arr =array();
				
					foreach ($results as $data) 
					{
							if(array_key_exists(strtolower($data->branch), $total_shipments_recieved_array))
							{
							  $shipment_recieved = 	$total_shipments_recieved_array[strtolower($data->branch)];
							}
							else
							{
								$shipment_recieved = '-';
							}
							if(array_key_exists(strtolower($data->branch), $total_ofd_array))
							{
							  $total_ofd_count = 	$total_ofd_array[strtolower($data->branch)];
							}
							else
							{
								$total_ofd_count = '-';
							}
							$row =  array($data->branch, $data->delivery_boy, $data->mobile, $data->delivered, $total_ofd_count, $shipment_recieved);
							array_push($arr, $row);
					}
					
				  $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row

					$sheet->prependRow(1, array(
                    'Branch',
					'Delivery Boy',
					'Mobile',
					'Delivered',
					'Total Shipments OFD By Branch',
					'Total Shipments Recieved in Branch'
                ));
                

				$sheet->cells('A1:AH1', function($cells) {
				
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
	
	
	
	
	
	
	 public function detailed_export(Request $request)
	{
		ini_set('max_execution_time', 5000);
		ini_set('memory_limit', '3000M');
       
	    $date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$branch = Input::get('branch');
		$order_by = Input::get('order_by'); 
		$detailed_report = Input::get('report'); 
		
		if(!empty($date_from) && !empty($date_to))
		{
		  $current_date_from = $date_from;
		  $current_date_to = $date_to;
		}
		else
		{
			$current_date_from = \Carbon\Carbon::today()->toDateString();
			$current_date_to = \Carbon\Carbon::today()->toDateString();
		}
		
	        return Excel::create('Rider_detailed_report', function($excel) use ($current_date_from, $current_date_to, $branch, $order_by, $detailed_report) {
            																			
            $excel->sheet('datas', function($sheet) use ($current_date_from, $current_date_to, $branch, $order_by, $detailed_report)
            {
					if(!empty($branch))
				    {
					 /*$detailed_report = ConsignmentUpdate::select('consignment_id', 'current_status', 'created_at', 'drs_code', 'remarks', 'location', 'last_updated_by')
											->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
											->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
											->whereIn('id', function($query) use ($current_date_from, $current_date_to, $branch)
																			{
																				$query->select(\DB::raw('max(id)'))
																					  ->from('consignment_updates')
																					  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																					  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																					  ->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to, $branch)
																													{
																														$query->select(\DB::raw('distinct consignment_id'))
																															  ->from('consignment_updates')
																															  ->where('current_status', 'Out for Delivery')
																															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																															  ->where('location', $branch);
																													})
																					  ->groupBy('consignment_id'); 																											
																			})
											->with(array('consignment'=>function($query)
																		   {
																				$query->select('id','AWB', 'drs_id', 'customer_name', 'collectable_value', 'payment_mode', 'item_description', 'consignee', 
																								'consignee_address', 'mobile', 'branch', 'updated_by_platform')
																					  ->with(array('drs' => function($query){
																						           $query->select('id', 'delivery_boy');   
																					                         }
																										 ));			 
																		   }
																		));*/
																		
																		
						$detailed_report = DB::table('consignment_updates')
					                        ->join('consignments', 'consignments.id', '=', 'consignment_updates.consignment_id')
											->join('drs', 'drs.id', '=', 'consignments.drs_id')
											->select('consignment_updates.consignment_id', 'consignment_updates.current_status', 'consignment_updates.created_at',
 											         'consignment_updates.drs_code', 'consignment_updates.remarks', 'consignment_updates.location', 
													 'consignment_updates.last_updated_by', 'consignments.AWB', 
													 'consignments.customer_name', 'consignments.collectable_value', 'consignments.payment_mode', 
													 'consignments.item_description', 'consignments.consignee', 'consignments.consignee_address', 
													 'consignments.mobile', 'consignments.branch', 'consignments.updated_by_platform', 'drs.delivery_boy', \DB::raw('drs.mobile as del_mob'))
					                        ->where(\DB::raw('date(consignment_updates.created_at)'), '>=', $current_date_from)
											->where(\DB::raw('date(consignment_updates.created_at)'), '<=', $current_date_to)
											->whereIn('consignment_updates.id', function($query) use ($current_date_from, $current_date_to, $branch)
																			{
																				$query->select(\DB::raw('max(id)'))
																					  ->from('consignment_updates')
																					  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																					  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																					  ->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to, $branch)
																													{
																														$query->select(\DB::raw('distinct consignment_id'))
																															  ->from('consignment_updates')
																															  ->where('current_status', 'Out for Delivery')
																															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																															  ->where('location', $branch);
																													})
																					  ->groupBy('consignment_id'); 																											
																			});													
																		
				   }
				   else
				   {
					$detailed_report = DB::table('consignment_updates')
					                        ->join('consignments', 'consignments.id', '=', 'consignment_updates.consignment_id')
											->join('drs', 'drs.id', '=', 'consignments.drs_id')
											->select('consignment_updates.consignment_id', 'consignment_updates.current_status', 'consignment_updates.created_at',
 											         'consignment_updates.drs_code', 'consignment_updates.remarks', 'consignment_updates.location', 
													 'consignment_updates.last_updated_by', 'consignments.AWB', 
													 'consignments.customer_name', 'consignments.collectable_value', 'consignments.payment_mode', 
													 'consignments.item_description', 'consignments.consignee', 'consignments.consignee_address', 
													 'consignments.mobile', 'consignments.branch', 'consignments.updated_by_platform', 'drs.delivery_boy', \DB::raw('drs.mobile as del_mob'))
					                        ->where(\DB::raw('date(consignment_updates.created_at)'), '>=', $current_date_from)
											->where(\DB::raw('date(consignment_updates.created_at)'), '<=', $current_date_to)
											->whereIn('consignment_updates.id', function($query) use ($current_date_from, $current_date_to)
																			{
																				$query->select(\DB::raw('max(id)'))
																					  ->from('consignment_updates')
																					  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																					  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																					  ->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
																													{
																														$query->select(\DB::raw('distinct consignment_id'))
																															  ->from('consignment_updates')
																															  ->where('current_status', 'Out for Delivery')
																															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
																													})
																					  ->groupBy('consignment_id'); 																											
																			});	
				}
				
				
				$detailed_report = $detailed_report->orderBy('consignments.branch')->get();
					
				$arr =array();
				$i=0;
				//$detailed_report->chunk(1000, function($datas) use (&$arr) {
		     		  foreach($detailed_report as $data)
					  {
						 if($data->current_status == 'Undelivered' || $data->current_status == 'Process to be RTO' || $data->current_status == 'RTO Initiated' || $data->current_status == 'RTO - Pending To Transit'
						   || $data->current_status == 'RTO - Transit to HUB' || $data->current_status == 'RTO - Received By HUB' || $data->current_status == 'RTO OFD'
						   || $data->current_status == 'RTO Delivered' || $data->current_status == 'Scheduled-RTO')
						{
						   $data->current_status == 'Undelivered';
						}
						if(!empty($data->consignment))
						{
							//echo $data->consignment->id;
							//echo "<br>";
						}
						else
						{
							//echo "-----------------------------------------";
							//die;
						}
						$row =  array($data->AWB, $data->location, $data->last_updated_by, $data->delivery_boy, 
						              $data->del_mob, $data->customer_name, 
						              $data->collectable_value, $data->payment_mode, 
						              $data->item_description, $data->consignee,
						              $data->consignee_address, $data->mobile, $data->current_status, $data->remarks,
									  $data->drs_code, $data->created_at, $data->updated_by_platform);
						array_push($arr, $row);							
					  }					  
				//});
		
				
					
				  $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row

					$sheet->prependRow(1, array(
                    'AWB',
					'Branch',
					'Last Updated by',
					'Delivery Boy',
					'Mobile',
					'Customer Name',
					'Collectable Value',
					'Payment mode',
					'Item Description',
					'Consignee',
					'Consignee Address',
					'customer Mobile',
					'Current Status',
					'Remarks',
					'DRS Code',
					'Created  At',
					'Updated By Platform'
                ));
                

				$sheet->cells('A1:AH1', function($cells) {
				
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
	
}
