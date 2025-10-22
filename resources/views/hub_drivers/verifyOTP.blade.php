@extends('layouts.app')



@section('content')
<div class="container">
  <div class="row">
    <div class="col-md-8 col-md-offset-2">
      <div class="panel panel-default">
        <div class="panel-heading">Verify Your OTP
		  <?php
		    if(!empty($message))
			{
				echo " | "."<span style='font-size:0.8em'>".$message."</span>";
			}
		  ?>
		</div>
        <div class="panel-body">
          <form class="form-horizontal" role="form" method="POST" action="/verify_otp">
            {{ csrf_field() }}
            <div class="form-group">
              <label for="driver_name" class="col-md-4 control-label">Enter OTP</label>
              <div class="col-md-6">
                <input type="text" class="form-control" name="otp_code" autofocus required>
            </div>
           
            <br /><br><br>
            <div class="form-group">
              <div class="col-md-6 col-md-offset-5">
                <button type="submit" class="btn btn-primary"> Submit </button>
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