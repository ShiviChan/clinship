@extends('layouts.app')
@section('content')
<div class="container-fluid" style="margin-top:110px;">
  <div class="row">
    <div class="col-md-8 col-md-offset-2">
      <div class="panel panel-default">
        <div class="panel-heading">Add New Warehouse</div>
        <div class="panel-body">
            @if (\Session::has('success'))
                <div class="alert alert-success">
                    <ul>
                        <li>{!! \Session::get('success') !!}</li>
                    </ul>
                </div>
            @endif
          <form class="form-horizontal" role="form" method="POST" action="/warehouse">
            {{ csrf_field() }}
            <div class="form-group{{ $errors->has('warehouse_name') ? ' has-error' : '' }}">
              <label for="warehouse_name" class="col-md-4 control-label">Name</label>
              <div class="col-md-6">
                <input id="drs_code" type="text" class="form-control" name="warehouse_name" value="{{old('warehouse_name')}}" autofocus required>
                @if ($errors->has('warehouse_name')) <span class="help-block"> <strong>{{ $errors->first('warehouse_name') }}</strong> </span> @endif </div>
            </div>
            <div class="form-group{{ $errors->has('warehouse_address') ? ' has-error' : '' }}">
              <label for="warehouse_address" class="col-md-4 control-label">Address</label>
              <div class="col-md-6">
                <textarea name="warehouse_address" rows="2" cols="20" class="form-control" required style="height:150px;"></textarea>
                @if ($errors->has('warehouse_address')) <span class="help-block"> <strong>{{ $errors->first('warehouse_address') }}</strong> </span> @endif </div>
            </div>
            <div class="form-group{{ $errors->has('warehouse_contact') ? ' has-error' : '' }}">
              <label for="warehouse_contact" class="col-md-4 control-label">Contact Number</label>
              <div class="col-md-6">
                <input type="text" class="form-control" name="warehouse_contact" value="{{old('warehouse_contact')}}" placeholder="Only 10 digits are allowed" autofocus required >
                @if ($errors->has('warehouse_contact')) <span class="help-block"> <strong>{{ $errors->first('warehouse_contact') }}</strong> </span> @endif </div>
            </div>
            <div class="form-group{{ $errors->has('warehouse_state') ? ' has-error' : '' }}">
                <label for="warehouse_state" class="col-md-4 control-label">State</label>
                <div class="col-md-6">
                  <input type="text" class="form-control" name="warehouse_state" value="{{old('warehouse_state')}}" autofocus required >
                  @if ($errors->has('warehouse_state')) <span class="help-block"> <strong>{{ $errors->first('warehouse_state') }}</strong> </span> @endif </div>
            </div>
            <div class="form-group{{ $errors->has('warehouse_city') ? ' has-error' : '' }}">
                <label for="warehouse_city" class="col-md-4 control-label">City</label>
                <div class="col-md-6">
                  <input type="text" class="form-control" name="warehouse_city" value="{{old('warehouse_city')}}" autofocus required >
                  @if ($errors->has('warehouse_city')) <span class="help-block"> <strong>{{ $errors->first('warehouse_city') }}</strong> </span> @endif </div>
            </div>
            <div class="form-group{{ $errors->has('warehouse_pincode') ? ' has-error' : '' }}">
                <label for="warehouse_pincode" class="col-md-4 control-label">Pincode</label>
                <div class="col-md-6">
                  <input type="text" class="form-control" name="warehouse_pincode" value="{{old('warehouse_pincode')}}" autofocus required >
                  @if ($errors->has('warehouse_pincode')) <span class="help-block"> <strong>{{ $errors->first('warehouse_pincode') }}</strong> </span> @endif </div>
            </div>
            <div class="form-group">
              <div class="col-md-6 col-md-offset-4">
                <button type="submit" class="btn btn-primary button-prevent-multiple-submits"> Add Warehouse </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
  <div id="loader"></div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
    jQuery(document).ready(function($) {
       $('#loader').hide();
       $(function() {
          $('form').submit(function(e) {
             $('#loader').show();
          });
       });
    });
 </script>
@endsection