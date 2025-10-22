<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Order;
use App\DeliveryPartner;
use App\OrderUpdate;
use App\User;
use App\StatusMapping;
use Illuminate\Support\Facades\Input;
use Excel;
use Illuminate\Support\Facades\Log;
use Auth;

class OrderStatesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function listBooked()
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $booked = Order::where('mapped_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date)->paginate(10);
        $readyForPickup = Order::where('mapped_status', 'like', 'Booked')->whereDate('created_at', '>=', $date)->count();
        $inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date)->count();
        $ofd = Order::where('mapped_status', 'like', 'Out For Delivery')->whereDate('created_at', '>=', $date)->count();
        $delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date)->count();
        $undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date)->count();

        return view('order-states.booked', compact('booked', 'readyForPickup', 'inTransit', 'ofd', 'delivered', 'undelivered'));
    }

    public function listReadyForPickup()
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $booked = Order::where('mapped_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date)->count();
        $readyForPickup = Order::where('mapped_status', 'like', 'Booked')->whereDate('created_at', '>=', $date)->whereDate('created_at', '>=', $date)->paginate(10);
        $inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date)->count();
        $ofd = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $date)->count();
        $delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date)->count();
        $undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date)->count();
        return view('order-states.readyForPickup', compact('booked', 'readyForPickup', 'inTransit', 'ofd', 'delivered', 'undelivered'));
    }

    public function listInTransit()
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $readyForPickup = Order::where('mapped_status', 'like', 'Booked')->whereDate('created_at', '>=', $date)->count();
        $booked = Order::where('mapped_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date)->count();
        $inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date)->paginate(10);
        $ofd = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $date)->count();
        $delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date)->count();
        $undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date)->count();
        return view('order-states.inTransit', compact('booked', 'readyForPickup', 'inTransit', 'ofd', 'delivered', 'undelivered'));
    }

    public function listOfd()
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $readyForPickup = Order::where('current_status', 'like', 'Booked')->whereDate('created_at', '>=', $date)->count();
        $booked = Order::where('current_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date)->count();
        $inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date)->count();
        $ofd = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $date)->paginate(10);
        $delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date)->count();
        $undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date)->count();
        return view('order-states.ofd', compact('booked', 'readyForPickup', 'inTransit', 'ofd', 'delivered', 'undelivered'));
    }

    public function listDelivered()
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $readyForPickup = Order::where('current_status', 'like', 'Booked')->whereDate('created_at', '>=', $date)->count();
        $booked = Order::where('current_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date)->count();
        $inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date)->count();
        $ofd = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $date)->count();
        $delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date)->paginate(10);
        $undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date)->count();
        return view('order-states.delivered', compact('booked', 'readyForPickup', 'inTransit', 'ofd', 'delivered', 'undelivered'));
    }

    public function listUndelivered()
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();
        $readyForPickup = Order::where('current_status', 'like', 'Booked')->whereDate('created_at', '>=', $date)->count();
        $booked = Order::where('current_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date)->count();
        $inTransit = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date)->count();
        $ofd = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $date)->count();
        $delivered = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date)->count();
        $undelivered = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date)->paginate(10);
        return view('order-states.undelivered', compact('booked', 'readyForPickup', 'inTransit', 'ofd', 'delivered', 'undelivered'));
    }

    public function orderStateExportExcel(Request $request)
    {
        $date = \Carbon\Carbon::today()->subDays(30)->toDateString();

        switch ($request->state) {
            case 'Booked':
                # code...
                $results = Order::where('mapped_status', 'like', 'Soft Data Upload')->whereDate('created_at', '>=', $date);
                break;

            case 'ReadyForPickup':
                # code...
                $results = Order::where('mapped_status', 'like', 'Booked')->whereDate('created_at', '>=', $date);
                break;

            case 'InTransit':
                # code...
                $results = Order::where('mapped_status', 'like', 'In Transit')->whereDate('created_at', '>=', $date);
                break;

            case 'Ofd':
                # code...
                $results = Order::where('mapped_status', 'like', 'Out for Delivery')->whereDate('created_at', '>=', $date);
                break;

            case 'Delivered':
                # code...
                $results = Order::where('mapped_status', 'like', 'Delivered')->whereDate('created_at', '>=', $date);
                break;

            case 'Undelivered':
                # code...
                $results = Order::where('mapped_status', 'like', 'Undelivered')->whereDate('created_at', '>=', $date);
                break;

            default:
                # code...
                break;
        }

        return Excel::create($request->state, function ($excel) use ($results) {
            $excel->sheet('orders', function ($sheet) use ($results) {
                $sheet->prependRow(1, array(
                    'Air waybill No',
                    'Order No',
                    'Delivery Partner AWB',
                    'Delivery Partner',
                    'Weight(kg)',
                    'Payment Mode',
                    'COD Amount',
                    'Declared Value',
                    'Client Name',
                    'Consignee Name',
                    'Destination City',
                    'Pincode',
                    'Consignee Contact',
                    'Current Status',
                    'Soft Data Upload Date',
                    'Updated Date & Time',
                    'Updated Date',
                    'Remarks',
                    'Last Updated By'
                ));
                $results->chunk(5000, function ($rows) use ($sheet) {
                    foreach ($rows as $row) {
                        $sheet->appendRow(array(
                            $row->awb, $row->order_id, $row->delivery_partner_awb, $row->delivery_partner, $row->weight, $row->payment_mode, $row->collectable_value, $row->price, $row->customer_name, $row->consignee, $row->destination_city, $row->pincode, $row->mobile, $row->mapped_status, $row->created_at->format('Y-m-d'), $row->updated_at, $row->updated_at->format('Y-m-d'), $row->remarks, $row->last_updated_by
                        ));
                    } // foreach ($rows as $row) ends here.
                }); // $results->chunk(500, function($rows) use ($sheet) ends here.

                // Add before first row
                $sheet->cells('A1:S1', function ($cells) {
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
                    'D'     =>  20,
                    'E'     =>  20,
                    'F'     =>  20,
                    'G'     =>  20,
                    'H'     =>  20,
                    'I'     =>  20,
                    'K'     =>  20,
                    'L'     =>  20,
                    'M'     =>  20,
                    'N'     =>  20,
                    'O'     =>  20,
                    'P'     =>  20,
                    'Q'     =>  20,
                    'R'     =>  20,
                    'S'     =>  20,
                    'T'     =>  20,
                    'U'     =>  50,
                    'W'     =>  28,
                    'X'     =>  20,
                    'Y'     =>  50,
                    'Z'     =>  20,
                    'AA'     =>  20,
                    'AB'     =>  20,
                    'AC'     =>  20,
                    'AD'     =>  40,
                    'AE'     =>  40,
                    'AF'     =>  40,
                    'AG'     =>  70,
                    'AH'     =>  40,
                    'AI'     =>  40,
                ));
            }); // $excel->sheet('consignments', function($sheet) use ($results) ends here.

        })->download('csv');
    }
}
