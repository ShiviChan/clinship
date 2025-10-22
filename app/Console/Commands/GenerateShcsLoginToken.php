<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use Carbon\Carbon;

class GenerateShcsLoginToken extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:generateshcslogintoken';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will hit login token api of client shopclues and store the access token in config file.';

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
        $curl = curl_init();

        curl_setopt_array($curl, array(
        CURLOPT_URL => 'https://auth.shopclues.com/loginToken.php',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_ENCODING => '',
        CURLOPT_MAXREDIRS => 10,
        CURLOPT_TIMEOUT => 0,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_HTTP_VERSION => CURL_HTTP_VERSION_1_1,
        CURLOPT_CUSTOMREQUEST => 'POST',
        CURLOPT_POSTFIELDS =>'{
                            "username":"asnm@shopclues.com",
                            "password":"6224811d23ce8fbb09d00b7375bf7705",
                            "client_id":"RXE0IVG08W8QLC5DQCXASJKQMBMEMTW",
                            "client_secret":"H@0TR9FPRD!7G4#18U2K7*6B)BHO1@E905F&SKJ9P_VV3",
                            "grant_type":"password"
                            }',
        CURLOPT_HTTPHEADER => array(
            'Content-Type: application/json'
          ),
        ));

        $response = curl_exec($curl);
        curl_close($curl);

        $data = json_decode($response, true);

        DB::table('client_login_token')->where('client_name','shcs')->update([
            'login_token' => trim($data["access_token"]),
            'updated_at' => \Carbon\Carbon::now()
        ]);
        echo "Token generated is ".trim($data["access_token"]).". This script executed at - ".\Carbon\Carbon::now()."\r\n\r\n";
        
    }
}
