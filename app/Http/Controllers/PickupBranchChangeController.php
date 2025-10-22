<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\PickupOrder;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\User;

class PickupBranchChangeController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $today = Carbon::today();
        $branchs = User::where('user_type', 4)->get();

        $orders = PickupOrder::whereDate('created_at', $today)->where('pickup_type', 'seller')->where('current_status', 'Soft Data Upload')->paginate(80);

        return view('pickup.pickup-branch-change', compact('orders', 'branchs'));
    }


    public function create()
    {
        //
    }


    public function store(Request $request)
    {
        if (!empty($request->pickups)) {

            foreach ($request->pickups as $id) {
                $pickups = PickupOrder::find($id);
                $pickups->update(['branch' => $request->branch]);
            }
            return back()->with('success', 'Pickups branch Updated');
        } else {
            return back()->with('error', 'You have not selected any Pickup');
        }
    }


    public function show($id)
    {
        //
    }


    public function edit($id)
    {
        //
    }


    public function update(Request $request, $id)
    {
        //
    }


    public function destroy($id)
    {
        //
    }
}
