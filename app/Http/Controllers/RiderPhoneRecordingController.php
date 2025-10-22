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


class RiderPhoneRecordingController extends Controller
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
        //$customers = User::where('user_type', '5')->get();
        $branches = User::where('user_type', '4')->where('is_searchable','1')->orderBy('username', 'asc')->get();   
        //$customers = \DB::table('consignments')->select(\DB::raw('distinct customer_name as customer_name'))->get();		
        
		$all_data = array();
	
	    $current_date = \Carbon\Carbon::today()->toDateString();
		
		$date_from = Input::get('date_from');
		$date_to = Input::get('date_to');
		$branch = Input::get('branch');
		$rider_name = Input::get('rider_name');
		$rider_mobile = Input::get('rider_mobile');
		$awb = Input::get('awb');
		
        if(!empty($date_from) && !empty($date_to))
		{
			if(!empty($branch))
			{
			    $recordings = \DB::table('audio_recording')
		                      ->where(\DB::raw('date(created_at)'), '>=', $date_from)
							  ->where(\DB::raw('date(created_at)'), '<=', $date_to)
							  ->where('branch', $branch);
							  
			}
			else
			{
				$recordings = \DB::table('audio_recording')
		                      ->where(\DB::raw('date(created_at)'), '>=', $date_from)
							  ->where(\DB::raw('date(created_at)'), '<=', $date_to);
							  
			}
		}
        else			
		{
	         if(!empty($branch))
			 {
			   $recordings = \DB::table('audio_recording')
		                      ->where(\DB::raw('date(created_at)'), $current_date)
							  ->where('branch', $branch);
			                  
			 }
			 else
			 {
				 $recordings = \DB::table('audio_recording')
		                      ->where(\DB::raw('date(created_at)'), $current_date);
			                  
			 }
		}
		
		if(!empty($rider_name))
		{
			$recordings = $recordings->where('delivery_boy_name', trim($rider_name));
		}
		if(!empty($rider_mobile))
		{
			$recordings = $recordings->where('mobile', trim($rider_mobile));
		}
		if(!empty($awb))
		{
			$recordings = $recordings->where('awb', trim($awb));
		}
		$recordings = $recordings->get();
		
		
	    return view('rider_phone_recording.index', compact('recordings', 'branches', 'rider_name', 'rider_mobile', 'awb'));
	}
	
	

}
