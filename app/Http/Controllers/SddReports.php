<?php

namespace App\Http\Controllers;

use App\Drs;
use Carbon\Carbon;
use App\Consignment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class SddReports extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }
    
    public function index()
    {
        ini_set('memory_limit', '-1');

        $from_date = \Carbon\Carbon::now()->subDays(1)->toDateString();
        $from_datetime =  $from_date . ' 10:00:00';
        $to_date = \Carbon\Carbon::now()->toDateString();
        $to_datetime =  $to_date . ' 07:00:00';
        //die("farazk");
        //DB::enableQueryLog();
        
        $nddBranch = array('Lucknow');
        
        $unique_branches = Consignment::distinct('branch')->where('customer_name', 'NYKA')->whereNotIn('branch', $nddBranch)->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['branch']);
        //dd(DB::getQueryLog());
        $total_nykaa_shipments = 0;
        $overall_ofds = $overall_delivered = $overall_undelivered = 0;

        foreach ($unique_branches as $branch) {

            $total_cons = Consignment::where('branch', $branch->branch)->where('customer_name', 'Nyka')->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

            $total_drs = Consignment::distinct('drs_id')->where('branch', $branch->branch)->where('customer_name', 'Nyka')->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['drs_id']);

            $total_nykaa_shipments = $total_nykaa_shipments + $total_cons;
            $total_ofd = $total_delivered = $total_undelivered = 0;
            $rider_details = array();
            foreach ($total_drs as $drs) {

                $rider = DRS::where('id', $drs['drs_id'])->first();
                $rider_name = ucwords(strtolower(trim($rider->delivery_boy)));
                $rider_mobile = trim($rider->mobile);
                $ofds = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.outScanbranch'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $delivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.deliveryStatus1'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $undelivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.deliveryStatus3'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $total_ofd = $total_ofd + $ofds;
                $total_delivered = $total_delivered + $delivered;
                $total_undelivered = $total_undelivered + $undelivered;
                $rider_details[] = [
                    'rider_name' => $rider_name,
                    'rider_mobile' => $rider_mobile,
                    'ofds' => $ofds,
                    'delivered' => $delivered,
                    'undelivered' => $undelivered,
                ];
                $overall_ofds = $overall_ofds + $ofds;
                $overall_delivered = $overall_delivered + $delivered;
                $overall_undelivered = $overall_undelivered + $undelivered;
            } // foreach ($total_drs as $drs) ends

            $branch_details[] = [
                'branch_name' => $branch->branch,
                'total_drs' => count($total_drs),
                'total_cons' => $total_cons,
                'total_ofds' => $total_ofd,
                'total_delivered' => $total_delivered,
                'total_undelivered' => $total_undelivered,
                'rider_details' => $rider_details,
                'others' => $total_cons - ($total_ofd + $total_delivered + $total_undelivered),
            ];
        } // foreach ($unique_branches as $branch) ends

        if (isset($branch_details)) {
            $branch_details = $branch_details;
        } else {
            $branch_details = array();
        }
        $data["overall_ofds"] = $overall_ofds;
        $data["overall_delivered"] = $overall_delivered;
        $data["overall_undelivered"] = $overall_undelivered;
        $overall_count = $total_nykaa_shipments;
        $data["email"] = "namit.kumar@asnmcare.com";
        $title = "Nykaa SDD-Report - Internal";

        return view('sdd-report.index', compact('branch_details', 'overall_ofds', 'overall_delivered', 'overall_undelivered', 'overall_count', 'title'));
    }
    public function gsSdd()
    {
        ini_set('memory_limit', '-1');
        $today = Carbon::today()->toDateString();
        $from_date = \Carbon\Carbon::now()->subDays(1)->toDateString();
        $from_datetime =  $from_date . ' 10:00:00';
        $to_date = \Carbon\Carbon::now()->toDateString();
        $to_datetime =  $to_date . ' 11:50:00';

        $unique_branches = Consignment::distinct('branch')->where('customer_name', 'GRWSLE')->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['branch']);

        $total_nykaa_shipments = 0;
        $overall_ofds = $overall_delivered = $overall_undelivered = 0;
        foreach ($unique_branches as $branch) {

            //DB::enableQueryLog();
            $total_cons = Consignment::where('branch', $branch->branch)->where('customer_name', 'GRWSLE')->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

            $total_drs = Consignment::distinct('drs_id')->where('branch', $branch->branch)->where('customer_name', 'GRWSLE')->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['drs_id']);

            $total_nykaa_shipments = $total_nykaa_shipments + $total_cons;
            $total_ofd = $total_delivered = $total_undelivered = 0;
            $rider_details = array();
            foreach ($total_drs as $drs) {

                $rider = DRS::where('id', $drs['drs_id'])->first();
                $rider_name = ucwords(strtolower(trim($rider->delivery_boy)));
                $rider_mobile = trim($rider->mobile);
                $ofds = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'GRWSLE')->where('current_status', \Config::get('constants.outScanbranch'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $delivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'GRWSLE')->where('current_status', \Config::get('constants.deliveryStatus1'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $undelivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'GRWSLE')->where('current_status', \Config::get('constants.deliveryStatus3'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $total_ofd = $total_ofd + $ofds;
                $total_delivered = $total_delivered + $delivered;
                $total_undelivered = $total_undelivered + $undelivered;
                $rider_details[] = [
                    'rider_name' => $rider_name,
                    'rider_mobile' => $rider_mobile,
                    'ofds' => $ofds,
                    'delivered' => $delivered,
                    'undelivered' => $undelivered,
                ];

                $overall_ofds = $overall_ofds + $ofds;
                $overall_delivered = $overall_delivered + $delivered;
                $overall_undelivered = $overall_undelivered + $undelivered;
            }


            $branch_details[] = [
                'branch_name' => $branch->branch,
                'total_drs' => count($total_drs),
                'total_cons' => $total_cons,
                'total_ofds' => $total_ofd,
                'total_delivered' => $total_delivered,
                'total_undelivered' => $total_undelivered,
                'rider_details' => $rider_details,
                'others' => $total_cons - ($total_ofd + $total_delivered + $total_undelivered),
            ];
        }
        if (isset($branch_details)) {
            $branch_details = $branch_details;
        } else {
            $branch_details = array();
        }
        $data["overall_ofds"] = $overall_ofds;
        $data["overall_delivered"] = $overall_delivered;
        $data["overall_undelivered"] = $overall_undelivered;
        $data["overall_count"] = $total_nykaa_shipments;
        $data["email"] = "namit.kumar@asnmcare.com";
        $overall_count = $total_nykaa_shipments;
        $title = "GS SDD-Report - Internal";
        
        return view('sdd-report.index', compact('branch_details', 'overall_ofds', 'overall_delivered', 'overall_undelivered', 'overall_count', 'title'));
    }
    public function nddNykaa()
    {
        $from_date = \Carbon\Carbon::now()->subDays(1)->toDateString();
        $from_datetime =  $from_date . ' 00:00:00';
        $to_date = \Carbon\Carbon::now()->toDateString();
        $to_datetime =  $to_date . ' 00:00:00';
        
        // die($from_datetime);
        // echo $from_datetime;
        // echo $to_datetime;
        //DB::enableQueryLog();
        $nddBranch = array('Lucknow');
        $unique_branches = Consignment::distinct('branch')->where('customer_name', 'NYKA')->whereIn('branch',$nddBranch)->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['branch']);
        //dd(DB::getQueryLog());
        $total_nykaa_shipments = 0;
        $overall_ofds = $overall_delivered = $overall_undelivered = 0;

        foreach ($unique_branches as $branch) {

            $total_cons = Consignment::where('branch', $branch->branch)->where('customer_name', 'Nyka')->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

            $total_drs = Consignment::distinct('drs_id')->where('branch', $branch->branch)->where('customer_name', 'Nyka')->whereIn('current_status', [\Config::get('constants.outScanbranch'), \Config::get('constants.deliveryStatus1'), \Config::get('constants.deliveryStatus2'), \Config::get('constants.deliveryStatus3')])->whereBetween('inscan_date', [$from_datetime, $to_datetime])->get(['drs_id']);

            $total_nykaa_shipments = $total_nykaa_shipments + $total_cons;
            $total_ofd = $total_delivered = $total_undelivered = 0;
            $rider_details = array();
            foreach ($total_drs as $drs) {

                $rider = DRS::where('id', $drs['drs_id'])->first();
                $rider_name = ucwords(strtolower(trim($rider->delivery_boy)));
                $rider_mobile = trim($rider->mobile);
                $ofds = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.outScanbranch'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $delivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.deliveryStatus1'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $undelivered = Consignment::where('drs_id', $drs['drs_id'])->where('customer_name', 'Nyka')->where('current_status', \Config::get('constants.deliveryStatus3'))->whereBetween('inscan_date', [$from_datetime, $to_datetime])->count();

                $total_ofd = $total_ofd + $ofds;
                $total_delivered = $total_delivered + $delivered;
                $total_undelivered = $total_undelivered + $undelivered;
                $rider_details[] = [
                    'rider_name' => $rider_name,
                    'rider_mobile' => $rider_mobile,
                    'ofds' => $ofds,
                    'delivered' => $delivered,
                    'undelivered' => $undelivered,
                ];
                $overall_ofds = $overall_ofds + $ofds;
                $overall_delivered = $overall_delivered + $delivered;
                $overall_undelivered = $overall_undelivered + $undelivered;
            } // foreach ($total_drs as $drs) ends

            $branch_details[] = [
                'branch_name' => $branch->branch,
                'total_drs' => count($total_drs),
                'total_cons' => $total_cons,
                'total_ofds' => $total_ofd,
                'total_delivered' => $total_delivered,
                'total_undelivered' => $total_undelivered,
                'rider_details' => $rider_details,
                'others' => $total_cons - ($total_ofd + $total_delivered + $total_undelivered),
            ];
        } // foreach ($unique_branches as $branch) ends

        if (isset($branch_details)) {
            $branch_details = $branch_details;
        } else {
            $branch_details = array();
        }
        $data["overall_ofds"] = $overall_ofds;
        $data["overall_delivered"] = $overall_delivered;
        $data["overall_undelivered"] = $overall_undelivered;
        $overall_count = $total_nykaa_shipments;
        $data["email"] = "ujwall@asnmcare.com";
        $title = "Nykaa NDD-Report - Internal";
    
        // echo "<pre>"; print_r($data);die;
        
        return view('sdd-report.index', compact('branch_details', 'overall_ofds', 'overall_delivered', 'overall_undelivered', 'overall_count', 'title'));
        
    }
}
