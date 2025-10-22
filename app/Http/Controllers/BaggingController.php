<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Support\Facades\Input;
use App\Bag;
use Auth;
use App\User;
use DB;
use App\CoLoader;
use App\CoLoaderBag;
use File;
use Illuminate\Support\Facades\Storage;

class BaggingController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {

        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '1024M');
        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }
        // $branchs = User::where('user_type', '4')->where('hub', Auth::user()->branch)->orderBy('branch', 'ASC')->get();
        $bags = Bag::where('transit_to_hub', '=', 0)->where('created_by', Auth::user()->branch)->where('to_branch', Input::get('branch'))->whereDate('created_at', $date)->orderByRaw('case when in_transit LIKE 0 and is_verified like "0" then 0 when in_transit LIKE 1 and is_verified like "0" then 1 else 2 end')->orderBy('updated_at', 'DESC')->with('bag_consignments:id,awb,bag_id')->paginate(30);
        
        $allBranches = User::select('id', 'name', 'email', 'username', 'user_type', 'branch', 'is_searchable', 'parent_hub')->where('user_type', '4')->where('is_searchable', '1')->orderBy('branch')->get();
        
        $branchs  = array();
        foreach ($allBranches as $branch) {
            $arr = explode('|*|', $branch->parent_hub);
            if (in_array(Auth::user()->branch, $arr)) {
                $branchs[] = $branch;
            }
        }
        return view('bagging.index', compact('bags', 'branchs'));
    }

    public function indexToHub()
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }
        //DB::enableQueryLog();
        //die("faraz");
        $urlToRedirect = \Request::fullUrl();
        $bags = Bag::where('transit_to_hub', '=', 1)->where('created_by', Auth::user()->branch)->whereDate('created_at', $date)->orderByRaw('case when in_transit LIKE 0 and is_verified like "0" then 0 when in_transit LIKE 1 and is_verified like "0" then 1 else 2 end')->orderBy('updated_at', 'DESC')->with('bag_consignments:id,awb,bag_id,bag_code')->paginate(500);

        //echo "<pre>";print_r($bags->toArray()); die;

        $coloaders = CoLoader::where('hub_name', Auth::user()->branch)->where('status', 1)->orderBy('updated_at', 'DESC')->get();
        return view('bagging.indexToHub', compact('bags', 'coloaders', 'urlToRedirect'));
    }

    public function coloaderIntransit(Request $request)
    {
        //echo "<pre>";print_r($request->all());die;
        $bagIds = $request->transitBags;
        $coloaderId = $request->coloader_name;
        $coloaderName = $request->coLoaderName;
        $urlToRedirect = $request->urlToRedirect;

        $bags = Bag::whereIn('id', $bagIds)->get();
        $bagCount = count($bags);
        //DB::enableQueryLog();
        $destinationHub = $bags->first()->to_branch;
        $hasSameDestination = 1;
        foreach ($bags as $bag) {
            if ($destinationHub != $bag->to_branch)
                $hasSameDestination = 0;
        }

        if ($hasSameDestination == 0) {
            \Session::flash('error_message', "Error!! Bags selected are of different destinations. Bags destination must be same.");
            return \Redirect::back();
        }

        $lastBag = CoLoaderBag::where('created_by', Auth::user()->branch)->whereDate('updated_at', \Carbon\Carbon::today()->toDateString())->orderBy('created_at', 'desc')->first();
        /*var_dump($lastBag);die;*/
        //echo "<pre>";print_r($lastBag);die("faraz");
        if (!empty($lastBag))
            $arr = explode('/', $lastBag->bag_code);
        else
            $arr = array('1');

        if (count($arr) == 6) {
            $last = $arr[5] + 1;
            $bag_code = "MasterBag/" . Auth::user()->branch . "/$destinationHub/$coloaderName/" . \Carbon\Carbon::today()->toDateString() . "/" . $last;
        } else
            $bag_code = "MasterBag/" . Auth::user()->branch . "/$destinationHub/$coloaderName/" . \Carbon\Carbon::today()->toDateString() . "/1";

        $total_weight = Consignment::whereIn('bag_id', $bagIds)->sum('weight');
        $bagIds = json_encode($bagIds);
        return view('bagging.transitToHub', compact('bag_code', 'coloaderName', 'coloaderId', 'destinationHub', 'total_weight', 'bagIds', 'urlToRedirect', 'bagCount'));
        //$bag_code = str_replace(" ","-",trim($bag_code));
        /*echo $bag_code;die;

        var_dump($bagIds);die;*/
    }

    public function doColoaderIntransit(Request $request)
    {
        //echo "<pre>";print_r($request->all());
        $executionStartTime = microtime(true);
        $i = 0;

        $file = $request->file('cd_slip');
        if ($file->isValid()) {
            $imgName = str_replace(" ", "-", trim($request->bag_code));
            $imgName = str_replace("/", "_", trim($imgName));
            $filename = $imgName . '.' . File::extension($file->getClientOriginalName());
            $destinationDirectory = 'cd_slips';
            Storage::disk('public')->putFileAs($destinationDirectory, $file, $filename);
            $storagePath  = $destinationDirectory . '/' . $filename;
            $coLoaderBag = CoLoaderBag::create([
                'bag_code' => trim($request->bag_code),
                'co_loader_id' => trim($request->co_loader_id),
                'created_by' => Auth::user()->branch,
                'no_of_bags' => trim($request->no_of_bags),
                'cd_number' => trim($request->cd_number),
                'source' => trim($request->source),
                'destination' => trim($request->destination),
                'weight' => trim($request->weight),
                'vol_weight' => trim($request->vol_weight) . " Kgs",
                'transit_mode' => trim($request->transit_mode),
                'imgName' => trim($storagePath),
                'bagIds' => trim($request->bagIds),
                'in_transit' => 1,
            ]);
            //DB::enableQueryLog();
            ///echo $coLoaderBag->id;die("here");
            $cons = Consignment::select('id', 'awb', 'bag_id', 'bag_code', 'current_status', 'customer_name', 'branch', 'remarks')->whereIn('bag_id', json_decode($request->bagIds))->get();

            foreach ($cons as $con) {
                ConsignmentUpdate::create([
                    'consignment_id' => $con->id,
                    'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                    'location' => Auth::user()->branch,
                    'last_updated_by' => Auth::user()->username,
                    'current_status' => \Config::get('constants.inTransitHub'),
                    'bag_code' => trim($request->bag_code)
                ]);
                Consignment::where('id', $con->id)
                    ->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'prev_status' => trim($con->current_status),
                        'current_status' => \Config::get('constants.inTransitHub'),

                        'co_loader_bag_id' => $coLoaderBag->id
                    ]);

                if (strtolower(trim($con->customer_name)) == "1mghs" || strtolower(trim($con->customer_name)) == "prpl" || strtolower(trim($con->customer_name)) == "shcs" || strtolower(trim($con->customer_name)) == "pckr" || strtolower(trim($con->customer_name)) == "nyka") {
                    $pushToClientData[] = [
                        'awb' => $con->awb,
                        'current_status' => \Config::get('constants.inTransitHub'),
                        'remarks' => $con->remarks,
                        'customer_name' => $con->customer_name,
                        'updatedBy' => Auth::user()->username,
                        'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                        'location'  =>  Auth::user()->branch,
                        'to_location' => $con->branch,
                    ];
                }
                $i++;
            }
            if (isset($pushToClientData)) {
                $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
                if (isset($arrMain[0])) {
                    $rawdata0 = json_encode($arrMain[0]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata0,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[1])) {
                    $rawdata1 = json_encode($arrMain[1]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata1,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[2])) {
                    $rawdata2 = json_encode($arrMain[2]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata2,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[3])) {
                    $rawdata3 = json_encode($arrMain[3]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata3,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
            }

            $bags = Bag::whereIn('id', json_decode($request->bagIds))->get();
            foreach ($bags as $bag) {
                Bag::where('id', $bag->id)
                    ->update([
                        'in_transit' => 1,
                        'co_loader_bag_id' => $coLoaderBag->id,
                    ]);
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;

            $logStoragePath = Storage::disk('local')->path('logs');
            $logfile = $logStoragePath . '/hub/stages.txt';
            $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . \Config::get('constants.inTransitHub') . "\n";
            $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
            file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);

            return redirect($request->urlToRedirect)->with('success', 'Master Bag In Transitted Successfully.');
        }
    }


    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $hubs = User::where('user_type', '1')->where('is_searchable', '1')->WhereNotNull('branch')->where('branch', '!=', Auth::user()->branch)->orderBy('branch')->get();
        // $branches = User::where('hub', trim(Auth::user()->branch))->where('user_type', '4')->where('is_searchable', '1')->orderBy('branch')->get();
        $allBranches = User::select('id', 'name', 'email', 'username', 'user_type', 'branch', 'is_searchable', 'parent_hub')->where('user_type', '4')->where('is_searchable', '1')->orderBy('branch')->get();
        $branches  = array();
        foreach ($allBranches as $branch) {
            $arr = explode('|*|', $branch->parent_hub);
            if (in_array(Auth::user()->branch, $arr)) {
                $branches[] = $branch;
            }
        }
        return view('bagging.create', compact('branches', 'hubs'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $executionStartTime = microtime(true);
        $i = 0;
        //echo "<pre>";print_r($request->all());die;
        // 
        //json_decode($json, true);
        //if (strpos(Auth::user()->branch, '-Hub') !== false)
        if (Auth::user()->branch === 'Dwarka-Hub' || Auth::user()->branch === 'faraz-hub' || Auth::user()->branch === 'Dahisar-Hub' || Auth::user()->branch === 'Pune1-Hub' || Auth::user()->branch === 'Ahmedabad1-Hub' || Auth::user()->branch === 'Mumbai-Hub' || Auth::user()->branch === 'Hyderabad-Hub' || Auth::user()->branch === 'RT-Nagar-Hub' || Auth::user()->branch === 'Patna-Hub' || Auth::user()->branch === 'Guwahati-Hub' || Auth::user()->branch === 'Kolkata-Hub' || Auth::user()->branch === 'Pune-Hub' || Auth::user()->branch === 'Thane-Hub' || Auth::user()->branch === 'Andheri-Hub' || Auth::user()->branch === 'Agra-Hub' || Auth::user()->branch === 'Aligarh-Hub' || Auth::user()->branch === 'Bareilly-Hub' || Auth::user()->branch === 'Mathura-Hub' || Auth::user()->branch === 'Ludhiana-Hub' || Auth::user()->branch === 'Jaipur-Hub' || Auth::user()->branch === 'Dehradun-Hub' || Auth::user()->branch === 'Varanasi-Hub' || Auth::user()->branch === 'Jalandhar-Hub' || Auth::user()->branch === 'Gorakhpur-Hub' || Auth::user()->branch === 'Udaipur-Hub' || Auth::user()->branch === 'Ranchi-Hub' || Auth::user()->branch === 'Ahmedabad-Hub' || Auth::user()->branch === 'Azadpur-Hub' || Auth::user()->branch === 'Patel Nagar Hub' || Auth::user()->branch === 'South Delhi1 Hub' || Auth::user()->branch === 'Geeta Colony-Hub' || Auth::user()->branch === 'Noida-Sec-44-Hub') {
            $awbs = preg_split("/(\r\n|\n|\r)/", $request->awbs);
        } else {
            $awbs = json_decode($request->awbsSingle, true);
            $awbs = array_map('trim', $awbs);
        }

        if (!isset($request->bag_code) || $request->bag_code == '') {
            \Session::flash('error_message', "Bag could not be created. Reason: Empty Bag code. Please try again.");
            return redirect('bagging/create');
        }

        $founds = $branchMismatches = $stepMissings = $cancelled = array();
        //echo "<pre>";print_r($awbs);die;
        $consignments = Consignment::select('id')->whereIn('awb', $awbs)->get();

        if (trim($request->transit_to) == 'branch') {
            //echo "branch transit";die;
            $bag = Bag::create([
                'bag_code' => $request->bag_code,
                'seal_number' => $request->seal_number,
                'to_branch' => $request->to_branch,
                'created_by' => Auth::user()->branch,
                'transit_to_hub' => 0
            ]);
            $bag_id = $bag->id;
            foreach ($consignments as $consignment) {
                $cons = Consignment::select('id', 'awb', 'branch', 'prev_status', 'current_status', 'transit_to_hub', 'remarks', 'customer_name')->where('id', $consignment->id)->first();

                if (trim($cons->branch) == trim($request->to_branch) || isset($request->override)) {
                    if (($cons->current_status == \Config::get('constants.inScanhub') && $cons->prev_status == \Config::get('constants.softDataupload')) || ($cons->current_status == \Config::get('constants.inScanhub') && $cons->prev_status == \Config::get('constants.shipmentPickedUp')) || ($cons->current_status == \Config::get('constants.receivedAthub') && $cons->prev_status == \Config::get('constants.bagVerifiedHub')) || ($cons->current_status == \Config::get('constants.receivedAthub') && $cons->prev_status == \Config::get('constants.inTransitHub')) || ($cons->current_status == \Config::get('constants.inScanhub') && $cons->prev_status == \Config::get('constants.outForPickup'))) {
                        ConsignmentUpdate::create([
                            'consignment_id' => $cons->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => Auth::user()->branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.baggingCreated'),
                            'bag_code' => $request->bag_code,
                            'remarks' => ($cons->branch == $request->to_branch) ? '' : 'Branch Overridden from ' . $cons->branch . ' to ' . $request->to_branch
                        ]);

                        Consignment::where('id', $cons->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($cons->current_status),
                                'current_status' => \Config::get('constants.baggingCreated'),
                                'bag_code' => $request->bag_code,
                                'bag_id'   => $bag_id,
                                'transit_to_hub' => 0,
                                'branch' => ($cons->branch == $request->to_branch) ? $cons->branch : $request->to_branch
                            ]);
                        $founds[] = $cons->awb;

                        if (strtolower(trim($cons->customer_name)) == "1mghs" || strtolower(trim($cons->customer_name)) == "prpl" || strtolower(trim($cons->customer_name)) == "shcs" || strtolower(trim($cons->customer_name)) == "pckr" || strtolower(trim($cons->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $cons->awb,
                                'current_status' => \Config::get('constants.baggingCreated'),
                                'remarks' => $cons->remarks,
                                'customer_name' => $cons->customer_name,
                                'updatedBy' => Auth::user()->username,
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  Auth::user()->branch,
                                'to_location' => $cons->branch,
                            ];
                        }
                    } elseif ($cons->current_status == \Config::get('constants.deliveryStatus3') && trim($cons->remarks) == 'Order Cancelled By Client') {
                        $cancelled[] = $cons->awb;
                    } else
                        $stepMissings[] = $cons->awb;
                } else
                    $branchMismatches[] = $cons->awb;
                $i++;
            } // End Foreach foreach($consignments as $consignment)

            if (isset($pushToClientData)) {
                $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
                if (isset($arrMain[0])) {
                    $rawdata0 = json_encode($arrMain[0]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata0,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[1])) {
                    $rawdata1 = json_encode($arrMain[1]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata1,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[2])) {
                    $rawdata2 = json_encode($arrMain[2]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata2,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[3])) {
                    $rawdata3 = json_encode($arrMain[3]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata3,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;

            $logStoragePath = Storage::disk('local')->path('logs');
            $logfile = $logStoragePath . '/hub/stages.txt';
            $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . \Config::get('constants.baggingCreated') . "\n";
            $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
            file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
        } else {
            //echo "hub transit";die;
            $bag = Bag::create([
                'bag_code' => $request->bag_code,
                'seal_number' => $request->seal_number,
                'to_branch' => $request->to_hub,
                'created_by' => Auth::user()->branch,
                'transit_to_hub' => 1
            ]);
            $bag_id = $bag->id;
            foreach ($consignments as $consignment) {
                $cons = Consignment::select('id', 'awb', 'branch', 'prev_status', 'current_status', 'transit_to_hub', 'remarks', 'customer_name')->where('id', $consignment->id)->first();

                if (($cons->current_status == \Config::get('constants.inScanhub') && $cons->prev_status == \Config::get('constants.softDataupload')) || ($cons->current_status == \Config::get('constants.inScanhub') && $cons->prev_status == \Config::get('constants.shipmentPickedUp')) || ($cons->current_status == \Config::get('constants.receivedAthub') && $cons->prev_status == \Config::get('constants.bagVerifiedHub')) || ($cons->current_status == \Config::get('constants.receivedAthub') && $cons->prev_status == \Config::get('constants.inTransitHub')) || ($cons->current_status == \Config::get('constants.inScanhub') && $cons->prev_status == \Config::get('constants.outForPickup'))) {
                    ConsignmentUpdate::create([
                        'consignment_id' => $cons->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => Auth::user()->branch,
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.baggingCreatedHub'),
                        'bag_code' => $request->bag_code
                    ]);

                    Consignment::where('id', $cons->id)
                        ->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'prev_status' => trim($cons->current_status),
                            'current_status' => \Config::get('constants.baggingCreatedHub'),
                            'bag_code' => $request->bag_code,
                            'bag_id'   => $bag_id,
                            'transit_to_hub' => 1
                        ]);

                    $founds[] = $cons->awb;

                    if (strtolower(trim($cons->customer_name)) == "1mghs" || strtolower(trim($cons->customer_name)) == "prpl" || strtolower(trim($cons->customer_name)) == "shcs" || strtolower(trim($cons->customer_name)) == "pckr" || strtolower(trim($cons->customer_name)) == "nyka") {
                        $pushToClientData[] = [
                            'awb' => $cons->awb,
                            'current_status' => \Config::get('constants.baggingCreatedHub'),
                            'remarks' => $cons->remarks,
                            'customer_name' => $cons->customer_name,
                            'updatedBy' => Auth::user()->username,
                            'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                            'location'  =>  Auth::user()->branch,
                            'to_location' => $cons->branch,
                        ];
                    }
                } elseif ($cons->current_status == \Config::get('constants.deliveryStatus3') && trim($cons->remarks) == 'Order Cancelled By Client') {
                    $cancelled[] = $cons->awb;
                } else
                    $stepMissings[] = $cons->awb;
                $i++;
            } // End Foreach foreach($consignments as $consignment)
            if (isset($pushToClientData)) {
                $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
                if (isset($arrMain[0])) {
                    $rawdata0 = json_encode($arrMain[0]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata0,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[1])) {
                    $rawdata1 = json_encode($arrMain[1]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata1,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[2])) {
                    $rawdata2 = json_encode($arrMain[2]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata2,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[3])) {
                    $rawdata3 = json_encode($arrMain[3]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata3,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;

            $logStoragePath = Storage::disk('local')->path('logs');
            $logfile = $logStoragePath . '/hub/stages.txt';
            $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . \Config::get('constants.baggingCreatedHub') . "\n";
            $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
            file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
        }
        $responseMessages = array();
        if (!empty($stepMissings)) {
            $stepMissings = implode(",", $stepMissings);
            $responseMessages['stepMissings'] = $stepMissings;
        }

        if (!empty($branchMismatches)) {
            $branchMismatches = implode(",", $branchMismatches);
            $responseMessages['branchMismatches'] = $branchMismatches;
        }

        if (!empty($founds)) {
            $founds = implode(",", $founds);
            $responseMessages['founds'] = $founds;
        }

        if (!empty($cancelled)) {
            $cancelled = implode(",", $cancelled);
            $responseMessages['cancelled'] = $cancelled;
        }

        return \Redirect::route('bagging.create')->with(['responseMessages' => $responseMessages]);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        $bag = Bag::with('bag_consignments')->findorFail($id);
        //DB::enableQueryLog();

        $total_weight = Bag::withCount([
            'bag_consignments as totalWeight' => function ($query) {
                $query->select(DB::raw("SUM(weight) as totalWeight"));
            }
        ])->findorFail($id);

        $total_weight = $total_weight->total_weight_count;
        //dd(DB::getQueryLog());
        return view('bagging.show', compact('bag', 'total_weight'));
    }

    /**
     * Show the form for editing the speci.fied resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
        $bag = Bag::with('bag_consignments')->findorFail($id);
        return view('bagging.edit', compact('bag'));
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
        //
        $awb = $request->awb;
        if ($request->action) {

            $consignment = Consignment::with('consignment_updates')->where('awb', $awb)->first();
            $status = array();

            if (isset($consignment->consignment_updates)) {

                foreach ($consignment->consignment_updates as $update) {
                    $status[] = $update->current_status;
                }

                if (!in_array(\Config::get('constants.baggingCreated'), $status) && in_array(\Config::get('constants.inScanhub'), $status)) {
                    ConsignmentUpdate::create([
                        'consignment_id' => $consignment->id,
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'location' => 'New Delhi',
                        'last_updated_by' => Auth::user()->username,
                        'current_status' => \Config::get('constants.baggingCreated'),
                        'remarks' => '',
                        'bag_code' => $request->bag_code,
                        'drs_code' => ''
                    ]);
                    $consignment = Consignment::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'prev_status' => trim($consignment->current_status),
                        'current_status' => \Config::get('constants.baggingCreated'),

                        'bag_code' => $request->bag_code,
                        'bag_id'   => $request->bag_id
                    ]);

                    \Session::flash('success_message', 'Bagging Created successfully.'); //<--FLASH MESSAGE
                } else {
                    \Session::flash('error_message', "Consignment AWB : $awb  has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                }
            } else {
                \Session::flash('error_message', "No Consignment Found with AWB : $awb");
            }
        } else {

            $consignment = Consignment::with('consignment_updates')->where('awb', $awb)->first();
            $status = array();

            if (isset($consignment->consignment_updates)) {
                foreach ($consignment->consignment_updates as $update) {
                    $status[] = $update->current_status;
                }

                if (in_array(\Config::get('constants.baggingCreated'), $status) && in_array(\Config::get('constants.inScanhub'), $status)) {

                    $consignment_update = ConsignmentUpdate::where('consignment_id', $consignment->id)->where('current_status', \Config::get('constants.baggingCreated'));

                    if ($consignment_update)
                        $consignment_update->forceDelete();


                    $consignment = Consignment::findorFail($consignment->id);
                    $consignment->update([
                        'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                        'last_updated_by' => Auth::user()->username,
                        'prev_status' => trim($consignment->current_status),
                        'current_status' => \Config::get('constants.inScanhub'),
                        'bag_code' => null,
                        'bag_id'   => null
                    ]);
                    \Session::flash('success_message', 'Bagging Created successfully.'); //<--FLASH MESSAGE
                } else {
                    \Session::flash('error_message', "Consignment AWB : $awb  has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                }

                if ($consignment_update)
                    $consignment_update->forceDelete();
            } else {
                \Session::flash('error_message', "No Consignment Found with AWB : $awb");
            }
        }
        return redirect('bagging');
    }

    public function editStatus($id)
    {

        $bag = Bag::with(array('bag_consignments' => function ($query) {
            $query->select('awb', 'bag_id', 'bag_code');
        }))->findorFail($id);
        //$bag = Bag::with('bag_consignments')->findorFail($id); 
        //echo "<pre>";print_r($bag->toArray()); die;
        //return "fafaz";
        return view('bagging.status', compact('bag'));
    }

    public function verifyBag($id)
    {
        $bag = Bag::with('bag_consignments')->findorFail($id);
        return view('bagging.verify', compact('bag'));
    }
    public function updateStatus(Request $request, $id)
    {
        //die("here");
        $executionStartTime = microtime(true);
        $i = 0;

        $status = ($request->status) ? '1' : '0';
        //DB::enableQueryLog();

        $bag = Bag::select('id', 'bag_code', 'transit_to_hub', 'in_transit')->whereHas('bag_consignments', function ($q) {
            $q->select('id');
        })->with(array('bag_consignments' => function ($query) {
            $query->select('id', 'awb', 'branch', 'bag_id', 'current_status', 'prev_status', 'transit_to_hub', 'remarks', 'branch', 'customer_name');
        }))->findorFail($id);
        //dd(DB::getQueryLog());
        $bag->update([
            'in_transit' => $status,
        ]);

        $transitToHub = $bag->transit_to_hub;
        //echo "<pre>";print_r($bag->bag_consignments->toArray());die("faraz");
        //echo $status;die;
        if ($status) {
            // echo "inside if";die;

            foreach ($bag->bag_consignments as $bag_consignment) {

                if ($transitToHub) { //echo "hub transite";die;
                    if ($bag_consignment->current_status == \Config::get('constants.baggingCreatedHub') && $bag_consignment->prev_status == \Config::get('constants.inScanhub')) {
                        ConsignmentUpdate::create([
                            'consignment_id' => $bag_consignment->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => Auth::user()->branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.inTransitHub'),
                            'remarks' => '',
                            'bag_code' => $bag->bag_code,
                            'drs_code' => ''
                        ]);
                        Consignment::where('id', $bag_consignment->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($bag_consignment->current_status),
                                'current_status' => \Config::get('constants.inTransitHub'),
                                'bag_code' => $bag->bag_code,
                                'bag_id'   => $bag->id
                            ]);

                        if (strtolower(trim($bag_consignment->customer_name)) == "1mghs" || strtolower(trim($bag_consignment->customer_name)) == "prpl" || strtolower(trim($bag_consignment->customer_name)) == "shcs" || strtolower(trim($bag_consignment->customer_name)) == "pckr" || strtolower(trim($bag_consignment->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $bag_consignment->awb,
                                'current_status' => \Config::get('constants.inTransitHub'),
                                'remarks' => $bag_consignment->remarks,
                                'customer_name' => $bag_consignment->customer_name,
                                'updatedBy' => Auth::user()->username,
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  Auth::user()->branch,
                                'to_location' => $bag_consignment->branch,
                            ];
                        }
                        $i++;
                        $curr_status = \Config::get('constants.inTransitHub');
                        \Session::flash('success_message', 'Bagging In Transit To HUB.'); //<--FLASH MESSAGE
                    } else {
                        \Session::flash('error_message', "Consignment AWB : $bag_consignment->awb has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                    }
                } else {
                    //echo "branch transite";die;
                    if ($bag_consignment->current_status == \Config::get('constants.baggingCreated') && ($bag_consignment->prev_status == \Config::get('constants.inScanhub') || $bag_consignment->prev_status == \Config::get('constants.receivedAthub'))) {
                        ConsignmentUpdate::create([
                            'consignment_id' => $bag_consignment->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => Auth::user()->branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.inTransit'),
                            'remarks' => '',
                            'bag_code' => $bag->bag_code,
                            'drs_code' => ''
                        ]);
                        Consignment::where('id', $bag_consignment->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($bag_consignment->current_status),
                                'current_status' => \Config::get('constants.inTransit'),
                                'bag_code' => $bag->bag_code,
                                'bag_id'   => $bag->id
                            ]);


                        if (strtolower(trim($bag_consignment->customer_name)) == "1mghs" || strtolower(trim($bag_consignment->customer_name)) == "prpl" || strtolower(trim($bag_consignment->customer_name)) == "shcs" || strtolower(trim($bag_consignment->customer_name)) == "pckr" || strtolower(trim($bag_consignment->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $bag_consignment->awb,
                                'current_status' => \Config::get('constants.inTransit'),
                                'remarks' => $bag_consignment->remarks,
                                'customer_name' => $bag_consignment->customer_name,
                                'updatedBy' => Auth::user()->username,
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  Auth::user()->branch,
                                'to_location' => $bag_consignment->branch,
                            ];
                        }
                        $i++;
                        $curr_status = \Config::get('constants.inTransit');
                        \Session::flash('success_message', 'Bagging In Transit To Branch.'); //<--FLASH MESSAGE
                    } else {
                        \Session::flash('error_message', "Consignment AWB : $bag_consignment->awb has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                    }
                }
            }
            if (isset($pushToClientData)) {
                $arrMain = array_chunk($pushToClientData, ceil(count($pushToClientData) / 4));
                if (isset($arrMain[0])) {
                    $rawdata0 = json_encode($arrMain[0]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata0,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[1])) {
                    $rawdata1 = json_encode($arrMain[1]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata1,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[2])) {
                    $rawdata2 = json_encode($arrMain[2]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata2,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
                if (isset($arrMain[3])) {
                    $rawdata3 = json_encode($arrMain[3]);
                    DB::table('client_api_scheduler')->insert([
                        'raw_data' => $rawdata3,
                        'updated_by' => Auth::user()->branch
                    ]);
                }
            }

            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;

            $logStoragePath = Storage::disk('local')->path('logs');
            $logfile = $logStoragePath . '/hub/stages.txt';
            $log = "\n" . 'Date & Time - ' . \Carbon\Carbon::now()->toDateTimeString() . "===" . $curr_status . "\n";
            $log .= 'Shipment numbers - ' . $i . ' | Updated By - ' . Auth::user()->username . ' | Time Taken - ' . $seconds . "\n";
            file_put_contents($logfile, $log, FILE_APPEND | LOCK_EX);
        } else //back to bag processing stage
        {
            foreach ($bag->bag_consignments as $bag_consignment) {
                if ($transitToHub) {
                    if ($bag_consignment->current_status == \Config::get('constants.inTransitHub') && $bag_consignment->prev_status == \Config::get('constants.baggingCreatedHub')) {

                        $consignment_update = ConsignmentUpdate::where('consignment_id', $bag_consignment->id)->where('current_status', \Config::get('constants.inTransitHub'));

                        if ($consignment_update)
                            $consignment_update->forceDelete();

                        Consignment::where('id', $bag_consignment->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($bag_consignment->current_status),
                                'current_status' => \Config::get('constants.baggingCreatedHub'),
                                'bag_code' => $bag->bag_code,
                                'bag_id'   => $bag->id
                            ]);
                        \Session::flash('success_message', 'Bagging In Transit Removed.'); //<--FLASH MESSAGE
                    } else {
                        \Session::flash('error_message', "Consignment AWB : $bag_consignment->awb has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                    }
                } else {
                    if ($bag_consignment->current_status == \Config::get('constants.inTransit') && $bag_consignment->prev_status == \Config::get('constants.baggingCreated')) {

                        $consignment_update = ConsignmentUpdate::where('consignment_id', $bag_consignment->id)->where('current_status', \Config::get('constants.inTransit'));

                        if ($consignment_update)
                            $consignment_update->forceDelete();

                        Consignment::where('id', $bag_consignment->id)
                            ->update([
                                'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                                'last_updated_by' => Auth::user()->username,
                                'prev_status' => trim($bag_consignment->current_status),
                                'current_status' => \Config::get('constants.baggingCreated'),
                                'bag_code' => $bag->bag_code,
                                'bag_id'   => $bag->id
                            ]);
                        \Session::flash('success_message', 'Bagging In Transit Removed.'); //<--FLASH MESSAGE
                    } else {
                        \Session::flash('error_message', "Consignment AWB : $bag_consignment->awb has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                    }
                }
            }
        }
        //return "done";

        return redirect('bagging');
    }


    public function updateBagVerification(Request $request, $id)
    {

        $status = ($request->verify) ? '1' : '0';
        $bag = Bag::has('bag_consignments', '>=', 1)->with('bag_consignments')->findorFail($id);
        $bag->update([
            'is_verified' => $status,
        ]);


        if ($status) {

            foreach ($bag->bag_consignments as $bag_consignment) {

                $consignment = Consignment::with('consignment_updates')->where('awb', $bag_consignment->awb)->first();
                $status = array();

                if (isset($consignment->consignment_updates)) {

                    foreach ($consignment->consignment_updates as $update) {
                        $status[] = $update->current_status;
                    }

                    if (!in_array(\Config::get('constants.bagVerified'), $status) && in_array(\Config::get('constants.inTransit'), $status) && in_array(\Config::get('constants.baggingCreated'), $status) && in_array(\Config::get('constants.inScanhub'), $status)) {
                        ConsignmentUpdate::create([
                            'consignment_id' => $consignment->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => $bag->to_branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.bagVerified'),
                            'remarks' => '',
                            'bag_code' => $bag->bag_code,
                            'drs_code' => ''
                        ]);
                        $consignment = Consignment::findorFail($consignment->id);
                        $consignment->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'prev_status' => trim($consignment->current_status),
                            'current_status' => \Config::get('constants.bagVerified'),
                            'bag_code' => $bag->bag_code,
                            'bag_id'   => $bag->id
                        ]);
                        \Session::flash('success_message', 'Bagging Verified successfully.'); //<--FLASH MESSAGE
                    } else {
                        \Session::flash('error_message', "Consignment AWB :   has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                    }
                } else {
                    \Session::flash('error_message', "No Consignment Found with AWB : ");
                }
            }
        } else {

            foreach ($bag->bag_consignments as $bag_consignment) {

                $consignment = Consignment::with('consignment_updates')->where('awb', $bag_consignment->awb)->first();
                $status = array();

                if (isset($consignment->consignment_updates)) {

                    foreach ($consignment->consignment_updates as $update) {
                        $status[] = $update->current_status;
                    }

                    if (in_array(\Config::get('constants.bagVerified'), $status) && in_array(\Config::get('constants.inTransit'), $status) && in_array(\Config::get('constants.baggingCreated'), $status) && in_array(\Config::get('constants.inScanhub'), $status)) {

                        $consignment_update = ConsignmentUpdate::where('consignment_id', $consignment->id)->where('current_status', \Config::get('constants.bagVerified'));

                        if ($consignment_update)
                            $consignment_update->forceDelete();

                        $consignment = Consignment::findorFail($consignment->id);
                        $consignment->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'prev_status' => trim($consignment->current_status),
                            'current_status' => \Config::get('constants.inTransit'),
                            'bag_code' => $bag->bag_code,
                            'bag_id'   => $bag->id
                        ]);
                        \Session::flash('success_message', 'Bagging Verified Removed.'); //<--FLASH MESSAGE
                    } else {
                        \Session::flash('error_message', "Consignment AWB :   has not been Scanned at HUB <a href='/consignment-verification'>In Scan</a>");
                    }
                } else {
                    \Session::flash('error_message', "No Consignment Found with AWB : ");
                }
            }
        }

        return redirect('bagging');
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
