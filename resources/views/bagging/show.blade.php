@extends('layouts.app')

@section('content')

<div class="container-fluid">

  <div class="row">
    <div class="col-lg-3 col-md-3 col-sm-3 col-xs-3 col-md-offset-1">
      <div class="no-print"><button class="print_drs" onclick="window.print();return false;"></button>
        <h5 class="print_text">Print This Page</h5>
      </div>
    </div>

    <div class="col-lg-3  col-md-3 col-sm-3 col-xs-3 col-md-offset-1">

      <div style="margin-left:0px">
        <h4>Bag Manifest</h4>
      </div>
    </div>
    <div class="col-lg-3 col-md-3 col-sm-3 col-xs-3 ">
      <div style="float:left">
        <img src="{{URL::asset('/image/logo.png')}}" />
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
              echo date_format($date, "d-M-Y");
              ?>
            </td>
            <td><strong>Total Shipments:-</strong> {{ count($bag->bag_consignments) }}</td>
            <td><strong>Total Weight:-</strong> <?php echo number_format((float)$total_weight, 2, '.', '') ?> Kgs</td>
            <td><strong>To Branch:-</strong> {{ $bag->to_branch }}</td>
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
            <th>Product</th>
            <th>Price</th>
            <th>Weight (Kg)</th>
            <th>Quantity</th>
          </tr>
        </thead>
        <tbody>
          <?php $sn = 1; ?>
          @foreach($bag->bag_consignments as $consignment)
          <tr>
            <th scope="row">{{ $sn++ }}</th>
            <td>{{ $consignment->awb }}</td>
            <td>{{ 'Beauty Products' }}</td>
            <td>{{ $consignment->price }}</td>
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
@endsection