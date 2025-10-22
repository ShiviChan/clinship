<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

use DB;
use Carbon\Carbon;
use Auth;
use App\Consignment;
use App\ConsignmentUpdate;
use Session;
use Redirect;

class MarkLost extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function view()
    {
        if (Auth::user()->username == 'Test-Hub') {

            return view('markLost/lostMark');
        } else {
            return view('welcome');
        }
    }

    public function Rtoview()
    {
        if (Auth::user()->username == 'Test-Hub') {

            return view('markLost/rtoMark');
        } else {
            return view('welcome');
        }
    }
    
    public function deliveredToUndeliveredView()
    {
        if (Auth::user()->username == 'Test-Hub') {

            return view('markLost/deliveredToUndelivered');
        } else {
            return view('welcome');
        }
    }
    

    public function markLost(Request $req)
    {

        $awbNo = array_map('trim', explode("\n", $req->awbs));
        if ($req->code != 'Motikismat@12345') {
            return redirect()->back()->with('error_message', 'Code is invalid');
        }
        if ($req->has('awbs')) {
            $founds = $notFounds = array();
            $markedLost = array();
            $alreadyLost = array();
            foreach ($awbNo as $awb) {
                $lost = Consignment::where('awb', $awb)->get();
                $awbFound = Consignment::whereNotIn('current_status', ['Lost'])->where('awb', $awb)->get();
                if (!$lost->isEmpty()) {
                    if (!$awbFound->isEmpty()) {
                        Consignment::where('id', $awbFound[0]->id)->update(array('last_updated_on' => Carbon::today()->toDateString(), 'last_updated_by' => 'Master-User', 'current_status' => 'Lost', 'remarks' => 'Shipment Lost'));

                        $cons = new ConsignmentUpdate;
                        $cons->consignment_id = $awbFound[0]->id;
                        $cons->last_updated_on = Carbon::today()->toDateString();
                        $cons->location = "New Delhi";
                        $cons->last_updated_by = "Master-User";
                        $cons->current_status = "Lost";
                        $cons->remarks = "Shipment Lost";
                        $cons->save();

                        $con = Consignment::find($awbFound[0]->id);

                        if (strtolower(trim($awbFound[0]->customer_name)) == "1mghs" || strtolower(trim($awbFound[0]->customer_name)) == "prpl" || strtolower(trim($awbFound[0]->customer_name)) == "shcs" || strtolower(trim($awbFound[0]->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $con->awb,
                                'current_status' => $con->current_status,
                                'remarks' => $con->remarks,
                                'customer_name' => $con->customer_name,
                                'updatedBy' => 'Master-User',
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  'New Delhi',
                                'to_location' => '',
                            ];
                        }
                        $markedLost[] = $awb;
                    } else {
                        $alreadyLost[] = $awb;
                    }
                } else {
                    $notFounds[] = $awb;
                }
            }
            if (isset($pushToClientData)) {
                $rawdata = json_encode($pushToClientData);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata,
                    'updated_by' => 'Master-User'
                ]);
            }

            Session::flash('message',  ['lost_marked' => implode(" ", $markedLost),  'not_found' => implode(" ", $notFounds), 'already_marked' => implode(" ", $alreadyLost)]);
            return Redirect::action('MarkLost@View');
        } else {
            return redirect()->back()->with('error_message', 'No AWB Found');
        }
    }
    
    public function markRto(Request $req)
    {

        $awbNo = array_map('trim', explode("\n", $req->awbs));
        if ($req->code != 'Motikismat@12345') {
            return redirect()->back()->with('error_message', 'Code is invalid');
        }
        if ($req->has('awbs')) {
            $founds = $notFounds = array();
            $markedLost = array();
            $alreadyLost = array();
            foreach ($awbNo as $awb) {
                $lost = Consignment::where('awb', $awb)->get();
                $awbFound = Consignment::whereNotIn('current_status', ['Process to be RTO', 'Out for Delivery'])->where('awb', $awb)->get();
                if (!$lost->isEmpty()) {
                    if (!$awbFound->isEmpty()) {
                        Consignment::where('id', $awbFound[0]->id)->update(array('last_updated_on' => Carbon::today()->toDateString(), 'last_updated_by' => 'Master-User', 'current_status' => 'Process to be RTO', 'prev_status' => 'Undelivered', 'remarks' => $req->remarks, 'rto_date' => Carbon::now()->toDateTimeString()));

                        $con = Consignment::find($awbFound[0]->id);
                        $cons = new ConsignmentUpdate;
                        $cons->consignment_id = $awbFound[0]->id;
                        $cons->last_updated_on = Carbon::today()->toDateString();
                        $cons->location = "New Delhi";
                        $cons->last_updated_by = "Master-User";
                        $cons->current_status = "Process to be RTO";
                        $cons->remarks = $req->remarks;
                        $cons->save();


                        if (strtolower(trim($awbFound[0]->customer_name)) == "1mghs" || strtolower(trim($awbFound[0]->customer_name)) == "prpl" || strtolower(trim($awbFound[0]->customer_name)) == "shcs" || strtolower(trim($awbFound[0]->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $con->awb,
                                'current_status' => $con->current_status,
                                'remarks' => $req->remarks,
                                'customer_name' => $con->customer_name,
                                'updatedBy' => 'Master-User',
                                'updatedAt' => \Carbon\Carbon::now()->toDateTimeString(),
                                'location'  =>  'New Delhi',
                                'to_location' => '',
                            ];
                        }
                        $markedLost[] = $awb;
                    } else {
                        $alreadyLost[] = $awb;
                    }
                } else {
                    $notFounds[] = $awb;
                }
            }
            if (isset($pushToClientData)) {
                $rawdata = json_encode($pushToClientData);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata,
                    'updated_by' => 'Master-User'
                ]);
            }

            Session::flash('message',  ['rto_marked' => implode(" ", $markedLost),  'not_found' => implode(" ", $notFounds), 'already_marked' => implode(" ", $alreadyLost)]);
            return Redirect::action('MarkLost@Rtoview');
        } else {
            return redirect()->back()->with('error_message', 'No AWB Found');
        }
    }
    
     public function MarkDeliveredToUndelivered(Request $req)
    {
        $awbNo = array_map('trim', explode("\n", $req->awbs));
        if ($req->code != 'Motikismat@12345') {
            return redirect()->back()->with('error_message', 'Code is invalid');
        }
        if ($req->has('awbs')) {
            $founds = $notFounds = array();
            $markedLost = array();
            $alreadyLost = array();
            foreach ($awbNo as $awb) {
                $lost = Consignment::where('awb', $awb)->get();
                $awbFound = Consignment::where('current_status', 'Delivered')->where('awb', $awb)->get();
                if (!$lost->isEmpty()) {
                    if (!$awbFound->isEmpty()) {

                        $udReason = $awbFound[0]->undelivered_reason . '  ' . $req->remarks;

                        DB::table('consignments')->where('id', $awbFound[0]->id)->update(['last_updated_by' => 'Master-User', 'current_status' => 'Undelivered', 'prev_status' => 'Out for Delivery', 'remarks' => $req->remarks, 're_attempt' => '1', 'undelivered_reason' => $udReason]);

                        $con = Consignment::find($awbFound[0]->id);

                        $cons = new ConsignmentUpdate;
                        $cons->consignment_id = $awbFound[0]->id;
                        $cons->last_updated_on = $con->last_updated_on;
                        $cons->location = "New Delhi";
                        $cons->last_updated_by = "Master-User";
                        $cons->current_status = "Undelivered";
                        $cons->remarks = $req->remarks;
                        $cons->created_at = $con->updated_at->addSeconds(5);
                        $cons->updated_at = $con->updated_at->addSeconds(5);
                        $cons->save();


                        if (strtolower(trim($awbFound[0]->customer_name)) == "1mghs" || strtolower(trim($awbFound[0]->customer_name)) == "prpl" || strtolower(trim($awbFound[0]->customer_name)) == "shcs" || strtolower(trim($awbFound[0]->customer_name)) == "nyka") {
                            $pushToClientData[] = [
                                'awb' => $con->awb,
                                'current_status' => $con->current_status,
                                'remarks' => $req->remarks,
                                'customer_name' => $con->customer_name,
                                'updatedBy' => 'Master-User',
                                'updatedAt' => $con->updated_at,
                                'location'  =>  'New Delhi',
                                'to_location' => '',
                            ];
                        }
                        $markedLost[] = $awb;
                    } else {
                        $alreadyLost[] = $awb;
                    }
                } else {
                    $notFounds[] = $awb;
                }
            }
            if (isset($pushToClientData)) {
                $rawdata = json_encode($pushToClientData);
                DB::table('client_api_scheduler')->insert([
                    'raw_data' => $rawdata,
                    'updated_by' => 'Master-User'
                ]);
            }

            Session::flash('message',  ['rto_marked' => implode(" ", $markedLost),  'not_found' => implode(" ", $notFounds), 'already_marked' => implode(" ", $alreadyLost)]);
            return Redirect::action('MarkLost@deliveredToUndeliveredView');
        } else {
            return redirect()->back()->with('error_message', 'No AWB Found');
        }
    }
    
}
