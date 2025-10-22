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


class BranchWiseDataController extends Controller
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
        $branches = User::select('username', 'branch')->where('user_type', '4')->where('is_searchable','1')->orderBy('username', 'asc')->get();    
        $date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$branch = Input::get('branch');
		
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
		
				$delivered = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) delivered'), 'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->where(\DB::raw('current_status'), 'Delivered')
									->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
									{
							            $query->select(\DB::raw('distinct consignment_id'))
										      ->from('consignment_updates')
                                              ->where('current_status', 'Out for Delivery')
                                              ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
											  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
									});
																	
				
				$ofd_not_closed = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) ofd_not_closed'),  'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->where('current_status', 'Out for Delivery')
									->whereNotIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
									{
							            $query->select(\DB::raw('distinct consignment_id'))
										      ->from('consignment_updates')
                                              ->whereIn('current_status', ['Delivered', 'Undelivered'])
                                              ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
											  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
									});
																
				$undelivered = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) undelivered'), 'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->where(\DB::raw('current_status'), 'Undelivered')
									->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
									{
							            $query->select(\DB::raw('distinct consignment_id'))
										      ->from('consignment_updates')
                                              ->where('current_status', 'Out for Delivery')
                                              ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
											  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
											  ->whereNotIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
											{
												$query->select(\DB::raw('distinct consignment_id'))
															  ->from('consignment_updates')
															  ->whereIn('current_status', ['Delivered'])
															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
											});
									});													
									
        
        if(!empty($branch)) 
		{
			$delivered = $delivered->where('location', $branch);
			$total_ofd = $total_ofd->where('location', $branch);
			$total_shipments_recieved = $total_shipments_recieved->where('location', $branch);
			$ofd_not_closed = $ofd_not_closed->where('location', $branch);
			$undelivered = $undelivered->where('location', $branch);
			//$shipments_recieved_not_closed = $shipments_recieved_not_closed->where('branch', $branch);
		}			
		
		$branchy = $branch;
		
	    $total_ofd = $total_ofd->groupBy('location')->get();
		
		$total_shipments_recieved = $total_shipments_recieved->groupBy('location')->get();
		
		$ofd_not_closed = $ofd_not_closed->groupBy('location')->get();
		
		$delivered = $delivered->groupBy('location')->get();
		
		$undelivered = $undelivered->groupBy('location')->get();
		
		$total_ofd_array = array();
		$total_shipments_recieved_array = array();
		$ofd_not_closed_array = array();
		$delivered_array = array();
		$undelivered_array = array();
		
		$total_ofd_count = 0;
		$total_shipment_receieved_count = 0;
		$total_ofd_not_closed_count= 0;
		$total_delivered_count= 0;
		$total_undelivered_count = 0;
		
		foreach($total_ofd as $row)
		{
			$total_ofd_array[strtolower($row->location)] = $row->total_ofd;
			$total_ofd_count = $total_ofd_count + $row->total_ofd;
		}
		foreach($total_shipments_recieved as $row)
		{
			$total_shipments_recieved_array[strtolower($row->location)] = $row->total_shipments_recieved;
			$total_shipment_receieved_count = $total_shipment_receieved_count + $row->total_shipments_recieved;
		}
		foreach($ofd_not_closed as $row)
		{
			$ofd_not_closed_array[strtolower($row->location)] = $row->ofd_not_closed;
			$total_ofd_not_closed_count = $total_ofd_not_closed_count + $row->ofd_not_closed;
		}
		foreach($delivered as $row)
		{
			$delivered_array[strtolower($row->location)] = $row->delivered;
			$total_delivered_count = $total_delivered_count + $row->delivered;
		}
		foreach($undelivered as $row)
		{
			$undelivered_array[strtolower($row->location)] = $row->undelivered;
			$total_undelivered_count = $total_undelivered_count + $row->undelivered;
		}
		
		$all_data = array();
		foreach($branches as $row)
		{
		   if(!empty($total_ofd_array[strtolower($row->branch)]))
		     $all_data[strtolower($row->branch)]['total_ofd'] = $total_ofd_array[strtolower($row->branch)];
		   else
		     $all_data[strtolower($row->branch)]['total_ofd'] = 0;
		 
		   
		   if(!empty($total_shipments_recieved_array[strtolower($row->branch)]))
		     $all_data[strtolower($row->branch)]['total_shipments_recieved'] = $total_shipments_recieved_array[strtolower($row->branch)];
		   else
		      $all_data[strtolower($row->branch)]['total_shipments_recieved'] = 0;
		  
		   
		   if(!empty($ofd_not_closed_array[strtolower($row->branch)]))
		     $all_data[strtolower($row->branch)]['ofd_not_closed'] = $ofd_not_closed_array[strtolower($row->branch)];
		   else
		      $all_data[strtolower($row->branch)]['ofd_not_closed'] = 0;
		   
		   
		    if(!empty($delivered_array[strtolower($row->username)]))
		     $all_data[strtolower($row->branch)]['delivered'] = $delivered_array[strtolower($row->branch)];
		    else
			   $all_data[strtolower($row->branch)]['delivered'] = 0;
		   
		   if(!empty($undelivered_array[strtolower($row->username)]))
		     $all_data[strtolower($row->branch)]['undelivered'] = $undelivered_array[strtolower($row->branch)];
		    else
			   $all_data[strtolower($row->branch)]['undelivered'] = 0;
		
		}
		
		return view('branch_wise_data.index', compact('results', 'branches', 'order_by', 'date_from', 'date_to', 'current_date', 'branchy', 'all_data',
		                                              'total_shipment_receieved_count', 'total_ofd_count', 'total_delivered_count', 'total_undelivered_count',
													  'total_ofd_not_closed_count'));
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
		$branches = User::select('username', 'branch')->where('user_type', '4')->where('is_searchable','1')->orderBy('username', 'asc')->get();    
        
		$current_date = \Carbon\Carbon::today()->toDateString();
		
		
	        return Excel::create('branch_data', function($excel) use ($date_from, $date_to, $branch, $order_by, $detailed_report, $current_date, $branches) {
            																			
            $excel->sheet('datas', function($sheet) use ($date_from,$date_to, $branch, $order_by, $detailed_report, $current_date, $branches)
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
		
				$delivered = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) delivered'), 'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->where(\DB::raw('current_status'), 'Delivered')
									->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
																	{
															            $query->select(\DB::raw('distinct consignment_id'))
																		      ->from('consignment_updates')
                                                                              ->where('current_status', 'Out for Delivery')
                                                                              ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																			  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
																	});
																	
				
				$ofd_not_closed = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) ofd_not_closed'),  'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->where('current_status', 'Out for Delivery')
									->whereNotIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
																	{
															            $query->select(\DB::raw('distinct consignment_id'))
																		      ->from('consignment_updates')
                                                                              ->whereIn('current_status', ['Delivered', 'Undelivered'])
                                                                              ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																			  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
																	});
																
				$undelivered = DB::table('consignment_updates') 
									->select(\DB::raw('count(distinct consignment_id) undelivered'), 'location')
									->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
									->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
									->where(\DB::raw('current_status'), 'Undelivered')
									->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
																	{
															            $query->select(\DB::raw('distinct consignment_id'))
																		      ->from('consignment_updates')
                                                                              ->where('current_status', 'Out for Delivery')
                                                                              ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																			  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																			  ->whereNotIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
																												{
																													$query->select(\DB::raw('distinct consignment_id'))
																																  ->from('consignment_updates')
																																  ->whereIn('current_status', ['Delivered'])
																																  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																																  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
																												});
																	});	
				
				 if(!empty($branch)) 
				 {
					$delivered = $delivered->where('location', $branch);
					$total_ofd = $total_ofd->where('location', $branch);
					$total_shipments_recieved = $total_shipments_recieved->where('location', $branch);
					$ofd_not_closed = $ofd_not_closed->where('location', $branch);
					$undelivered = $undelivered->where('location', $branch);
					//$shipments_recieved_not_closed = $shipments_recieved_not_closed->where('branch', $branch);
				 }				
				
				$branchy = $branch;
		
				$total_ofd = $total_ofd->groupBy('location')->get();
				
				$total_shipments_recieved = $total_shipments_recieved->groupBy('location')->get();
				
				$ofd_not_closed = $ofd_not_closed->groupBy('location')->get();
				
				$delivered = $delivered->groupBy('location')->get();
				
				$undelivered = $undelivered->groupBy('location')->get();
				
				$total_ofd_array = array();
				$total_shipments_recieved_array = array();
				$ofd_not_closed_array = array();
				$delivered_array = array();
				$undelivered_array = array();
				
				$total_ofd_count = 0;
				$total_shipment_receieved_count = 0;
				$total_ofd_not_closed_count= 0;
				$total_delivered_count= 0;
				$total_undelivered_count = 0;
				
				foreach($total_ofd as $row)
				{
					$total_ofd_array[strtolower($row->location)] = $row->total_ofd;
					$total_ofd_count = $total_ofd_count + $row->total_ofd;
				}
				foreach($total_shipments_recieved as $row)
				{
					$total_shipments_recieved_array[strtolower($row->location)] = $row->total_shipments_recieved;
					$total_shipment_receieved_count = $total_shipment_receieved_count + $row->total_shipments_recieved;
				}
				foreach($ofd_not_closed as $row)
				{
					$ofd_not_closed_array[strtolower($row->location)] = $row->ofd_not_closed;
					$total_ofd_not_closed_count = $total_ofd_not_closed_count + $row->ofd_not_closed;
				}
				foreach($delivered as $row)
				{
					$delivered_array[strtolower($row->location)] = $row->delivered;
					$total_delivered_count = $total_delivered_count + $row->delivered;
				}
				foreach($undelivered as $row)
				{
					$undelivered_array[strtolower($row->location)] = $row->undelivered;
					$total_undelivered_count = $total_undelivered_count + $row->undelivered;
				}
				
				$all_data = array();
				foreach($branches as $row)
				{
				   if(!empty($total_ofd_array[strtolower($row->branch)]))
					 $all_data[strtolower($row->branch)]['total_ofd'] = $total_ofd_array[strtolower($row->branch)];
				   else
					 $all_data[strtolower($row->branch)]['total_ofd'] = 0;
				 
				   
				   if(!empty($total_shipments_recieved_array[strtolower($row->branch)]))
					 $all_data[strtolower($row->branch)]['total_shipments_recieved'] = $total_shipments_recieved_array[strtolower($row->branch)];
				   else
					  $all_data[strtolower($row->branch)]['total_shipments_recieved'] = 0;
				  
				   
				   if(!empty($ofd_not_closed_array[strtolower($row->branch)]))
					 $all_data[strtolower($row->branch)]['ofd_not_closed'] = $ofd_not_closed_array[strtolower($row->branch)];
				   else
					  $all_data[strtolower($row->branch)]['ofd_not_closed'] = 0;
				   
				   
					if(!empty($delivered_array[strtolower($row->username)]))
					 $all_data[strtolower($row->branch)]['delivered'] = $delivered_array[strtolower($row->branch)];
					else
					   $all_data[strtolower($row->branch)]['delivered'] = 0;
				   
				   if(!empty($undelivered_array[strtolower($row->username)]))
					 $all_data[strtolower($row->branch)]['undelivered'] = $undelivered_array[strtolower($row->branch)];
					else
					   $all_data[strtolower($row->branch)]['undelivered'] = 0;
				
				}
				$arr = array();
					foreach ($all_data as $key => $value) 
					{
							
							$row =  array(ucfirst($key), $value['total_shipments_recieved'], $value['total_ofd'], $value['delivered'], 
							              $value['undelivered'] , $value['ofd_not_closed']);
							array_push($arr, $row);
					}
					
				  $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row

					$sheet->prependRow(1, array(
                    'Branch',
					'Shipments Recieved',
					'OFD',
					'Delivered',
					'Undelivered',
					'OFD Not Closed'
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
	
	public function detailed_export()
	{
		ini_set('max_execution_time', 5000);
		ini_set('memory_limit', '3000M');
		
		$date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$branch = Input::get('branch');
		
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
		
		
	        return Excel::create('branch_data', function($excel) use ($current_date_from, $current_date_to, $branch) {
            																			
            $excel->sheet('datas', function($sheet) use ($current_date_from, $current_date_to, $branch)
            {
				
				if(!empty($branch))
				{
					 $detailed_report = DB::table('consignment_updates')
					                        ->join('consignments', 'consignments.id', '=', 'consignment_updates.consignment_id')
											->join('drs', 'drs.id', '=', 'consignments.drs_id')
											->select('consignment_updates.consignment_id', 'consignment_updates.current_status', 'consignment_updates.created_at',
 											         'consignment_updates.drs_code', 'consignment_updates.remarks', 'consignment_updates.location', 
													 'consignment_updates.last_updated_by', 'consignments.awb', 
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
																															  ->where('current_status', 'Shipment Received At BRANCH')
																															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																															  ->where('location', $branch);
																													})
																					  ->groupBy('consignment_id'); 																											
																			});	
				}
				else
				{
					/*$detailed_report = ConsignmentUpdate::select('consignment_id', 'current_status', 'created_at', 'drs_code', 'remarks', 'location', 'last_updated_by')
											->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
											->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
											->whereIn('id', function($query) use ($current_date_from, $current_date_to)
																			{
																				$query->select(\DB::raw('max(id)'))
																					  ->from('consignment_updates')
																					  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																					  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to)
																					  ->whereIn('consignment_id', function($query) use ($current_date_from, $current_date_to)
																													{
																														$query->select(\DB::raw('distinct consignment_id'))
																															  ->from('consignment_updates')
																															  ->where('current_status', 'Shipment Received At BRANCH')
																															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
																													})
																					  ->groupBy('consignment_id'); 																											
																			})
											->with(array('consignment'=>function($query)
																		   {
																				$query->select('id','AWB', 'customer_name', 'collectable_value', 'payment_mode', 'item_description', 'consignee', 
																								'consignee_address', 'mobile', 'branch', 'updated_by_platform');
																		   }
																		));*/
					$detailed_report = DB::table('consignment_updates')
					                        ->join('consignments', 'consignments.id', '=', 'consignment_updates.consignment_id')
											->join('drs', 'drs.id', '=', 'consignments.drs_id')
											->select('consignment_updates.consignment_id', 'consignment_updates.current_status', 'consignment_updates.created_at',
 											         'consignment_updates.drs_code', 'consignment_updates.remarks', 'consignment_updates.location', 
													 'consignment_updates.last_updated_by', 'consignments.awb', 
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
																															  ->where('current_status', 'Shipment Received At BRANCH')
																															  ->where(\DB::raw('date(created_at)'), '>=', $current_date_from)
																															  ->where(\DB::raw('date(created_at)'), '<=', $current_date_to);																		  
																													})
																					  ->groupBy('consignment_id'); 																											
																			});														
				}
				$detailed_report = $detailed_report->orderBy('location')->get();
				
				$arr = array();
				$i=0;
				//$detailed_report->chunk(1000, function($datas) use (&$arr) {
		     		  foreach($detailed_report as $data)
					  {
						 
						$row =  array($data->awb, $data->location, $data->last_updated_by, $data->delivery_boy, $data->del_mob,
						              $data->customer_name, $data->collectable_value, $data->payment_mode, 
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
					'Delivery Boy Mobile',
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
