<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class PerformanceChartController extends Controller
{

    public function index()
    {
        $delivered = DB::table('consignments')->select('updated_at')->where('current_status', 'Delivered')->where('updated_at', '>', Carbon::now()->subDays(30)->endOfDay())->orderBy('updated_at', 'ASC')->get();
        $pickup = DB::table('consignments')->select('inscan_date')->where('inscan_date', '>', Carbon::now()->subDays(30)->endOfDay())->orderBy('inscan_date', 'ASC')->get();

        foreach ($pickup as $key => $data) {
            $data->inscan_date = Carbon::parse($data->inscan_date)->format('M d');
        }
        $pickup = json_decode($pickup, true);
        $wholePickup = array_count_values(array_column($pickup, 'inscan_date'));





        $dataPoints = array();
        foreach ($delivered as $key => $data) {
            $data->updated_at = Carbon::parse($data->updated_at)->format('M d');
        }
        $delivered = json_decode($delivered, true);
        $wholeDelivery = array_count_values(array_column($delivered, 'updated_at'));

        foreach ($wholeDelivery as $key => $delivery) {
            $dataPoints[] = [$key, $delivery, $wholePickup[$key]];
        }

        $todayDelivery = DB::table('consignments')->select('current_status', 'awb', 'branch')->whereIn('current_status', array('Delivered', 'Undelivered', 'Out for Delivery'))->whereDate('updated_at', Carbon::now()->toDateString())->get();
        $ofd = 0;
        $delivered = 0;
        $undelivered = 0;

        $branchDelivery = array();

        foreach ($todayDelivery as $toData) {
            if ($toData->current_status == 'Out for Delivery') {
                $ofd = $ofd + 1;
            } elseif ($toData->current_status == 'Delivered') {
                $delivered = $delivered + 1;
            } elseif ($toData->current_status == 'Undelivered') {
                $undelivered = $undelivered + 1;
            }
        }

        $total = $delivered + $undelivered + $ofd;


        if ($total !== 0) {
            $deliveryPercent = $delivered /  $total * 100;
            $undeliveredPercent = $undelivered / $total * 100;
        } else {
            $deliveryPercent = 0;
            $undeliveredPercent = 0;
        }


        $deliveryPercent = round($deliveryPercent);
        $undeliveredPercent = round($undeliveredPercent);

        $branches = array('Agra', 'Allahabad', 'Chandigarh', 'Faridabad', 'Geeta Colony', 'Ghaziabad-CH', 'Gurgaon-ASTC', 'Indore-2', 'Kalka-CL', 'Kanpur', 'LKO-Aliganj', 'Lucknow', 'Nagpur', 'Neb-Sarai', 'Noida-51-DVS', 'Noida-HKS', 'Patel Nagar', 'Peeragadi-SSE', 'Pune1', 'Rithala-SSE', 'Roop-Nagar-SSE', 'Sevapark');
        
        $todaysBranchWisePerformance =  array();
        $todaysBranchWisePerformance[] = ['Branches', 'OFD', 'Delivered', 'Undelivered'];
        
        foreach ($branches as $branch) {
            $deliveredToday = DB::table('consignments')->select('id')->whereDate('updated_at', Carbon::now()->toDateString())->where('branch', $branch)->where('current_status', 'Delivered')->count();
            $undeliveredToday = DB::table('consignments')->select('id')->whereDate('updated_at', Carbon::now()->toDateString())->where('branch', $branch)->where('current_status', 'Undelivered')->count();
            $ofdToday = DB::table('consignments')->select('id')->whereDate('updated_at', Carbon::now()->toDateString())->where('branch', $branch)->where('current_status', 'Out for Delivery')->count();
            $myBranch = "";
            switch ($branch) {
                case 'Agra':
                    $myBranch = "AGR";
                    break;
                case 'Allahabad':
                    $myBranch = "ALD";
                    break;
                case 'Chandigarh':
                    $myBranch = "CHD";
                    break;
                case 'Faridabad':
                    $myBranch = "FBD";
                    break;
                case 'Geeta Colony':
                    $myBranch = "GTC";
                    break;
                case 'Ghaziabad-CH':
                    $myBranch = "GHD";
                    break;
                case 'Gurgaon-ASTC':
                    $myBranch = "GGN";
                    break;
                case 'Indore':
                    $myBranch = "IDR";
                    break;
                case 'Kalka-CL':
                    $myBranch = "KLC";
                    break;
                case 'Kanpur':
                    $myBranch = "KNU";
                    break;
                case 'LKO-Aliganj':
                    $myBranch = "LKO-A";
                    break;
                case 'Lucknow':
                    $myBranch = "LKO";
                    break;
                case 'Nagpur':
                    $myBranch = "NGP";
                    break;
                case 'Neb-Sarai':
                    $myBranch = "NEB";
                    break;
                case 'Noida-51-DVS':
                    $myBranch = "N51";
                    break;
                case 'Noida-HKS':
                    $myBranch = "NHS";
                    break;
                case 'Patel Nagar':
                    $myBranch = "PTG";
                    break;
                case 'Peeragadi-SSE':
                    $myBranch = "PES";
                    break;
                case 'Pune1':
                    $myBranch = "PUN";
                    break;
                case 'Rithala-SSE':
                    $myBranch = "RTS";
                    break;
                case 'Roop-Nagar-SSE':
                    $myBranch = "RNS";
                    break;
                case 'Sevapark':
                    $myBranch = "SEP";
                    break;
                default:
                    $myBranch = $branch;
                    break;
            }
            $todaysBranchWisePerformance[] = [$myBranch, $ofdToday, $deliveredToday, $undeliveredToday];
        }

        return view('performance.index', compact('dataPoints', 'deliveryPercent', 'undeliveredPercent', 'todaysBranchWisePerformance'));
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




    public function getThisMonthDates()
    {
        for ($i = 1; $i <=  date('t'); $i++) {
            $dates[] = date('Y') . "-" . date('m') . "-" . str_pad($i, 2, '0', STR_PAD_LEFT);
        }
        return $dates;
    }
}
