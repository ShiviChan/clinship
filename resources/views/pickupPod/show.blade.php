@extends('layouts.app')
@section('content')
<div class="container">
    <div class="row">
        <div class="col-md-4">
            <div class="no-print"><button class="print_drs" onclick="window.print();return false;"></button>
                <h5 class="print_text">Print This Page</h5>
            </div>
        </div>
        <div class="col-md-4"></div>
        <div class="col-md-4">
            <img src="{{URL::asset('/image/logo.png')}}" />
            <h3 style="font-family: Lucida Console">Jangoes</h3>
            <h3 style="margin-top: -8px;font-family: Lucida Console">POD Sheet {{\Carbon\Carbon::now()->toDateString() }}</h3>
        </div>
    </div>
    <div>

        <table class="table">
            <thead>
                <tr>
                    <th scope="col">S.No</th>
                    <th scope="col">AWB</th>
                    <th scope="col">Seller Name</th>
                    <th scope="col">Seller Picnode</th>
                    <th scope="col">Pickup Date</th>
                    <th scope="col">Manifest Count</th>
                    <th scope="col">Recevied Count</th>

                </tr>
            </thead>
            <tbody>
                <?php

                use App\PickupOrderUpdate;

                foreach ($pods[0]['orders'] as $id) {
                    $date = PickupOrderUpdate::where('pickup_order_id', $id->id)->select('created_at')->where('current_status', 'Order Picked Up')->get()->toArray();
                    $aaa = $date[0]['created_at'];
                    $date = \Carbon\Carbon::parse($aaa);
                }
                $totalCount;

                $i = 0 ?>
                @foreach($pods[0]['orders'] as $order)
                <?php $i++ ?>
                <tr>
                    <td>{{$i}}</td>
                    <td>{{$order->awb}}</td>
                    <td>{{$order->seller_name}}</td>
                    <td>{{$order->seller_pincode}}</td>
                    <td>{{ $date->format('Y-m-d')}}</td>
                    <td>{{$order->manifest_count}}</td>
                    <td>{{$order->recieved_count}}</td>

                </tr>
                <!--$totalCount+$order->recieved_count;-->
                @endforeach
               
            </tbody>
        </table>

        <div class="pull-right" style="margin-top: 150px; width:300px; height: 150px; border: 1px solid black;">
            <div style="border-bottom: 1px solid black; padding-left: 10px; font-family: Lucida Console"> Reciver's Signature</div>
            <p style="padding-left: 10px; font-family: Lucida Console;">I have recevied all mentioned shipments.</p>

        </div>



    </div>


</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

@endsection