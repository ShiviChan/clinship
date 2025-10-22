<?php

namespace App\Http\Controllers;

use DB;
use Auth;
use Mail;
use App\Drs;
use App\User;
use Carbon\Carbon;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Storage;



class UjController extends Controller
{
	public function helloUjwall(Request $request)
	{

		// $arr = array('NYKAP132204');

		// foreach ($arr as $item) {
		//     $consignment = Consignment::where('awb', $item)->get();

		//     $pushToClientData = [
		//         'awb' => $consignment[0]->awb,
		//         'current_status' => $consignment[0]->current_status,
		//         'updatedBy' => $consignment[0]->last_updated_by,
		//         'updatedAt' => $consignment[0]->updated_at,
		//         'location'  =>  $consignment[0]->branch,
		//         'remark'  =>  $consignment[0]->remarks,
		//     ];

		//     $this->push($pushToClientData);
		// }

	}

	public function push($data)
	{
		// echo "<pre>"; print_r($data);
		$logStoragePath = Storage::disk('local')->path('logs');
		$logfile = $logStoragePath . '/webhooklog_1.txt';
		$Nbody = json_encode($data);

		//echo $Nbody;die;
		$curl = curl_init();
		curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
		//var_dump($curl); die("here1");

		curl_setopt_array($curl, array(
			CURLOPT_URL => 'https://webhook.clickpost.in/api/v1/tracking_webhook/amaze',
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 0,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_POSTFIELDS => '{
		    "header": {
		        "Content-Type": "application/json"
		    },
		    "data": ' . $Nbody . '
		}',
			CURLOPT_HTTPHEADER => array(
				'Content-Type: application/json'
			),
		));

		$response = curl_exec($curl);
		//echo curl_error($curl);die;
		curl_close($curl);
		$log = "\n" . 'Date & Time NYKA - ' . date('YmdHis') . "========";
		$log .= 'Response - AWB - ' . $data['awb'] . ' | Current Status - ' . $data['current_status'] . " | Updated By - " . $data['updatedBy'] . " | " . $response . "\n";

		file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
	}
}
