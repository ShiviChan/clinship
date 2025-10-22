<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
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


class BaggingHubController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }

        $bags = CoLoaderBag::where('in_transit', '=', 1)->where('destination', Auth::user()->branch)->whereDate('created_at', $date)->orderByRaw('case when in_transit LIKE 0 and is_verified like "0" then 0 when in_transit LIKE 1 and is_verified like "0" then 1 else 2 end')->with('coloaderbags:id,co_loader_bag_id')->with('consigments:id,bag_id,co_loader_bag_id')->with('coloaders')->orderBy('updated_at', 'DESC')->paginate(500);


        return view('bagging_hub.index', compact('bags', 'consCount'));
    }

    public function indexHubOutbounds()
    {
        
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');
        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }
        
        $bags = CoLoaderBag::where('in_transit', '=', 1)->where('created_by', Auth::user()->branch)->whereDate('created_at', $date)->orderByRaw('case when in_transit LIKE 0 and is_verified like "0" then 0 when in_transit LIKE 1 and is_verified like "0" then 1 else 2 end')->has('coloaderbags', '>=', 1)->with('coloaderbags')->has('consigments', '>=', 1)->with('consigments')->with('coloaders')->orderBy('updated_at', 'DESC')->paginate(500);
 
        return view('bagging_hub.indexHubOutbounds', compact('bags'));
    }

    public function verifyBag($id)
    {
        $bag = CoLoaderBag::select('id', 'bag_code', 'co_loader_id', 'destination', 'source', 'is_verified', 'imgName')->has('coloaderbags', '>=', 1)->with('coloaderbags')->has('consigments', '>=', 1)->with('consigments')->with('coloaders')->findorFail($id);
        
        return view('bagging_hub.verify', compact('bag'));
    }

    public function updateBagVerification(Request $request, $id)
    {
        
        $masterBag = CoLoaderBag::select('id', 'bag_code', 'destination', 'source')->has('coloaderbags', '>=', 1)->with('coloaderbags')->orderBy('id', 'desc')->findorFail($id);

        
        $masterBag->update([
            'is_verified' => 1,
        ]);
        
        foreach ($masterBag->coloaderbags as $val) {
            $bag = Bag::find($val->id);
            $bag->update(['is_verified' => 1]);
            
            foreach ($bag->bag_consignments as $con) {
            
                $shipment = Consignment::find($con->id);
                if ($shipment->current_status == 'In Transit To HUB' && $shipment->prev_status == 'Bag Created For HUB') {
                    if ($shipment->current_status != 'Process to be RTO' && $shipment->prev_status != 'Undelivered') {
                        ConsignmentUpdate::create([
                            'consignment_id' => $con->id,
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'location' => Auth::user()->branch,
                            'last_updated_by' => Auth::user()->username,
                            'current_status' => \Config::get('constants.bagVerifiedHub'),
                            'bag_code' => $bag->bag_code
                        ]);
                    }
                    Consignment::where('id', $con->id)
                        ->update([
                            'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
                            'last_updated_by' => Auth::user()->username,
                            'prev_status' => trim($con->current_status),
                            'current_status' => \Config::get('constants.bagVerifiedHub'),
                            'bag_code' => $bag->bag_code,
                            'bag_id'   => $bag->id,
                            'co_loader_bag_id' => $masterBag->id
                        ]);
                    if (strtolower(trim($con->customer_name)) == "1mghs") {
                        $data = array('awb' => $con->awb, 'customer_name' => $con->customer_name, 'current_status' => \Config::get('constants.bagVerifiedHub'), 'updatedBy' => Auth::user()->username, 'location' => Auth::user()->branch, 'updatedAt' => \Carbon\Carbon::now()->toDateTimeString());
                        pushToClient($data);
                    }
                }
            }
        }
        \Session::flash('success_message', 'Bagging Verified successfully.');

        return redirect('bagging-in');
    }
    
    public function create()
    {
        
    }

    public function store(Request $request)
    {
        
    }

    public function show($id)
    {
        
    }

    public function edit($id)
    {
        
    }

    public function update(Request $request, $id)
    {
        
    }

    public function destroy($id)
    {
        
    }

    public function showMasterBag($id)
    {
        $bag = CoLoaderBag::with('consigments:id,bag_id,awb,weight,co_loader_bag_id,customer_name,item_description,price,pcs')->findorFail($id);
        $total_weight = 0;

        foreach ($bag->consigments as $item) {
            $total_weight = $total_weight + $item->weight;
        }

        return view('bagging_hub.show', compact('bag', 'total_weight'));
    }
}
