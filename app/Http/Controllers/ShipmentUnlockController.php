<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use DB;

class ShipmentUnlockController extends Controller
{
    public function index()
    {
        return view('unlock.index');
    }

    public function create()
    {
    }
    public function store(Request $request)
    {

        $awbs = preg_split('/\r\n|[\r\n]/', $request->awbs);
        $found = array();
        $not_found = array();
        foreach ($awbs as $awb) {
            $cons = DB::table('consignments')->where('awb', $awb)->first();
            if ($cons) {
                DB::table('consignments')
                    ->where('awb', $awb)
                    ->update(array('is_locked' => 0));
                $found[] = $awb;
            } else {
                $not_found[] = $awb;
            }
        }

        return back()->with('success_message', implode(', ', $found))->with('error_message', implode(', ', $not_found));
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
