<?php

namespace App\Http\Controllers;

use App\User;
use App\Consignment;
use App\ConsignmentUpdate;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\MisrouteRemarks;
use Illuminate\Support\Facades\Auth;
use DB;

class MisrouteController extends Controller
{

	public function __construct()
	{
		$this->middleware('auth');
	}

	public function index()
	{

		$branchs = User::select('branch')->where('user_type', 4)->where('hub', Auth::user()->username)->get()->toArray();

		$consignments = Consignment::select('id', 'awb', 'current_status', 'remarks', 'prev_status', 'last_updated_on', 'last_updated_by', 'branch', 'updated_at', 'consignee')->where(function ($query) {
			$query->where('current_status', 'In Transit To HUB');
		})->where(function ($query) {
			$query->where('prev_status', '=', 'Undelivered')
				->orWhere('prev_status', '=', 'Shipment Received At BRANCH');
		})->whereIn('branch', $branchs)->with('misroute_remarks:consignment_id,remarks,created_at')->get();


		return view('misroute.index', compact('consignments', 'hubs'));
	}


	public function create()
	{
	}


	public function store(Request $request)
	{

		$itemNotFound = array();
		$itemFound = array();
		$statusMismatch = array();
		$awbs = array_map('trim', explode("\n", $request->awbs));

		foreach ($awbs as $awb) {
			$order = Consignment::where('awb', $awb)->first();
			if (!empty($order)) {
				if (($order->current_status == 'In Transit To HUB' && $order->remarks == 'Misroute') || ($order->current_status == 'In Transit To HUB' && $order->remarks == 'Misconnection')) {
					ConsignmentUpdate::create([
						'consignment_id' => $order->id,
						'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
						'location' => Auth::user()->branch,
						'last_updated_by' => Auth::user()->username,
						'current_status' => 'Shipment Received At HUB',
					]);

					$order->update([
						'last_updated_on' => \Carbon\Carbon::now()->toDateString(),
						'last_updated_by' => Auth::user()->username,
						'current_status' => 'Shipment Received At HUB',
						'prev_status' => $order->current_status,
					]);
					$itemFound[] = $awb;
				} else {
					$statusMismatch[] = $awb;
				}
			} else {
				$itemNotFound[] = $awb;
			}
		}

		if (!empty($itemNotFound)) {
			\Session::flash('error', 'AWB Not Found ' . implode(",", $itemNotFound));
		}

		if (!empty($itemFound)) {
			\Session::flash('success', 'Misroute Consignment Received in Hub ' . implode(",", $itemFound));
		}

		if (!empty($statusMismatch)) {
			\Session::flash('mismatch_error', 'Consignment Status Should In Transit To HUB ' . implode(",", $statusMismatch));
		}

		return redirect()->back();
	}


	public function getMisrouteRemarks(Request $request)
	{
		$awbs = array_map('trim', explode("\n", $request->awbs));
		$items = array();
		$order = Consignment::select('id', 'awb')->whereIn('awb', $awbs)->with('misroute_remarks:consignment_id,remarks,created_at')->get();
		if (!empty($order)) {
			return redirect()->back()->with('remarks', $order);
		} else {
			return redirect()->back()->with('remarks', '');
		}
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
