@extends('layouts.app')
@section('content')
<div class="container">
  <div class="row">
    <div class="col-md-8 col-md-offset-2">
      <div class="panel panel-default">
        <div class="panel-heading">Add New Rider
          <?php
          if (!empty($otp_error_message)) {
            echo " | " . "<span style='font-size:0.8em'>" . $otp_error_message . "</span>";
          }
          ?>
        </div>
        <div class="panel-body">
          <form class="form-horizontal" role="form" method="POST" action="/hub_drivers">
            {{ csrf_field() }}
            <div class="form-group{{ $errors->has('driver_name') ? ' has-error' : '' }}">
              <label for="driver_name" class="col-md-4 control-label">Rider's Name</label>
              <div class="col-md-6">
                <input type="text" class="form-control" name="driver_name" value="{{old('driver_name')}}" autofocus>
                @if ($errors->has('driver_name')) <span class="help-block"> <strong>{{ $errors->first('driver_name') }}</strong> </span> @endif
              </div>
            </div>
            <div class="form-group{{ $errors->has('mobile') ? ' has-error' : '' }}">
              <label for="mobile" class="col-md-4 control-label">Mobile Number</label>
              <div class="col-md-6">
                <input type="text" class="form-control" name="mobile" value="{{old('mobile')}}" autofocus>
                @if ($errors->has('mobile')) <span class="help-block"> <strong>{{ $errors->first('mobile') }}</strong> </span> @endif
              </div>
            </div>
            <div class="form-group{{ $errors->has('vehicle_number') ? ' has-error' : '' }}">
              <label for="vehicle_number" class="col-md-4 control-label">Vehicle Number</label>
              <div class="col-md-6">
                <input type="text" class="form-control" name="vehicle_number" value="{{old('vehicle_number')}}" autofocus>
                @if ($errors->has('vehicle_number')) <span class="help-block"> <strong>{{ $errors->first('vehicle_number') }}</strong> </span> @endif
              </div>
            </div>
            <input type="hidden" name="branch" value="{{ ucwords(strtolower(Auth::user()->username)) }}" />
            <input type="hidden" name="created_by" value="{{ Auth::user()->username }}" />
            <input type="hidden" name="password" value="pass@123" />
            <input type="hidden" name="status" value="1" />
            <br />
            <div class="form-group">
              <div class="col-md-6 col-md-offset-4">
                <button type="submit" class="btn btn-primary"> Add Driver </button>
              </div>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
@endsection