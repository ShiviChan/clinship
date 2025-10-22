@extends('layouts.app')
@section('content')

    <div class="container-fluid" style="margin-top:110px;">

        <div class="row">
            <div class="col-lg-3 col-md-3 col-sm-3 col-xs-3 col-md-offset-1">
                <div class="no-print"><button class="print_drs" onclick="window.print();return false;"></button>
                    <h5 class="print_text">Print This Page</h5>
                </div>
            </div>

            <div class="col-lg-3  col-md-3 col-sm-3 col-xs-3 col-md-offset-1">

                <div style="margin-left:0px">
                    <h4>Rto Bag Manifest</h4>
                </div>
            </div>
            <div class="col-lg-3 col-md-3 col-sm-3 col-xs-3 ">
                <div style="float:left">
                    <img src="{{ URL::asset('/image/logo.png') }}" />
                    <h4>Jangoes</h4>
                </div>
            </div>

        </div>
        <div class="row">
            <div class="col-lg-10  col-md-10 col-sm-10 col-xs-10 col-md-offset-1">

                <table class="table table-bordered">
                    <tbody>
                        <tr>
                            <!--<th scope="row"></th>-->
                            <td><strong>Bag Code.:-</strong> {{ $bag->bag_code }}</td>
                            <td>
                                <strong>Date:-</strong>
                                <?php
                                $date = date_create($bag->created_at);
                                echo date_format($date, 'd-M-Y');
                                ?>
                            </td>
                            <td><strong>Total Shipments:-</strong> {{ count($consignments) }}</td>
                            <td><strong>Total Weight:-</strong>

                                {{ $weight }} {{'Kgs'}}
                            </td>
                            <td><strong>To Branch:-</strong> {{ $bag->hub }}</td>
                        </tr>
                    </tbody>
                </table>

            </div>
        </div>


        <div class="row">
            <div class="col-lg-10  col-md-10 col-sm-10 col-xs-10 col-md-offset-1">
                <table class="table table-bordered">
                    <thead class="thead-inverse">
                        <tr>
                            <th>Sr. No.</th>
                            <th>AWB. No</th>
                            <th>Weight (Kg)</th>
                            <th>Quantity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $sn = 1; ?>
                        @foreach ($consignments as $consignment)
                            <tr>
                                <th scope="row">{{ $sn++ }}</th>
                                <td>{{ $consignment->awb }}</td>
                                <td>{{ $consignment->weight }}</td>
                                <td>{{ $consignment->pcs }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

            </div>
        </div>

    </div>
    <br />
    <br />
    <br />
    <br />
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

@endsection