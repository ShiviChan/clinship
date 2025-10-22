<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class DownloadImageController extends Controller
{
    public function index(Request $request)
    {
        if ($request->isMethod('post')) {
            $trackingdata = $array = preg_split("/\r\n|\n|\r/", trim($request->trackingdata));

            $items = $trackingdata;

            return view('download.index', compact('items'));
        }
        return view('download.index');
    }
}