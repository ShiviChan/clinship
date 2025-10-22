<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\LastScan;

class LastScanController extends Controller
{

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $lastscan = array();
        return view('last-scan.index', compact('lastscan'));
    }

    public function create()
    {
    }

    public function store(Request $request)
    {
        $awbnos = array_map('trim', explode("\n", $request->trackingdata));
        $lastscan = LastScan::whereIn('awb', $awbnos)->get();

        return view('last-scan.index', compact('lastscan'));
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
