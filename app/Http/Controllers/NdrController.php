<?php

namespace App\Http\Controllers;

use File;
use Excel;
use App\Ndr;
use Session;
use Carbon\Carbon;
use App\Consignment;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Input;

use function GuzzleHttp\Promise\all;

class NdrController extends Controller
{

    public function index()
    {

        return view('ndr.index');
    }

    public function create()
    {
        $file = public_path() . "/Sample/Ndr_Sample_File.xlsx";
        return response()->download($file);
    }

    public function store(Request $request)
    {
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '512M');

        $this->validate($request, array(
            'import_file'      => 'required'
        ));

        if ($request->hasFile('import_file')) {
            $extension = File::extension($request->import_file->getClientOriginalName());
            if ($extension == "xlsx" || $extension == "xls" || $extension == "csv") {

                $path = $request->import_file->getRealPath();
                $data = Excel::load($path, function ($reader) {
                })->get();

                if (!empty($data) && $data->count()) {

                    foreach ($data as $key => $value) {
                        $consignments = Consignment::where('awb', $value->awb)->first();
                        $branch = '';
                        if (!empty($consignments)) {
                            $branch = $consignments->branch;
                        } else {
                            $branch = '';
                        }

                        $insert[] = [
                            'awb' => $value->awb,
                            'order_no' => $value->order_no,
                            'branch' => $branch,
                            'ndr_instruction' => $value->ndr_instruction,
                            'ndr_recevied_at' => $value->ndr_recevied_at,
                            'remarks' => $value->remarks,
                            'customer_name' => $value->customer_name,
                            'mobile' => $value->mobile,
                            'address' => $value->address,
                            'next_attempt_date' => $value->next_attempt_date,
                            'customers_interaction' => $value->customers_interaction,
                            'delivery_attempts' => $value->delivery_attempts,
                            'pickup_date' => $value->pickup_date,
                            'created_at' => Carbon::now()->toDateTimeString(),
                            'updated_at' => Carbon::now()->toDateTimeString(),
                        ];
                    }

                    if (!empty($insert)) {
                        $insertData = DB::table('ndrs')->insert($insert);
                        if ($insertData) {
                            Session::flash('success_message', 'Your Data has successfully imported');
                            return back();
                        } else {
                            Session::flash('error_message', 'Error inserting the data..');
                            return back();
                        }
                    }
                } else {
                    Session::flash('error_message', 'Kindly check your file.');
                    return back();
                }
            } else {
                Session::flash('error_message', 'File is a ' . $extension . ' file.!! Please upload a valid xls/csv file..!!');
                return back();
            }
        } else {
            Session::flash('error_message', 'File not found.');
            return back();
        }
    }
    public function get_ndr(Request $request)
    {

        if (Input::get('date_from')) {
            $date_from = Input::get('date_from');
        } else {
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('date_to')) {
            $date_to = Input::get('date_to');
        } else {
            $date_to = \Carbon\Carbon::today()->toDateString();
        }
        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();

        $consignments = Ndr::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to)->paginate(10);
        return view('ndr.ndr_show', compact('consignments'));
    }

    public function show_tracking_ndr(Request $request)
    {

        $awbs = preg_split('/[\n\r]+/', $request->trackingdata);
        $consignments = Ndr::whereIn('awb', $awbs)->get();
        return view('ndr.show_tracking_ndr', compact('consignments'));
    }

    public function exportExcel(Request $request)
    {

        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '1536M');


        if (Input::get('date_from')) {
            $date_from = Input::get('date_from');
        } else {
            $date_from = \Carbon\Carbon::today()->toDateString();
        }

        if (Input::get('date_to')) {
            $date_to = Input::get('date_to');
        } else {
            $date_to = \Carbon\Carbon::today()->toDateString();
        }
        $MyDateCarbon = \Carbon\Carbon::parse($date_to);
        $date_to = $MyDateCarbon->addDays(1)->toDateString();

        $columns = [
            'awb',
            'order_no',
            'branch',
            'ndr_instruction',
            'ndr_recevied_at',
            'remarks',
            'customer_name',
            'mobile',
            'address',
            'next_attempt_date',
            'customers_interaction',
            'delivery_attempts',
            'pickup_date',
            'created_at',
            'updated_at',
        ];
        $results = Ndr::whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to)->orderBy('created_at', 'desc');
        $data = $results->get($columns)->toArray();

        return Excel::create('consignments_data', function ($excel) use ($data) {
            $excel->sheet('data', function ($sheet) use ($data) {

                $sheet->fromArray($data, null, 'A1', false, false);
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Branch',
                    'Ndr Instruction',
                    'Ndr Recevied At',
                    'remarks',
                    'customer_name',
                    'mobile',
                    'address',
                    'next_attempt_date',
                    'customers_interaction',
                    'delivery_attempts',
                    'pickup_date',
                    'created_at',
                    'updated_at'
                ));
            });
        })->download('csv');
    }

    public function exportNdrAwbExcel(Request $request)
    {

        $awbs = preg_split('/[\n\r]+/', $request->trackingdata);
        ini_set('max_execution_time', 1200);
        ini_set('memory_limit', '1536M');

        $columns = [
            'awb',
            'order_no',
            'branch',
            'ndr_instruction',
            'ndr_recevied_at',
            'remarks',
            'customer_name',
            'mobile',
            'address',
            'next_attempt_date',
            'customers_interaction',
            'delivery_attempts',
            'pickup_date',
            'created_at',
            'updated_at',
        ];
        $results = Ndr::whereIn('awb', $awbs)->orderBy('created_at', 'desc');
        $data = $results->get($columns)->toArray();

        return Excel::create('consignments_data', function ($excel) use ($data) {
            $excel->sheet('data', function ($sheet) use ($data) {

                $sheet->fromArray($data, null, 'A1', false, false);
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Branch',
                    'Ndr Instruction',
                    'ndr_recevied_at',
                    'remarks',
                    'customer_name',
                    'mobile',
                    'address',
                    'next_attempt_date',
                    'customers_interaction',
                    'delivery_attempts',
                    'pickup_date',
                    'created_at',
                    'updated_at'
                ));
            });
        })->download('csv');
    }

    public function show($id)
    {
        $ndr = Ndr::where('id', $id)->first();
        return view('ndr.show', compact('ndr'));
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
