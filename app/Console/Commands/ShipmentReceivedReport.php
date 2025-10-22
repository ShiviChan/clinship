<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;
use DB;

class ShipmentReceivedReport extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:sendReport';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will send report about shipment received by securaex.';

    /**
     * Create a new command instance.
     *
     * @return void
     */
    public function __construct()
    {
        parent::__construct();
    }

    /**
     * Execute the console command.
     *
     * @return mixed
     */
    public function handle()
    {
		$executionStartTime = microtime(true);
		
        date_default_timezone_set('Asia/Kolkata');
             $date = date('Y-m-d');
			 $yesterday_date = date('Y-m-d',strtotime("-1 days"));
			 $first_date = \Carbon\Carbon::today()->startOfMonth()->toDateString();
			 
			//DB::enableQueryLog();
												  
			$yesterday_scan_hub_results = \DB::table('consignment_updates')
												 ->join('consignments', 'consignment_updates.consignment_id', '=', 'consignments.id')
												 ->select('consignments.customer_name', \DB::raw('count(distinct consignments.id) as total'))
												 ->where('consignment_updates.current_status', \Config::get('constants.inScanhub'))
												 ->where(\DB::raw('date(consignment_updates.created_at)'), $yesterday_date)
												 ->groupBy('consignments.customer_name')
												 ->get();
			//dd(DB::getQueryLog());									 
												 
			$mtd_scan_hub_results = \DB::table('consignment_updates')
												 ->join('consignments', 'consignment_updates.consignment_id', '=', 'consignments.id')
												 ->select('consignments.customer_name', \DB::raw('count(distinct consignments.id) as total'))
												 ->where('consignment_updates.current_status', \Config::get('constants.inScanhub'))
												 ->whereDate(\DB::raw('date(consignment_updates.created_at)'), '<=', $date)
                                                 ->whereDate(\DB::raw('date(consignment_updates.created_at)'), '>=', $first_date)
												 ->groupBy('consignments.customer_name')
												 ->get();		

            $yesterday_data = array();
            $mtd_data = array();	

            if(!empty($yesterday_scan_hub_results) && count($yesterday_scan_hub_results) > 0)
			{
				foreach($yesterday_scan_hub_results as $row)
					$yesterday_data[$row->customer_name] = $row->total;
			}

            if(!empty($mtd_scan_hub_results) && count($mtd_scan_hub_results) > 0)
			{
				foreach($mtd_scan_hub_results as $row)
					$mtd_data[$row->customer_name] = $row->total;
			}	
			
			$results = array();
			foreach($yesterday_data as $key => $value)
				$results[$key]['yesterday'] = $value;
			
			foreach($mtd_data as $key => $value)
			{
				if(!empty($results[$key]))
				  $results[$key]['mtd'] = $value;
			    else
				{
				  $results[$key]['yesterday'] = 0;	
				  $results[$key]['mtd'] = $value;
				}
			}
			
			
			    $message = "<table cellpadding='5' cellspacing='1' border='1'>";
				$message .= "<tr>";
				$message .= "<th>";
				$message .= "Client Name";
				$message .= "</th>";
				$message .= "<th>";
				$message .= $yesterday_date;
				$message .= "</th>";
				$message .= "<th>";
				$message .= "MTD";
				$message .= "</th>";
				$message .= "</tr>";
				//print_r($results);
				$yesterdy_total = 0;
				$mtd_total = 0;
				foreach($results as $key1 => $value1)
				{
					$message .= "<tr>";
					$message .= "<td>";
					$message .= $key1;
					$message .= "</td>";
					$message .= "<td>";
					$message .= $value1['yesterday'];
					$yesterdy_total += $value1['yesterday'];
					$message .= "</td>";
					$message .= "<td>";
					$message .= $value1['mtd'];
					$mtd_total += $value1['mtd'];
					$message .= "</td>";
					$message .= "</tr>";
				}
				
				$message .= "<tr>";
				$message .= "<td>";
				$message .= "Total";
				$message .= "</td>";
				$message .= "<td>";
				$message .= "<strong>".$yesterdy_total."</strong>";
				$message .= "</td>";
				$message .= "<td>";
				$message .= "<strong>".$mtd_total."</strong>";
				$message .= "</td>";
				$message .= "</tr>";
				
				
				$message .= "</table>";
				
				

                $subject = "Today Pick Up Client Wise";

                 // $headers .= "Reply-To: The Sender <sender@domain.com>\r\n"; 
			    //  $headers .= "Return-Path: The Sender <sender@domain.com>\r\n"; 
				//$headers .= "From: The Sender <sender@domain.com>\r\n";  
				//$headers .= "Organization: Sender Organization\r\n";
				$headers = "MIME-Version: 1.0" . "\r\n";
				$headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
				$headers .= 'From: <info@securagoup.in>' . "\r\n";
                $headers .= "CC: faraz@wfmpl.com";				
				//$headers .= "X-Priority: 3\r\n";
				//$headers .= "X-Mailer: PHP". phpversion() ."\r\n" ;

				$file = $yesterday_date . '-report.html';
		        $destinationPath=storage_path()."/OutScannedReport/";
		        if (!is_dir($destinationPath)) 
		        {  
		            mkdir($destinationPath,0777,true);  
		        }
		            File::put($destinationPath.$file,$message);


		        $password = 123456;
				$usr = "t2faraz";
				
            // Message details
				$numbers = "9718253371,9953350512,9818354141,9718041589,9718284343";
				$sndr = urlencode('SECMOV');
				$message = 'In-Scan shipments report for date '.$yesterday_date.' has been generated. Click here- http://hub.securaex.com/storage/OutScannedReport/'.$file;
				$message = urlencode($message);

				$data = "username=".$usr."&password=".$password."&sender=".$sndr."&sendto=".$numbers."&message=".$message;
				
        	//echo "<pre>";print_r($data); die;
            // Send the POST request with cURL
				$ch = curl_init('http://bulksms.smartmediasolution.co.in/api/swsend.asp');
				curl_setopt($ch, CURLOPT_POST, true);
				curl_setopt($ch, CURLOPT_POSTFIELDS, $data);
				curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
				$response = curl_exec($ch);
				curl_close($ch);  

                if(!mail("i.farazkhan@gmail.com", $subject, $message, $headers))	
					echo "Mail not sent";
				//echo config('MAIL_HOST')."faraz";

				
				
				$executionEndTime = microtime(true);
                $seconds = $executionEndTime - $executionStartTime;
             
                echo "This script took $seconds seconds to execute. At - ".\Carbon\Carbon::now(). ".\r\n\r\n";
				
				//print_r(error_get_last());
    }
}
