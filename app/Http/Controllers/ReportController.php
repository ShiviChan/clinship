<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Drs;
use App\User;
use Auth;
use Illuminate\Support\Facades\Input;
use DB;
use Excel;
use Mail;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function DrsClosureList(Request $request)
    {
        //$date = \Carbon\Carbon::today()->toDateString();
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');

        if (Input::get('date')) {
            $date = Input::get('date');
        } else {
            $date = \Carbon\Carbon::today()->toDateString();
        }

        $branches = User::select('username', 'branch')->where('user_type', '4')->where('is_searchable', '1')->orderBy('username', 'asc')->get();

        $results = Drs::whereDate('updated_at', $date)->has('drs_consignments', '>=', 1)->withCount([
            'drs_consignments AS cod_cash_sum' => function ($query) {
                $query->select(DB::raw("SUM(collectable_value) as codcashsum"))->where('current_status', \Config::get('constants.deliveryStatus1'))->where('payment_mode', 'like', 'COD')->where('cod_payment_mode', 'like', 'Cash');
            }
        ])->withCount([
            'drs_consignments AS cod_digital_sum' => function ($query) {
                $query->select(DB::raw("SUM(collectable_value) as codigitalsum"))->where('current_status', \Config::get('constants.deliveryStatus1'))->where('payment_mode', 'like', 'COD')->whereIn('cod_payment_mode', ['UPI', 'QR']);
            }
        ])->orderBy('updated_at', 'DESC');

        //echo "<pre>";print_r($results->toArray());die;
        if ($request->has('branch'))
            $results = $results->where('created_by', $request->input('branch'))->orderBy('updated_at', 'desc');


        $drs = $results->get();

        //echo "<pre>";print_r($drs->toArray());die;

        //dd(DB::getQueryLog());

        /*foreach ($results->sortBy('created_by') as $value) {
             echo "<pre>";print_r($value);die;
         }*/

        return view('drs.drsClosureList', compact('drs', 'branches'));
    }
    // New Code By Shivam
    // Daily Report Notification
    public function dailyreport($id)
    {
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        $executionStartTime = microtime(true);
        // echo $id;die;

        $date = \Carbon\Carbon::today()->toDateString();
        $varificationtime = \Carbon\Carbon::now();

        $dailyreport = \DB::table('dailyreport')
            ->select('report')
            ->where('id', $id)
            ->get();

        $jsonval = json_decode($dailyreport[0]->report, true);
        // echo "<pre>";print_r($jsonval);
        // $rto_array[] = array('AWB', 'Branch', 'Current Status');

        Excel::create('Daily Report', function ($excel) use ($jsonval) {
            $excel->setTitle('Daily Report');
            $excel->sheet('Daily Report', function ($sheet) use ($jsonval) {
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Branch Name',
                    'Current Status',

                ));
                $sheet->fromArray($jsonval, null, 'A2', false, false);
            });
        })->download('xlsx');
    }


    // New Code By Shivam
    // Conversion Percentage Notification
    public function conversionreport(Request $request)
    {
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        $executionStartTime = microtime(true);

        $date = \Carbon\Carbon::today()->toDateString();
        // $varificationtime = \Carbon\Carbon::now();

        $id = \DB::table('dailyreport')
            ->select('id')
            ->whereDate('created_at', '>=', \Carbon\Carbon::today())
            ->orderBy('created_at')
            ->first();


        $dailyreport = \DB::table('dailyreport')
            ->select('report')
            ->where('id', $id->id)
            ->get();

        $jsonval = json_decode($dailyreport[0]->report, true);

        $yesterdaydata = (array) null;
        foreach ($jsonval as $data) {
            if ($data['current_status'] != "Process to be RTO") {
                $yesterdaydata[] = $data;
            }
        }

        $recievetoday = DB::table('consignments')
            ->select('awb', 'branch', 'current_status')
            ->where('shipment_received_at_branch_date', $date)
            ->whereIn('branch', function ($query) {
                $query->select('branch')
                    ->distinct()
                    ->from('users')
                    ->where('is_searchable', '1')
                    ->where('user_type', 4);
            })
            ->get()
            ->toArray();
        $rtarray = json_decode(json_encode($recievetoday), true);
        $all_data = array_merge($yesterdaydata, $rtarray);
        // echo "<pre>"; print_r($jsonval);die;
        Excel::create('ConversionReport', function ($excel) use ($all_data) {
            $excel->setTitle('ConversionReport');
            $excel->sheet('ConversionReport', function ($sheet) use ($all_data) {
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Branch Name',
                    'Current Status',

                ));
                $sheet->fromArray($all_data, null, 'A2', false, false);
            });
        })->store('xlsx', public_path('storage/exports'));
        $to = 'shivam@asnmcare.com';

        // Sender 
        $from = 'it@asnmcare.com';
        $fromName = 'Shivam';

        // Email subject 
        $subject = 'PHP Email with Attachment by Shivam';

        // Attachment file 
        $file = public_path('storage/exports/ConversionReport.xlsx');

        // Email body content 
        $htmlContent = ' 
    <h3>PHP Email with Attachment by Shivam</h3> 
    <p>This email is sent from the PHP script with attachment.</p> 
';

        // Header for sender info 
        $headers = "From: $fromName" . " <" . $from . ">";

        // Boundary  
        $semi_rand = md5(time());
        $mime_boundary = "==Multipart_Boundary_x{$semi_rand}x";

        // Headers for attachment  
        $headers .= "\nMIME-Version: 1.0\n" . "Content-Type: multipart/mixed;\n" . " boundary=\"{$mime_boundary}\"";

        // Multipart boundary  
        $message = "--{$mime_boundary}\n" . "Content-Type: text/html; charset=\"UTF-8\"\n" .
            "Content-Transfer-Encoding: 7bit\n\n" . $htmlContent . "\n\n";

        // Preparing attachment 
        if (!empty($file) > 0) {
            if (is_file($file)) {
                $message .= "--{$mime_boundary}\n";
                $fp =    @fopen($file, "rb");
                $data =  @fread($fp, filesize($file));

                @fclose($fp);
                $data = chunk_split(base64_encode($data));
                $message .= "Content-Type: application/octet-stream; name=\"" . basename($file) . "\"\n" .
                    "Content-Description: " . basename($file) . "\n" .
                    "Content-Disposition: attachment;\n" . " filename=\"" . basename($file) . "\"; size=" . filesize($file) . ";\n" .
                    "Content-Transfer-Encoding: base64\n\n" . $data . "\n\n";
            }
        }
        $message .= "--{$mime_boundary}--";
        $returnpath = "-f" . $from;

        // Send email 
        $mail = @mail($to, $subject, $message, $headers, $returnpath);

        // Email sending status 
        echo $mail ? "<h1>Email Sent Successfully!</h1>" : "<h1>Email sending failed.</h1>";
    }


    // New Code By Shivam
    // RTO Delay Notification
    public function rtodelaydata(Request $request)
    {
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        $executionStartTime = microtime(true);

        $date = \Carbon\Carbon::today()->toDateString();
        $varificationtime = \Carbon\Carbon::now();

        $rtodelaydata = \DB::table('consignments')
            ->select('awb', 'branch', 'updated_at')
            ->whereIn('current_status', ['Process to be RTO', 'RTO Initiated', 'RTO - Pending To Transit', 'RTO - Transit to HUB', 'RTO - Received By HUB', 'RTO OFD'])
            ->where('remarks', '!=', 'Shipment Lost')
            ->get()
            ->toArray();
        $rto_array[] = array('AWB', 'Branch', 'Delay By (hr)', 'Last Updated At');
        foreach ($rtodelaydata as $rto) {
            $demodate = \Carbon\Carbon::parse($rto->updated_at);
            $difference = $demodate->diffInHours($varificationtime, false);
            if ($difference > 48) {
                $rto_array[] = array(
                    'AWB' => $rto->awb,
                    'Branch' => $rto->branch,
                    'Delay By (hr)' => $difference,
                    'Last Updated At' => $rto->updated_at
                );
            }
        }
        Excel::create('Rto Data', function ($excel) use ($rto_array) {
            $excel->setTitle('Rto Data');
            $excel->sheet('Rto Data', function ($sheet) use ($rto_array) {
                $sheet->fromArray($rto_array, null, 'A1', false, false);
            });
        })->download('xlsx');
    }


    // New Code By Shivam
    // TAT Breach Notification
    public function tatbreach(Request $request)
    {
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        $executionStartTime = microtime(true);

        $date = \Carbon\Carbon::today()->toDateString();
        $varificationtime = \Carbon\Carbon::now();
        // new code
        $zeroattemptdata = \DB::table('consignments')
            ->select('awb', 'pincode', 'branch', 'inscan_by', 'updated_at')
            ->whereIn('current_status', ['In Scan - HUB', 'Bag Created For BRANCH', 'In Transit To BRANCH', 'Bag Verified At BRANCH', 'Shipment Received At BRANCH'])
            ->get()
            ->toArray();
        $rto_array[] = array('AWB', 'Hub', 'Delay By (hr)', 'Define Tat', 'Branch');
        if (!empty($zeroattemptdata)) {
            foreach ($zeroattemptdata as $value) {
                $tat = \DB::table('tat')
                    ->select('tat')
                    ->where('destination_pin_code', $value->pincode)
                    ->where('origin', $value->inscan_by)
                    ->get()
                    ->toArray();
                $demodate = \Carbon\Carbon::parse($value->updated_at);
                $difference = $demodate->diffInHours($varificationtime, false);
                foreach ($tat as $tat) {
                    if ($difference > $tat->tat) {
                        $rto_array[] = array(
                            'AWB' => $value->awb,
                            'Hub' => $value->inscan_by,
                            'Delay By (hr)' => $difference,
                            'Define Tat' => $tat->tat,
                            'Branch' => $value->branch
                        );
                    }
                }
            }
        }

        // new code end

        Excel::create('TAT BREACH', function ($excel) use ($rto_array) {
            $excel->setTitle('TAT BREACH');
            $excel->sheet('TAT BREACH', function ($sheet) use ($rto_array) {
                $sheet->fromArray($rto_array, null, 'A1', false, false);
            });
        })->download('xlsx');
    }
    // Code End By Shivam

    public function exportDrsClosureReport(Request $request)
    {
        ini_set('max_execution_time', 12000);
        ini_set('memory_limit', '3000M');
        $executionStartTime = microtime(true);

        //echo "<pre>";print_r($request->all());die;

        $date = \Carbon\Carbon::today()->toDateString();
        //DB::enableQueryLog();


        $results = Drs::whereDate('updated_at', $date)->has('drs_consignments', '>=', 1)->withCount([
            'drs_consignments AS cod_cash_sum' => function ($query) {
                $query->select(DB::raw("SUM(collectable_value) as codcashsum"))->where('current_status', \Config::get('constants.deliveryStatus1'))->where('payment_mode', 'like', 'COD')->where('cod_payment_mode', 'like', 'Cash');
            }
        ])->withCount([
            'drs_consignments AS cod_digital_sum' => function ($query) {
                $query->select(DB::raw("SUM(collectable_value) as codigitalsum"))->where('current_status', \Config::get('constants.deliveryStatus1'))->where('payment_mode', 'like', 'COD')->whereIn('cod_payment_mode', ['UPI', 'QR']);
            }
        ])->orderBy('updated_at', 'DESC');


        if ($request->has('branch') && $request->input('branch') != '') {
            $results = $results->where('created_by', $request->input('branch'))->orderBy('updated_at', 'desc');
        }

        //$results = $results->get();

        //echo "<pre>";print_r($results->toArray());die;
        //$results->get();
        //dd(DB::getQueryLog());
        return Excel::create('drs_closure_report', function ($excel) use ($results, $executionStartTime) {
            $excel->sheet('drs_closure', function ($sheet) use ($results) {
                $sheet->prependRow(1, array(
                    'DRS Code',
                    'Branch Name',
                    'Status',
                    'COD Cash',
                    'COD Digital',
                    'Total COD'
                ));

                $results->chunk(500, function ($rows) use ($sheet) {
                    foreach ($rows as $row) {
                        if ($row->is_closed == 0)
                            $status = "Open";
                        else
                            $status = "Closed";

                        if ($row->cod_cash_sum_count == '')
                            $cod_cash_sum_count = 0;
                        else
                            $cod_cash_sum_count =  "Rs. " . $row->cod_cash_sum_count;

                        if ($row->cod_digital_sum_count == '')
                            $cod_digital_sum_count = 0;
                        else
                            $cod_digital_sum_count =  "Rs. " . $row->cod_digital_sum_count;

                        $sheet->appendRow(array(
                            $row->drs_code, $row->created_by, $status, $cod_cash_sum_count, $cod_digital_sum_count,
                            $row->cod_cash_sum_count
                        ));
                    }
                });

                //echo "<pre>"; print_r($results);die("faraz");

                //$sheet->fromArray($row, null, 'A1', false, false);
                // Add before first row
                $sheet->cells('A1:AG1', function ($cells) {
                    // manipulate the range of cells

                    // Set font
                    $cells->setFont(array(
                        'family'     => 'Calibri',
                        'size'       => '11',
                        'bold'       =>  true,
                        'background' => 'blue'
                    ));

                    // Set all borders (top, right, bottom, left)
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });

                // Sets all borders
                $sheet->setAllBorders('thin');

                // Set width for multiple cells
                $sheet->setWidth(array(
                    'A'     =>  20,
                    'B'     =>  20,
                    'C'     =>  20,
                    'D'     =>  20,
                    'E'     =>  20,
                    'F'     =>  20
                ));
            });
            $executionEndTime = microtime(true);
            $seconds = $executionEndTime - $executionStartTime;
            Log::info('Export drs closure report script took ' . $seconds . ' secs to execute.');
        })->download('xlsx');
    }

    public function shipmentsAgeingReport(Request $request)
    {
        if (Input::get('type')) {
            $type = Input::get('type');
            $count = Input::get('count');
            $hours = Input::get('hours');
            if ($type == 'softDatas') {
                //DB::enableQueryLog();
                $datas = DB::table('consignments')->select('branch', DB::raw('count(*) as count'))->where('current_status', \Config::get('constants.softDataupload'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(12)->toDateTimeString())->groupby('branch')->orderBy('count', 'desc')->get();
            } elseif ($type == 'pickedUps') {
                $datas = DB::table('consignments')->select('branch', DB::raw('count(*) as count'))->where('current_status', \Config::get('constants.shipmentPickedUp'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->groupby('branch')->orderBy('count', 'desc')->get();
            } elseif ($type == 'inScans') {
                $datas = DB::table('consignments')->select('branch', DB::raw('count(*) as count'))->where('current_status', \Config::get('constants.inScanhub'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->groupby('branch')->orderBy('count', 'desc')->get();
            } elseif ($type == 'inTransits') {
                $datas = DB::table('consignments')->select('branch', DB::raw('count(*) as count'))->where('current_status', \Config::get('constants.inTransit'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->groupby('branch')->orderBy('count', 'desc')->orderBy('count', 'desc')->get();
            } else {
                $datas = DB::table('consignments')->select('branch', DB::raw('count(*) as count'))->where('current_status', \Config::get('constants.inScanbranch'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->groupby('branch')->orderBy('count', 'desc')->get();
            }

            return view('reports.shipmentsAgeingBranchWise', compact('datas', 'count', 'hours', 'type'));
        } else {

            $softDatas = DB::table('consignments')->where('current_status', \Config::get('constants.softDataupload'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(12)->toDateTimeString())->count();
            //dd(DB::getQueryLog());
            $pickedUps = DB::table('consignments')->where('current_status', \Config::get('constants.shipmentPickedUp'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->count();

            $inScans = DB::table('consignments')->where('current_status', \Config::get('constants.inScanhub'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(6)->toDateTimeString())->count();

            $inTransits = DB::table('consignments')->where('current_status', \Config::get('constants.inTransit'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->count();

            $recievedAtBranches = DB::table('consignments')->where('current_status', \Config::get('constants.inScanbranch'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(2)->toDateTimeString())->count();

            $data = [
                'softDatas' => $softDatas,
                'pickedUps' => $pickedUps,
                'inScans' => $inScans,
                'inTransits' => $inTransits,
                'recievedAtBranches' => $recievedAtBranches,
            ];
            // echo $datas['softDatas'];
            // die;
            // echo "<pre>";
            // print_r($datas);
            // die;

            return view('reports.shipmentsAgeing', compact('data'));
        }
    }

    public function shipmentsAgeingReportExport(Request $request)
    {

        $type = $request->type;
        if ($type == 'softDatas') {
            //DB::enableQueryLog();
            $datas = DB::table('consignments')->select('awb', 'branch')->where('current_status', \Config::get('constants.softDataupload'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(12)->toDateTimeString())->orderBy('branch')->get();
        } elseif ($type == 'pickedUps') {
            $datas = DB::table('consignments')->select('awb', 'branch')->where('current_status', \Config::get('constants.shipmentPickedUp'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->orderBy('branch')->get();
        } elseif ($type == 'inScans') {
            $datas = DB::table('consignments')->select('awb', 'branch')->where('current_status', \Config::get('constants.inScanhub'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->orderBy('branch')->get();
        } elseif ($type == 'inTransits') {
            $datas = DB::table('consignments')->select('awb', 'branch')->where('current_status', \Config::get('constants.inTransit'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->orderBy('branch')->get();
        } else {
            $datas = DB::table('consignments')->select('awb', 'branch')->where('current_status', \Config::get('constants.inScanbranch'))->where('awb', 'not like', '%test%')->whereNotNull('awb')->where('branch', 'not like', '%Test-Branch%')->where('updated_at', '<=', \Carbon\Carbon::now()->subHours(4)->toDateTimeString())->orderBy('branch')->get();
        }

        $data = $datas->map(function ($item) {
            return get_object_vars($item);
        });

        return Excel::create($type . '_ageing_report_data', function ($excel) use ($data) {
            $excel->sheet('data', function ($sheet) use ($data) {

                $sheet->fromArray($data, null, 'A1', false, false);
                // Add before first row
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Branch'
                ));


                $sheet->cells('A1:B1', function ($cells) {

                    // manipulate the range of cells

                    // Set font
                    $cells->setFont(array(
                        'family'     => 'Calibri',
                        'size'       => '11',
                        'bold'       =>  true,
                        'background' => 'blue'
                    ));

                    // Set all borders (top, right, bottom, left)
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });
            });
        })->download('xlsx');
    }
}
