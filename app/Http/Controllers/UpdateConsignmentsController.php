<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UpdateConsignmentsController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('update_details.index');
    }

    public function updateShipmentDetails(Request $request)
    {
        DB::table('consignments')->where('id', $request->id)
            ->update([
                'mobile' => $request->mobile,
                'pincode' => $request->pincode,
                'consignee_address' => $request->address,
            ]);

        return back()->with('success_message', 'Record updated Successfully');
    }
}
