<?php

namespace App\Console\Commands;

use Mail;
use App\Audit;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class AuditReport extends Command
{

    protected $signature = 'command:auditReport';

    protected $description = 'Command description';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        ini_set('memory_limit', '-1');

        $branchs = Audit::select('branch')->whereDate('created_at', Carbon::now()->toDateString())->distinct()->get();
        $audit = Audit::whereDate('created_at', Carbon::yesterday()->toDateString())->get();

        $data["email"] = "pritam.das@asnmcare.com";
        $data["data"] = json_decode($audit, true);
        $temp = json_decode($audit, true);


        $liveBranches = array('Geeta Colony', 'Makanpur', 'South Delhi1', 'Noida-HKS', 'Gurgaon-ASTC', 'Patel Nagar', 'Azadpur', 'Lucknow', 'Dwarka', 'Pune1', 'Noida-Sec-44', 'Neb-Sarai', 'Nagpur', 'Chandigarh', 'Munirka', 'Peeragadi-SSE', 'Kalka-CL', 'LKO-Aliganj', 'Allahabad', 'Indore', 'Sevapark', 'Rithala-SSE', 'Roop-Nagar-SSE', 'Noida-HKS');
        $auditBranch = array();


        $temps = array('scanned' => array(), 'missed' => array(), 'extra' => array());
        foreach ($temp as $tmp) {
            $auditBranch[] = $tmp['branch'];

            $allscan = json_decode($tmp['scanned'], true);
            $allmiss = json_decode($tmp['missing'], true);
            $allextra = json_decode($tmp['extra'], true);

            foreach ($allscan as $scan) {
                $temps['scanned'][] = array('awb' => $scan['awb'], 'status' => 'Scanned', 'branch' => $tmp['branch'], 'scaned_at' => $tmp['created_at']);
            }
            foreach ($allmiss as $mis) {
                $temps['missed'][] = array('awb' => $mis['awb'], 'status' => 'Missing', 'branch' => $tmp['branch'], 'scaned_at' => $tmp['created_at']);
            }
            foreach ($allextra as $ext) {
                $temps['extra'][] = array('awb' => $ext['awb'], 'status' => 'Extra', 'branch' => $tmp['branch'], 'scaned_at' => $tmp['created_at']);
            }
        }


        $branchNotAudit = array_diff($liveBranches, $auditBranch);

        // echo "<pre>";
        // print_r($branchNotAudit);die;

        $hello =  array_merge($temps['scanned'], $temps['missed'], $temps['extra']);
        // print_r($temps);
        // echo "<pre>";
        Excel::create('Audit', function ($excel) use ($hello) {
            $excel->setTitle('Audit');
            $excel->sheet('Audit', function ($sheet) use ($hello) {
                $sheet->prependRow(1, array(
                    'AWB',
                    'Status',
                    'Branch',
                    'Scanned At'
                ));

                $sheet->cells('A1:D1', function ($cells) {
                    $cells->setFont(array(
                        'family'     => 'Calibri',
                        'size'       => '11',
                        'bold'       =>  true,
                        'background' => 'blue'
                    ));
                    $cells->setBorder('solid', 'none', 'none', 'solid');
                });
                $sheet->fromArray($hello, null, 'A2', false, false);
            });
        })->store('xlsx', public_path('storage/mis'));

        $files = [
            public_path('storage/mis/Audit.xlsx'),
        ];


        $data["branchNotAudit"] = $branchNotAudit;
        $data["date"] = Carbon::yesterday()->toDateString();
        Mail::send('audit_report', $data, function ($message) use ($data, $files) {
            $message->to($data["email"], $data["email"])
                ->cc(['it@asnmcare.com', 'vikas.sharma@asnmcare.com', 'kam@asnmcare.com', 'pritam.das@asnmcare.com', 'riteshsr@asnmcare.com'])
                ->subject("Audit Report");

            foreach ($files as $file) {
                $message->attach($file);
            }
        });

        dd('Mail sent successfully');
    }
}
