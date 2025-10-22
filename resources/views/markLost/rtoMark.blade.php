@extends('layouts.app')
@section('content')



<div class="container">

  <div class="panel panel-default">
    <div class="panel-heading">
      Mark Shipment RTO
    </div>
    <div class="panel panel-default" style="margin: 10px;">
      <div class="panel-heading">
        <span style="color: gray; font-weight: bold;">Message Logs.</span>
      </div>
      <div class="panel-body">
        @if(Session::has('error_message'))
        <div class="alert alert-danger"><strong> {!! session('error_message') !!} </strong> </div>
        @endif

        @if(Session::has('message'))
        <?php $data = Session::get('message'); ?>
        @if($data['rto_marked']!='')
        <div class="alert alert-success"><strong> {!!'Rto marked:'!!} {!!$data['rto_marked']!!}</strong></div>
        @endif

        @if($data['not_found']!=''||$data['not_found']!=''||$data['already_marked']!='')

        @if($data['not_found']!='')
        <div class="alert alert-danger"><strong>{!!'AWB number not Found:'!!} {!!strtoupper($data['not_found'])!!} </strong></div>
        @endif
        @if($data['already_marked']!='')
        <div class="alert alert-danger"><strong>{!!'Rto already marked:'!!} {!!strtoupper($data['already_marked'])!!} </strong></div>
        @endif
        @endif

        @endif

      </div>

    </div>
    <div class="panel-body">
      <form action="MarkRto" method="POST">
        {{ csrf_field() }}
        <div class="row">
          <div class="col-md-6 col-md-offset-3">
            <div class="form-group">
              <label for="awbnumbers" id="lable">Input AWB Numbers</label><br>
              <textarea id="awb" name="awbs" rows="4" class="form-control" cols="75" placeholder="Enter AWB."></textarea>
            </div>
            <div class="form-group">
              <input type="password" name="code" class="form-control" placeholder="Code" required>
            </div>
            <div class="form-group">
              <select class="form-control" name="remarks" required>
                <option value="">Select Remarks</option>
                <option value="{{ 'Out Of Delivery Area' }}">{{ 'Out Of Delivery Area' }}</option>
                <option value="{{ 'Customer Not Contactable' }}">{{ 'Customer Not Contactable' }}</option>
                <option value="{{ 'Address Not Located And Customer Not Contactable' }}">{{ 'Address Not Located And Customer Not Contactable' }}</option>
                <option value="{{ 'Address Pincode Mismatch' }}">{{ 'Address Pincode Mismatch' }}</option>
                <option value="{{ 'Damage Shipment Received' }}">{{ 'Damage Shipment Received' }}</option>
                <option value="{{ 'Order Cancelled By Customer' }}">{{ 'Order Cancelled By Customer' }}</option>
                <option value="{{ 'Order Cancelled By Client' }}">{{ 'Order Cancelled By Client' }}</option>
              </select>
            </div>
            <div class="form-group">
              <input class="btn btn-info" id="button" type="submit" value="Mark RTO">
            </div>

          </div>
        </div>
      </form>
    </div>

  </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection