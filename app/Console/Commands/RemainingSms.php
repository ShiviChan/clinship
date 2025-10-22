<?php

namespace App\Console\Commands;

use App\Consignment;
use App\ConsignmentUpdate;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Mail;

class RemainingSms extends Command
{

    protected $signature = 'command:restSMS';

    protected $description = 'Command description';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {

        $url = 'https://www.smsstriker.com/API/get_balance.php?username=asnmcare&password=206797';
        $curl = curl_init();

        curl_setopt($curl, CURLOPT_URL, $url);
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($curl, CURLOPT_HEADER, false);

        $response = curl_exec($curl);

        curl_close($curl);

        $data["email"] = "ujwall@asnmcare.com";
        $data["title"] = "SMS alert";
        $data["body"] = "Remaining Sms";
        $data["remaining_sms"] = $response;

        Mail::send('rest_sms_temp', $data, function ($message) use ($data) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'pritam.das@asnmcare.com', 'avnish@asnmcare.com','dhirendra@asnmcare.com'])
                ->subject("SMS Alert");
        });

        die('Mail sent successfully');
    }
}
