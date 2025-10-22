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

class PushClientData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'command:pushclientdata';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'This command will take data from json file stored in storage/app/PUSH/json directory and insert them in securaex logistics database.';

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
        $filePath=storage_path()."/app/PUSH/json/";
        $files = File::files($filePath);
        //echo "<pre>";print_r($files);
        //echo count($files);die;
        if(count($files))
        {

                $finalContents=array();
                foreach ($files as $file) {
                    
                    $contentJson = File::get($file);
                    $finalContents=array_merge($finalContents,json_decode($contentJson));
                }

            
            $duplicateAwbs=array();
            foreach ($finalContents as $finalContent) {
               $validator = \Validator::make(json_decode(json_encode($finalContent), true), 

                        [
                        'awb_no' => 'bail|unique:consignments,awb'
                        ],
                        [
                            'awb_no.unique' => 'Duplicate AWB.',
                        ]

            );

            // then, if it fails, return the error messages in JSON format
            if ($validator->fails()) {
                $duplicateAwbs[] = $finalContent->awb_no;   
                //echo $validator->messages()."for ".$finalContent->awb_no."\n";
            } 
            else
            {
                $check_branch = BranchPincode::select('id','branch')->where('pincode', $finalContent->destination_pincode)->first();

                if(!isset($check_branch))
                    $check_branch = DpPincode::select('id','branch')->where('pincode', $finalContent->destination_pincode)->first();

                if(isset($check_branch))
                {
                    $branch = $check_branch->branch;
                    if($branch == '' || $branch == 'ODA')
                    { 
                        $branch = 'TBA';
                    } 
                }
                else
                    $branch = 'TBA';

               //echo $branch;die;

                $insert[] = [
                        'data_received_date' => \Carbon\Carbon::now()->toDateString(),
                        'awb' => trim($finalContent->awb_no),
                        'order_id'  => trim($finalContent->order_id),
                        'customer_name' => 'CLF',
                        'collectable_value' => (trim($finalContent->payment_mode) == "Prepaid") ? '0' : trim($finalContent->collectable_value),
                        'payment_mode' => trim($finalContent->payment_mode),
                        'item_description' => trim($finalContent->order_description),
                        'consignee' => trim($finalContent->consignee_name),
                        'consignee_address' => trim($finalContent->consignee_address),
                        'destination_city' => trim($finalContent->destination_city),
                        'pincode' => trim($finalContent->destination_pincode),
                        'state' => trim($finalContent->destination_state),
                        'mobile' => trim($finalContent->contact_no) . ' / ' . trim($finalContent->alternate_contact_no),
                        'current_status' => 'Soft Data Upload',
                        'prev_status' => '',
                        'prev_sub_status' => '',                            
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => 'CLF - API',
                        'pcs' => trim($finalContent->quantity),
                        'weight' => trim($finalContent->weight),
                        'price' => trim($finalContent->declared_value),
                        'branch' => $branch
                                    ];
            }
            //print_r($finalContent);die;
            }

            if(!empty($insert)){
                    $i=0;
                    foreach ($insert as $in) {
                        $consignment = Consignment::create($in);
                        $insertedId = $consignment->id;

                        ConsignmentUpdate::create([
                            'consignment_id' => $insertedId,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => 'New Delhi',
                            'last_updated_by' => 'CLF - API',
                            'current_status' => 'Soft Data Upload',
                            'remarks' => '',
                        ]);

                        $i=$i+1;
                    }
                    echo "Total number of shipments pushed is ".$i.". At - ".\Carbon\Carbon::now(). "\r\n";
                }

            foreach ($files as $file) {
                $nameFile = File::name($file);
                $destinationPath=storage_path()."/app/PUSH/json/done/";
                if(!is_dir($destinationPath)) 
                   {  
                        mkdir($destinationPath,0777,true);  
                   }
                   $destinationPath=$destinationPath.$nameFile.'.json';   
                   if(!File::move($file, $destinationPath))
                     {
                        echo "Error Moving File";
                     } 
            }

            
            if(count($duplicateAwbs) > 0)
            {
                echo "Duplicate founds ".count($duplicateAwbs).". At - ".\Carbon\Carbon::now(). "\r\n";
                echo "Duplicates awbs are";
                foreach ($duplicateAwbs as $v) {
                    echo $v.', ';
                }
                echo "\r\n";
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
             
            echo "This script took $seconds seconds to execute.". "\r\n\r\n";
        }
    }
}
