<?php

use Illuminate\Support\Facades\Storage;

function pushToClient($data)
{
	if (strtolower(trim($data['customer_name'])) == '1mghs' || strtolower(trim($data['customer_name'])) == 'prpl') {
		$logStoragePath = Storage::disk('local')->path('logs');
		$logfile = $logStoragePath . '/webhooklog.txt';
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
		$log = "\n" . 'Date & Time - ' . date('YmdHis') . "========" . $data['customer_name'] . "\n";
		$log .= 'Response - AWB - ' . $data['awb'] . ' | Current Status - ' . $data['current_status'] . " | Updated By - " . $data['updatedBy'] . " | " . $response . "\n";
		file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
	} elseif (strtolower(trim($data['customer_name'])) == 'shcs') {
		//die('here');
		$accessToken = DB::table('client_login_token')->where('client_name', $data['customer_name'])->first();

		$accessToken = $accessToken->login_token;

		$logStoragePath = Storage::disk('local')->path('logs');
		$logfile = $logStoragePath . '/webhooklog.txt';
		$Nbody = json_encode($data);
		//echo "<pre>"; print_r($data);die;
		$curl = curl_init();
		//curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
		//var_dump($curl); die("here1");

		curl_setopt_array($curl, array(
			CURLOPT_URL => 'https://developer.shopclues.com/api/v2/app/Pushordertrack/pushScan',
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_ENCODING => '',
			CURLOPT_MAXREDIRS => 10,
			CURLOPT_TIMEOUT => 0,
			CURLOPT_FOLLOWLOCATION => true,
			CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
			CURLOPT_CUSTOMREQUEST => 'POST',
			CURLOPT_POSTFIELDS => $Nbody,
			CURLOPT_HTTPHEADER => array(
				'Authorization: Bearer ' . $accessToken,
				'Content-Type: text/plain'
			),
		));

		$response = curl_exec($curl);
		//echo curl_error($curl); echo $response;die;
		//echo curl_error($curl);die;
		curl_close($curl);

		//echo $response;die('done');
		$log = "\n" . 'Date & Time - ' . date('YmdHis') . "========" . $data['customer_name'] . "\n";
		$log .= 'Response - AWB - ' . $data['awbno'] . ' | Current Status - ' . $data['status'] . " | Updated By - " . $data['current_location'] . " | " . $response . "\n";
		file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
	} elseif (strtolower(trim($data['customer_name'])) == 'pckr') {
		$logStoragePath = Storage::disk('local')->path('logs');
		$logfile = $logStoragePath . '/webhooklog.txt';
		$Nbody = json_encode($data);
		//echo $Nbody;die;
		$curl = curl_init();
		curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, false);
		//var_dump($curl); die("here1");

		curl_setopt_array($curl, array(
			CURLOPT_URL => 'https://async.pickrr.com/track/external/push/amaze/',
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
		///echo curl_error($curl); echo $response;die;
		curl_close($curl);
		$log = "\n" . 'Date & Time - ' . date('YmdHis') . "========" . $data['customer_name'] . "\n";
		$log .= 'Response - AWB - ' . $data['awb'] . ' | Current Status - ' . $data['current_status'] . " | Updated By - " . $data['updatedBy'] . " | " . $response . "\n";
		file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
	} elseif (strtolower(trim($data['customer_name'])) == 'nyka') {
		$logStoragePath = Storage::disk('local')->path('logs');
		$logfile = $logStoragePath . '/webhooklog.txt';
		$Nbody = json_encode($data);
		//\Log::info($Nbody);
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
		///echo curl_error($curl); echo $response;die;
		curl_close($curl);
		$log = "\n" . 'Date & Time - ' . date('YmdHis') . "========" . $data['customer_name'] . "\n";
		$log .= 'Response - AWB - ' . $data['awb'] . ' | Current Status - ' . $data['current_status'] . " | Updated By - " . $data['updatedBy'] . " | " . $response . "\n";
		file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
	}
}

function clean($string) {
   //$string = str_replace(' ', '-', $string); // Replaces all spaces with hyphens.

	return str_replace(array( '\'', '&', '%', '#', ';'), ' ', $string);

   	//return preg_replace('/[^A-Za-z0-9\-]/', '', $string); // Removes special chars.
}
