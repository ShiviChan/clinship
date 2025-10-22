<?php

namespace App\Http\Controllers;

use App\Driver;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class GetShipmentHistoryController extends Controller
{

    public function index()
    {

        return view('shipment_history.index');
    }

    public function create()
    {
    }

    public function store(Request $request)
    {

        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');

        $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));
        $finalArr = array();



        foreach ($trackingdata as $data) {
            $consignment = DB::table('consignments')->select('id')->where('awb', $data)->first();
            $consignment_updates = DB::table('consignment_updates')->where('consignment_id', $consignment->id)->get();
            $i = 0;
            $temp = array();
            foreach ($consignment_updates as $imp) {

                if ($i == 0) {
                    $temp[] = $data;
                    $i++;
                }
                if ($imp->current_status == 'Undelivered') {

                    $temp[] = $imp->created_at;
                    $temp[] = $imp->remarks;
                }
            }
            $finalArr[] = $temp;
        }
        $data = $finalArr;



        return Excel::create('Shipments History', function ($excel) use ($data) {
            $excel->sheet('mySheet', function ($sheet) use ($data) {
                $sheet->fromArray($data);
            });
        })->download('xlsx');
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
}
