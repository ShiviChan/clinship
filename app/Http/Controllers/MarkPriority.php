<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use DB;
use Carbon\Carbon;
use Auth;
use App\Consignment;
use Session;
use Redirect;

class MarkPriority extends Controller
{

    public function loadPriorityView()
    {

        $branchs = DB::table('users')->select('branch')->where('user_type', 4)->where('is_searchable', 1)->get();

        // echo "<pre>";
        // print_r($branchs);
        // echo "</pre>";
        // die;

        $priorityPackets = Consignment::select('awb', 'current_status', 'drs_id', 'drs_code', 'is_priority', 'branch')
            ->has('drs', '>=', 1)->with('drs')->where('is_priority', 1)->whereDate('updated_at', Carbon::today())->get();


        return view('status/priority', ['consignments' => $priorityPackets], ['branchs' => $branchs])->with('sBranch', '');
    }

    public function markPriority(Request $req)
    {

        $awbNo = array_map('trim', explode("\n", $req->w3review));
        if ($req->has('w3review')) {
            $founds = $notFounds = array();
            $foundswithP = array();
            $notOfd = array();
            foreach ($awbNo as $awb) {
                $results = DB::table('consignments')->where('awb', $awb)->get();
                $checkOfd = DB::table('consignments')->where('awb', $awb)->where('current_status', 'Out for Delivery')->get();
                $quearyP = DB::table('consignments')->where('awb', $awb)->where('is_priority', 1)->get();

                if (count($quearyP) == 1) {
                    $foundswithP[] = $awb;
                }

                if (count($results) == 0) {
                    $notFounds[] = $awb;
                } else {
                    if (count($checkOfd) == 0) {
                        $notOfd[] = $awb;
                    } else {

                        $update = DB::table('consignments')->where('awb', $awb)->update(array('is_priority' => 1));
                        if (!empty($update)) {
                            $founds[] = $awb;
                        }
                    }
                }
            }

            Session::flash('message',  ['priority_marked' => implode(" ", $founds),  'not_found' => implode(" ", $notFounds), 'not_ofd' => implode(" ", $notOfd), 'already_marked' => implode(" ", $foundswithP)]);
            return Redirect::action('MarkPriority@loadPriorityView');
        } else {

            return redirect()->back()->with('error_message', 'No AWB Found');
        }
    }

    public function removePriority(Request $req)
    {

        $awbNo = array_map('trim', explode("\n", $req->w3review));
        if ($req->has('w3review')) {
            $founds = $notFounds = array();
            $foundswithP = array();
            $notOfd = array();
            foreach ($awbNo as $awb) {

                $results = DB::table('consignments')->where('awb', $awb)->get();
                $checkOfd = DB::table('consignments')->where('awb', $awb)->where('current_status', 'Out for Delivery')->get();
                $quearyP = DB::table('consignments')->where('awb', $awb)->where('is_priority', 0)->get();

                if (count($quearyP) == 1) {
                    $foundswithP[] = $awb;
                }

                if (count($results) == 0) {
                    $notFounds[] = $awb;
                } else {

                    if (count($checkOfd) == 0) {
                        $notOfd[] = $awb;
                    } else {
                        $update = DB::table('consignments')->where('awb', $awb)->update(array('is_priority' => 0));
                        if (!empty($update)) {
                            $founds[] = $awb;
                        }
                    }
                }
            }

            // return redirect()->back()->with('success_message', 'Not Found '.implode(" ",$notFounds).'Priority Marked'.implode(" ",$founds));

            Session::flash('message_remove',  ['priority_marked' => implode(" ", $founds),  'not_found' => implode(" ", $notFounds), 'not_ofd' => implode(" ", $notOfd), 'already_marked' => implode(" ", $foundswithP)]);
            return Redirect::action('MarkPriority@loadPriorityView');
        } else {

            return redirect()->back()->with('error_message', 'No AWB Found');
        }
    }

    public function filterPriority(Request $req)
    {

        $selectedBranch = $req->branch;

        $branchs = DB::table('users')->select('branch')->where('user_type', 4)->where('is_searchable', 1)->get();

        if ($selectedBranch == 'All') {
            $priorityPackets = Consignment::select('awb', 'current_status', 'drs_id', 'drs_code', 'is_priority', 'branch')
                ->has('drs', '>=', 1)->with('drs')->where('is_priority', 1)->whereDate('updated_at', Carbon::today())->get();
            return view('status/priority', ['consignments' => $priorityPackets], ['branchs' => $branchs])->with('sBranch', $selectedBranch);
        } else {
            $priorityPackets = Consignment::select('awb', 'current_status', 'drs_id', 'drs_code', 'is_priority', 'branch')
                ->where('branch', $selectedBranch)->has('drs', '>=', 1)->with('drs')->where('is_priority', 1)->whereDate('updated_at', Carbon::today())->get();
            return view('status/priority', ['consignments' => $priorityPackets], ['branchs' => $branchs])->with('sBranch', $selectedBranch);
        }
    }
}
