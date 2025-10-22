<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use DB;
use App\Consignment;
use App\ConsignmentUpdate;
use App\BranchPincode;
use App\DpPincode;
use Carbon\Carbon;
use GuzzleHttp\Client;
use Auth;
use Excel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\File;

class ClientApiScheduler extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:clientapischeduler';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will take data from json file stored in sdatabase and push them to clients database.';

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
        ini_set('max_execution_time', '720');
        ini_set('memory_limit', '-1');
        $pushToClient = DB::table('client_api_scheduler')->select('id', 'raw_data', 'updated_by', 'is_pushed', 'is_running')->where('is_pushed', 0)->where('is_running', '0')->where('updated_at', '>', '2022-03-22 13:52:00')->orderBy('updated_at')->take(170)->get();

        foreach ($pushToClient as $temp) {
            DB::table('client_api_scheduler')->where('id', $temp->id)->update([
                'is_running' => 1
            ]);
        }
        // print_r($pushToClient);
        // die;

        if ($pushToClient->count()) {

            $i = 0;
            foreach ($pushToClient as $value) {
                $json_data = json_decode($value->raw_data, TRUE);
                foreach ($json_data as $datajson) {
                    if (strtolower($datajson['customer_name']) == 'prpl' || strtolower($datajson['customer_name']) == '1mghs') {
                        $data = array('awb' => $datajson['awb'], 'current_status' => $datajson['current_status'], 'updatedBy' => $datajson['updatedBy'], 'location' => $datajson['location'], 'updatedAt' => $datajson['updatedAt'], 'customer_name' => $datajson['customer_name']);
                        pushToClient($data);
                        // echo "prpldone";
                    } elseif (strtolower($datajson['customer_name']) == 'shcs') {
                        $statusdatetime = Carbon::parse($datajson['updatedAt']);
                        $statusupdatedate = $statusdatetime->toDateString();
                        $statusupdatetime = $statusdatetime->toTimeString();
                        if ($datajson['current_status'] == 'Undelivered') {
                            $data = array('awbno' => $datajson['awb'], 'status' => $datajson['current_status'], 'status_code' => $datajson['status_code'], 'status_description' => $datajson['status_description'], 'statusUpdateDate' => $statusupdatedate, 'statusUpdateTime' => $statusupdatetime, 'current_location' => $datajson['location'], 'from_location' => $datajson['location'], 'to_location' => $datajson['to_location'], 'comments' => $datajson['current_status'],  'reason_code' => '', 'rto_awbno' => '', 'received_by' => '', 'latitude' => '', 'longitude' => '', 'delivery_agent_number' => '', 'pod_file_path' => '', 'customer_name' => $datajson['customer_name']);
                        } else {
                            $data = array('awbno' => $datajson['awb'], 'status' => $datajson['current_status'], 'status_code' => $datajson['current_status'], 'status_description' => '', 'statusUpdateDate' => $statusupdatedate, 'statusUpdateTime' => $statusupdatetime, 'current_location' => $datajson['location'], 'from_location' => $datajson['location'], 'to_location' => $datajson['to_location'], 'comments' => $datajson['current_status'],  'reason_code' => '', 'rto_awbno' => '', 'received_by' => ($datajson['current_status'] == 'RTO Delivered') ? 'Shop Clues' : '', 'latitude' => '', 'longitude' => '', 'delivery_agent_number' => '', 'pod_file_path' => '', 'customer_name' => $datajson['customer_name']);
                        }

                        pushToClient($data);
                        // echo "shcs done";
                    } elseif (strtolower($datajson['customer_name']) == 'pckr') {
                        $data = array('awb' => $datajson['awb'], 'current_status' => $datajson['current_status'], 'updatedBy' => $datajson['updatedBy'], 'location' => $datajson['location'], 'updatedAt' => $datajson['updatedAt'], 'customer_name' => $datajson['customer_name']);
                        pushToClient($data);
                    } elseif (strtolower($datajson['customer_name']) == 'nyka') {
                        $data = array('awb' => $datajson['awb'], 'current_status' => $datajson['current_status'], 'updatedBy' => $datajson['updatedBy'], 'location' => $datajson['location'], 'updatedAt' => $datajson['updatedAt'], 'customer_name' => $datajson['customer_name']);
                        pushToClient($data);
                    }

                    $i++;
                }
                DB::table('client_api_scheduler')->where('id', $value->id)->update([
                    'is_pushed' => 1
                ]);
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;

            echo "This script took $seconds seconds to execute. And pushed $i shipments to clients." . "\r\n\r\n";
        }
    }
}
