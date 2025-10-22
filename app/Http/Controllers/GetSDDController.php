<?php

namespace App\Http\Controllers;

use App\Consignment;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use DB;

class GetSDDController extends Controller
{


    public function getSdd()
    {
        $items1 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-05'))->get()->toArray();
        $items2 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-06'))->get()->toArray();
        $items3 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-07'))->get()->toArray();
        $items4 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-08'))->get()->toArray();
        $items5 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-09'))->get()->toArray();
        $items6 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-10'))->get()->toArray();
        $items7 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-11'))->get()->toArray();
        $items8 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-12'))->get()->toArray();
        $items9 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-13'))->get()->toArray();
        $items10 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-14'))->get()->toArray();
        $items11 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-15'))->get()->toArray();
        $items12 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-16'))->get()->toArray();
        $items13 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-17'))->get()->toArray();
        $items14 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-18'))->get()->toArray();
        $items15 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-19'))->get()->toArray();
        $items16 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-20'))->get()->toArray();
        $items17 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-21'))->get()->toArray();
        $items18 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-22'))->get()->toArray();
        $items19 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-23'))->get()->toArray();
        $items20 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-24'))->get()->toArray();
        $items21 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-25'))->get()->toArray();
        $items22 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-26'))->get()->toArray();
        $items23 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-27'))->get()->toArray();
        $items24 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-28'))->get()->toArray();
        $items25 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-29'))->get()->toArray();
        $items26 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-30'))->get()->toArray();
        $items27 = DB::table('consignments')->select('awb', 'pickup_date', 'inscan_date', 'updated_at')->whereDate('inscan_date', array('2022-03-31'))->get()->toArray();

        $mainArray = array_merge($items1, $items2, $items3, $items4, $items5, $items6, $items7, $items8, $items9, $items10, $items11, $items12, $items13, $items14, $items15, $items16, $items17, $items18, $items19, $items20, $items21, $items22, $items23, $items24, $items25, $items26, $items27);

        foreach ($mainArray as $item) {
            echo "<table><tr><td>$item->awb</td><td>$item->pickup_date</td><td>$item->inscan_date</td><td>$item->updated_at</td></tr></table>";
        }
    }
}
