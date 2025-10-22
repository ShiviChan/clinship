<?php

namespace App\Http\Controllers;

use DB;
use Auth;
use Mail;
use App\Drs;
use App\User;
use Carbon\Carbon;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Input;
use Illuminate\Support\Facades\Storage;


class ExportController extends Controller
{
    public function index(Request $request)
    {

        $customer_name = $request->input('customer_name') ? implode(',', $request->input('customer_name')) : "";
        $branch = $request->input('branch') ? implode(',', $request->input('branch')) : "";
        $current_status = $request->input('current_status') ? implode(',', $request->input('current_status')) : "";
        $customers = User::select('name', 'username')->where('user_type', '5')->orderBy('name')->get();
        $branches = User::select('username')->where('user_type', '4')->where('is_searchable', '1')->orderBy('username', 'asc')->get();
        //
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

        if (Input::get('date_type') == null || Input::get('date_type') == 0) {
            $results = Consignment::select('id', 'awb', 'customer_name', 'payment_mode', 'collectable_value', 'pincode', 'current_status', 'last_updated_by', 'branch', 'drs_id', 'no_of_attempts', 'rto_reason', 'is_locked', 'created_at', 'updated_at')->with(array('drs' => function ($query) {
                $query->select('id', 'delivery_boy');
            }))->whereDate('updated_at', '>=', $date_from)->whereDate('updated_at', '<', $date_to);
        } else if (Input::get('date_type') == null || Input::get('date_type') == 1) {
            $results = Consignment::select('id', 'awb', 'customer_name', 'payment_mode', 'collectable_value', 'pincode', 'current_status', 'last_updated_by', 'branch', 'drs_id', 'no_of_attempts', 'rto_reason', 'is_locked', 'created_at', 'updated_at')->with(array('drs' => function ($query) {
                $query->select('id', 'delivery_boy');
            }))->whereDate('inscan_date', '>=', $date_from)->whereDate('inscan_date', '<', $date_to);
        } else if (Input::get('date_type') == null || Input::get('date_type') == 2) {
            $results = Consignment::select('id', 'awb', 'customer_name', 'payment_mode', 'collectable_value', 'pincode', 'current_status', 'last_updated_by', 'branch', 'drs_id', 'no_of_attempts', 'rto_reason', 'is_locked', 'created_at', 'updated_at')->with(array('drs' => function ($query) {
                $query->select('id', 'delivery_boy');
            }))->whereDate('created_at', '>=', $date_from)->whereDate('created_at', '<', $date_to);
        }
        if ($request->has('branch'))
            $results = $results->whereIn('branch', explode(',', $branch))->orderBy('updated_at', 'desc');

        if ($request->has('customer_name'))
            $results = $results->whereIn('customer_name', explode(',', $customer_name))->orderBy('updated_at', 'desc');

        if ($request->has('current_status'))
            $results = $results->whereIn('current_status', explode(',', $current_status))->orderBy('updated_at', 'desc');


        /*
        $results = $results->get();
        */
        //DB::enableQueryLog();
        $consignments = $results->paginate(10);
        //dd(DB::getQueryLog());
        return view('export.index', compact('consignments', 'customers', 'branches'));
    }
}
