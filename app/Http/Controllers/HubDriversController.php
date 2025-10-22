<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Driver;
use App\User;
use App\Drs;
use Auth;

class HubDriversController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
		//die("here2");
        //echo date_default_timezone_get();die;
		//phpinfo();
        $drivers = Driver::where('branch', Auth::user()->branch)->where('status','like','1')->where('is_hub','1')->orderBy('updated_at', 'DESC')->paginate(100);
        return view('hub_drivers.index', compact('drivers'));  
		/*die("faraz");
		$drs = Drs::whereDate('created_at', '2018-06-18')->orderBy('updated_at', 'ASC')->where('created_by', 'noida')->get();
		echo "<pre>";print_r($drs->toArray());die;*/
	}

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
       	return view('hub_drivers.create'); 
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    { 	//die("here");
        $this->validate($request, [
            /*'driver_name' => 'required|regex:/^[a-zA-Z_ ]+$/u|max:255|unique:drivers,driver_name',
			'mobile' => 'required|numeric|digits:10|unique:drivers,mobile',
			'vehicle_number' => 'required'*/
			'driver_name' => 'required',
			'mobile' => 'required|numeric|digits:10|unique:drivers,mobile,is_hub',
			'vehicle_number' => 'required'
        ]);
		
		 $data = $request->all();
    	 //$data['driver_name'] = ucwords(strtolower(trim($data['driver_name'])));
         $data['driver_name'] = trim($data['driver_name']);
		 $data['mobile'] = trim($data['mobile']);
		 $data['vehicle_number'] = trim($data['vehicle_number']);
		 
		 $response = $this->sendSms($data['mobile']);
		 //echo "<pre>";print_r($response);die;
		 if($response['error'] == false)
		 { //echo "inside if";die;
			$request->session()->put('otp_code', $response['otp_code']);
			$request->session()->put('driver_name', $data['driver_name']);
			$request->session()->put('mobile', $data['mobile']);
			$request->session()->put('vehicle_number', $data['vehicle_number']);
			return view('hub_drivers.verifyOTP'); 
         }
		 else
		 {
		 	//echo "inside else";die;
			$otp_error_message = "OTP - ".$response['message']. " Add Driver again";
			return view('hub_drivers.create', compact('otp_error_message'));
		 }
        //Driver::create($data);
        //return redirect('drivers');        
    }
	
	
	public function verify_otp(Request $request)
	{
		$data = $request->all();
		$otp_code = trim($data['otp_code']);
		//print_r($request->session()->all());
		//die;
		if ($request->session()->has('otp_code') && $request->session()->has('driver_name') 
			&& $request->session()->has('mobile') && $request->session()->has('vehicle_number'))
		{
           $data['driver_name'] = \Session::get('driver_name');
		   $data['mobile'] = \Session::get('mobile');
		   $data['vehicle_number'] = \Session::get('vehicle_number');
		   $data['last_updated_by'] = Auth::user()->username;
		   $data['password'] = 'pass@123';
		   $data['branch'] = ucwords(strtolower(Auth::user()->username));
		   $data['status'] = 1;
           $data['is_hub'] = 1;
		   
		   if($otp_code == \Session::get('otp_code'))  
		   {
			   $value = $request->session()->pull('otp_code');
			   $value = $request->session()->pull('driver_name');
			   $value = $request->session()->pull('mobile');
			   $value = $request->session()->pull('vehicle_number');
			   
			   Driver::create($data);
               return redirect('hub_drivers'); 
		   }
		   else
		   {
			   $message = "Wrong OTP - Enter OTP Again";
			   return view('hub_drivers.verifyOTP', compact('message'));
		   }
        }
		else
		{
			$value = $request->session()->pull('otp_code');
			$value = $request->session()->pull('driver_name');
			$value = $request->session()->pull('mobile');
			$value = $request->session()->pull('vehicle_number');
			$otp_error_message = "Error occured  - Add Driver again";
			return view('hub_drivers.create', compact('otp_error_message'));
		}
	}
	
	
	
	
	
	
public function sendSms($mobile_number)
	{
		$response = array();
		//echo $mobile_number;die;
		// Account details
		//$key = urlencode('010eJeW10jca78jXTrjstGFcthafGY');
		$varUserName = "asnmcare";
		$varPWD = "206797";
		$varSenderID = "ASNMCR";
		$varPhNo = $mobile_number;
		$entityID = '1201159376060421149';
		$templateID = '1207161777485675797';
		$hashkey = '';
		$first = mt_rand(1000, 50000);
		$second = mt_rand(50001, 100000);
		$otp_code = mt_rand($first, $second);

		$message = 'ASNM Care OTP - ' . $otp_code . ' ' . $hashkey . ' ' . "\n\n" . 'Thanks! ';
		$message = urlencode($message);

		$url = "https://www.smsstriker.com/API/sms.php?";
		$data = "username=" . $varUserName . "&password=" . $varPWD . "&from=" . $varSenderID . "&to=" . $varPhNo . "&msg=" . $message . "&type=" . '1' . "&template_id=" . $templateID;
		//$data = "username=".$usr."&password=".$password."&sender=".$sndr."&sendto=".$numbers."&message=".$message;
		$response = $this->postdata($url, $data);

		// Process your response here
		// echo $response;    

		$response_message = array();
		$response_message['error'] = false;
		$response_message['otp_code'] = $otp_code;

		if (strpos($response, 'Job Id') !== false) {
			$response_message['message'] = 'OTP Sent';
			$response_message['error'] = false;
			$response_message['otp_code'] = $otp_code;
		} else {
			$response_message['message'] = 'Error';
			$response_message['error'] = true;
			$response_message['otp_code'] = null;
		}


		return $response_message;
	}

    public function postdata($url,$data)
		 {
		 //The function uses CURL for posting data to server
			$objURL = curl_init($url);
			curl_setopt($objURL, CURLOPT_RETURNTRANSFER, 1);
			curl_setopt($objURL,CURLOPT_POST,1);
			curl_setopt($objURL, CURLOPT_POSTFIELDS,$data);
			$retval = trim(curl_exec($objURL));
			curl_close($objURL);
			return $retval;
		}

	
	
	

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
    }
}
