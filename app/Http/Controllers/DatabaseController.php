<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Consignment;
use App\ConsignmentUpdate;
use App\Bag;
use Auth;

class DatabaseController extends Controller
{

    public function clean()
    {
        //
        Consignment::truncate();
        ConsignmentUpdate::truncate();
        die('done');
    }


}
