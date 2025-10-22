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


class ShipmentsTATOverController extends Controller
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
        $branches = User::where('user_type', '4')->where('is_searchable','1')->orderBy('username', 'asc')->get();   
	    $branch = Input::get('branch');
		$shipment_status = Input::get('shipment_status');
		
		if(!empty($shipment_status))
		{
			$current_date_time = date('Y-m-d H:i:s');
		    $timestamp = strtotime($current_date_time);
		    
			if($shipment_status == 'In Transit' || $shipment_status == 'RTO - Transit to HUB')
			{
				 $current_date_time = date('Y-m-d H:i:s');
				 $timestamp = strtotime($current_date_time);
				 $minus_time = $timestamp - (24 * 60 * 60);
				 $minus_time = date("Y-m-d H:i:s", $minus_time);
				 
				 $delhincr_in_transit_tat_over = \DB::table('consignments')              // in transit tat over for delhi ncr branches                 
														 ->select('branch', 'created_at', 'customer_name', 'no_of_attempts', 'awb', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
														 ->where('current_status', $shipment_status)
														 ->where('updated_at', '<=', $minus_time)
														 ->whereIn('branch', ['B2B', 'bookmypacket', 'Dwarka', 'Faridabad', 'Ghaziabad', 'Ghazipur', 'Greater Noida', 'Gurgaon', 
																			  'janakpuri', 'Jasola', 'Kirti Nagar', 'Lado Sarai', 'Model Town', 'Noida', 'Old Delhi', 'Peeragarhi', 
																			  'Rangpuri']);
				if(!empty($branch))
				{
					$delhincr_in_transit_tat_over = $delhincr_in_transit_tat_over->where('branch', $branch)->get();
				}	
                else
				{
					$delhincr_in_transit_tat_over = $delhincr_in_transit_tat_over->orderBy('branch')->get();
				}					
														 
				$minus_time = $timestamp - (48 * 60 * 60);
				$minus_time = date("Y-m-d H:i:s", $minus_time);
				 
				$outside_delhincr_in_transit_tat_over = \DB::table('consignments')              // in transit tat over for delhi ncr branches                 
														 ->select('branch', 'created_at', 'customer_name', 'no_of_attempts', 'awb', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
														 ->where('current_status', $shipment_status)
														 ->where('updated_at', '<=', $minus_time)
														 ->whereNotIn('branch', ['B2B', 'bookmypacket', 'Dwarka', 'Faridabad', 'Ghaziabad', 'Ghazipur', 'Greater Noida', 
																				 'Gurgaon', 'janakpuri', 'Jasola', 'Kirti Nagar', 'Lado Sarai', 'Model Town', 'Noida',
																				 'Old Delhi', 'Peeragarhi', 'Rangpuri', 'pune-maharashtra', 'Bengaluru', 
																				 'Mumbai-Panvel', 'Mumbai', 'Mumbai-Bandra', 'Mumbai-Mira Road']);
														 
				if(!empty($branch))
				{
					$outside_delhincr_in_transit_tat_over = $outside_delhincr_in_transit_tat_over->where('branch', $branch)->get();
				}	
                else
				{
					$outside_delhincr_in_transit_tat_over = $outside_delhincr_in_transit_tat_over->orderBy('branch')->get();
				}											 
														 
				$minus_time = $timestamp - (72 * 60 * 60);
				$minus_time = date("Y-m-d H:i:s", $minus_time);
				 
				$third_in_transit_tat_over = \DB::table('consignments')              // intansit tat over for mumbai and pune                
														 ->select('branch', 'created_at', 'customer_name', 'awb', 'no_of_attempts', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
														 ->where('current_status', $shipment_status)
														 ->where('updated_at', '<=', $minus_time)
														 ->whereIn('branch', ['pune-maharashtra', 'Bengaluru', 
																				 'Mumbai-Panvel', 'Mumbai', 'Mumbai-Bandra', 'Mumbai-Mira Road']);
														 
				if(!empty($branch))
				{
					$third_in_transit_tat_over = $third_in_transit_tat_over->where('branch', $branch)->get();
				}	
                else
				{
					$third_in_transit_tat_over = $third_in_transit_tat_over->orderBy('branch')->get();
				}										 

				$all_data = array();
				
				if(!empty($delhincr_in_transit_tat_over))
			    {
					foreach($delhincr_in_transit_tat_over as $row)
					{
						$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
						$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
						$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
						$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
						$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
						
						
						$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
						$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
						$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
					}
			    }	

				if(!empty($delhincr_in_transit_tat_over))
				{
					foreach($delhincr_in_transit_tat_over as $row)
					{
						$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
						$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
						$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
						$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
						$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
						
						
						$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
						$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
						$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
					}
				} 	

				if(!empty($third_in_transit_tat_over))
				{
					foreach($third_in_transit_tat_over as $row)
					{
						$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
						$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
						$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
						$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
						$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
						
						
						$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
						$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
						$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
					}
				}
				$branchy = $branch;
				return view('shipments_tatover.index', compact('branches', 'all_data', 'branchy', 'shipment_status'));
			}
			else if($shipment_status == 'Shipment Received At BRANCH' || $shipment_status == 'Out for Delivery' || $shipment_status == 'Process to be RTO'
			         || $shipment_status == 'RTO Initiated' || $shipment_status == 'RTO - Pending To Transit' || $shipment_status == 'RTO - Received By HUB'
					 || $shipment_status == 'RTO OFD')
			{
				$minus_time = $timestamp - (24 * 60 * 60);
			    $minus_time = date("Y-m-d H:i:s", $minus_time);
			 
			    $shipment_received_tat_over = \DB::table('consignments')              // in transit tat over for delhi ncr branches                 
													 ->select('branch', 'awb', 'created_at', 'no_of_attempts', 'customer_name', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
													 ->where('current_status', $shipment_status)
													 ->where('updated_at', '<=', $minus_time);
                if(!empty($branch))
				{
					$shipment_received_tat_over = $shipment_received_tat_over->where('branch', $branch)->get();
				}					
				else
				{
				  	$shipment_received_tat_over = $shipment_received_tat_over->orderBy('branch')->get();
				}
				
				$all_data = array();
				if(!empty($shipment_received_tat_over))
				{
					foreach($shipment_received_tat_over as $row)
					{
						$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
						$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
						$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
						$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
						$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
						$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
						$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
						
						$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
					}
					$branchy = $branch;
					return view('shipments_tatover.index', compact('branches', 'all_data', 'branchy', 'shipment_status'));
				}
			}
			
		
		}
		else
		{
		   return view('shipments_tatover.index', compact('branches'));	
		}
		
	}
	
	
	public function export(Request $request)
	{
		ini_set('max_execution_time', 5000);
		ini_set('memory_limit', '3000M');
       
	    $branch = Input::get('branch');
		$shipment_status = Input::get('shipment_status');
		if(!empty($shipment_status))
		{
	        return Excel::create('shipments_tat_over_report', function($excel) use ($branch, $shipment_status) {
            																			
            $excel->sheet('datas', function($sheet) use ($branch, $shipment_status)
            {
				if(!empty($shipment_status))
				{
					$current_date_time = date('Y-m-d H:i:s');
					$timestamp = strtotime($current_date_time);
					
					if($shipment_status == 'In Transit' || $shipment_status == 'RTO - Transit to HUB')
					{
						 $current_date_time = date('Y-m-d H:i:s');
						 $timestamp = strtotime($current_date_time);
						 $minus_time = $timestamp - (24 * 60 * 60);
						 $minus_time = date("Y-m-d H:i:s", $minus_time);
						 
						 $delhincr_in_transit_tat_over = \DB::table('consignments')              // in transit tat over for delhi ncr branches                 
																 ->select('branch', 'created_at', 'customer_name', 'no_of_attempts', 'awb', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
																 ->where('current_status', $shipment_status)
																 ->where('updated_at', '<=', $minus_time)
																 ->whereIn('branch', ['B2B', 'bookmypacket', 'Dwarka', 'Faridabad', 'Ghaziabad', 'Ghazipur', 'Greater Noida', 'Gurgaon', 
																					  'janakpuri', 'Jasola', 'Kirti Nagar', 'Lado Sarai', 'Model Town', 'Noida', 'Old Delhi', 'Peeragarhi', 
																					  'Rangpuri']);
						if(!empty($branch))
						{
							$delhincr_in_transit_tat_over = $delhincr_in_transit_tat_over->where('branch', $branch)->get();
						}	
						else
						{
							$delhincr_in_transit_tat_over = $delhincr_in_transit_tat_over->orderBy('branch')->get();
						}					
																 
						$minus_time = $timestamp - (48 * 60 * 60);
						$minus_time = date("Y-m-d H:i:s", $minus_time);
						 
						$outside_delhincr_in_transit_tat_over = \DB::table('consignments')              // in transit tat over for delhi ncr branches                 
																 ->select('branch', 'created_at', 'customer_name', 'no_of_attempts', 'awb', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
																 ->where('current_status', $shipment_status)
																 ->where('updated_at', '<=', $minus_time)
																 ->whereNotIn('branch', ['B2B', 'bookmypacket', 'Dwarka', 'Faridabad', 'Ghaziabad', 'Ghazipur', 'Greater Noida', 
																						 'Gurgaon', 'janakpuri', 'Jasola', 'Kirti Nagar', 'Lado Sarai', 'Model Town', 'Noida',
																						 'Old Delhi', 'Peeragarhi', 'Rangpuri', 'pune-maharashtra', 'Bengaluru', 
																						 'Mumbai-Panvel', 'Mumbai', 'Mumbai-Bandra', 'Mumbai-Mira Road']);
																 
						if(!empty($branch))
						{
							$outside_delhincr_in_transit_tat_over = $outside_delhincr_in_transit_tat_over->where('branch', $branch)->get();
						}	
						else
						{
							$outside_delhincr_in_transit_tat_over = $outside_delhincr_in_transit_tat_over->orderBy('branch')->get();
						}											 
																 
						$minus_time = $timestamp - (72 * 60 * 60);
						$minus_time = date("Y-m-d H:i:s", $minus_time);
						 
						$third_in_transit_tat_over = \DB::table('consignments')              // intansit tat over for mumbai and pune                
																 ->select('branch', 'created_at', 'customer_name', 'awb', 'no_of_attempts', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
																 ->where('current_status', $shipment_status)
																 ->where('updated_at', '<=', $minus_time)
																 ->whereIn('branch', ['pune-maharashtra', 'Bengaluru', 
																						 'Mumbai-Panvel', 'Mumbai', 'Mumbai-Bandra', 'Mumbai-Mira Road']);
																 
						if(!empty($branch))
						{
							$third_in_transit_tat_over = $third_in_transit_tat_over->where('branch', $branch)->get();
						}	
						else
						{
							$third_in_transit_tat_over = $third_in_transit_tat_over->orderBy('branch')->get();
						}										 

						$all_data = array();
						
						if(!empty($delhincr_in_transit_tat_over))
						{
							foreach($delhincr_in_transit_tat_over as $row)
							{
								$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
								$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
								$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
								$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
								$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
								
								
								$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
								$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
								$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
							}
						}	

						if(!empty($delhincr_in_transit_tat_over))
						{
							foreach($delhincr_in_transit_tat_over as $row)
							{
								$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
								$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
								$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
								$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
								$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
								
								
								$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
								$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
								$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
							}
						} 	

						if(!empty($third_in_transit_tat_over))
						{
							foreach($third_in_transit_tat_over as $row)
							{
								$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
								$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
								$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
								$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
								$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
								
								
								$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
								$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
								$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
							}
						}
					}
					else if($shipment_status == 'Shipment Received At BRANCH' || $shipment_status == 'Out for Delivery' || $shipment_status == 'Process to be RTO'
							 || $shipment_status == 'RTO Initiated' || $shipment_status == 'RTO - Pending To Transit' || $shipment_status == 'RTO - Received By HUB'
							 || $shipment_status == 'RTO OFD')
					{
						$minus_time = $timestamp - (24 * 60 * 60);
						$minus_time = date("Y-m-d H:i:s", $minus_time);
					 
						$shipment_received_tat_over = \DB::table('consignments')              // in transit tat over for delhi ncr branches                 
															 ->select('branch', 'awb', 'created_at', 'no_of_attempts', 'customer_name', 'updated_at', 'current_status', 'payment_mode', 'collectable_value')
															 ->where('current_status', $shipment_status)
															 ->where('updated_at', '<=', $minus_time);
						if(!empty($branch))
						{
							$shipment_received_tat_over = $shipment_received_tat_over->where('branch', $branch)->get();
						}					
						else
						{
							$shipment_received_tat_over = $shipment_received_tat_over->orderBy('branch')->get();
						}
						
						$all_data = array();
						if(!empty($shipment_received_tat_over))
						{
							foreach($shipment_received_tat_over as $row)
							{
								$all_data[strtolower($row->branch)][$row->awb]['awb'] = $row->awb;
								$all_data[strtolower($row->branch)][$row->awb]['customer_name'] = $row->customer_name;
								$all_data[strtolower($row->branch)][$row->awb]['current_status'] = $row->current_status;
								$all_data[strtolower($row->branch)][$row->awb]['updated_at'] = $row->updated_at;
								$all_data[strtolower($row->branch)][$row->awb]['payment_mode'] = $row->payment_mode;
								$all_data[strtolower($row->branch)][$row->awb]['created_at'] = $row->created_at;
								$all_data[strtolower($row->branch)][$row->awb]['no_of_attempts'] = $row->no_of_attempts;
								
								$all_data[strtolower($row->branch)][$row->awb]['collectable_value'] = $row->collectable_value;
							}
						}
					}
					
				
				}
				$arr =array();
				
                foreach ($all_data as $key => $value) 
				{
						foreach($value as $key1 => $value1)
						{
						   $row =  array($value1['awb'], $key, $value1['customer_name'], $value1['collectable_value'], $value1['payment_mode'], $value1['current_status'], 
						                 $value1['no_of_attempts'], $value1['created_at'], $value1['updated_at']);
						   array_push($arr, $row);
						}
			  	}
					
				  $sheet->fromArray($arr, null, 'A1', false, false);
                // Add before first row

					$sheet->prependRow(1, array(
                    'AWB',
					'Branch',
					'Client Name',
					'Collectable Value',
					'Payment Mode',
					'Current_status',
					'No Of Attempts',
					'Created At',
					'Updated At'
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
	
	

}
