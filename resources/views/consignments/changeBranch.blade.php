@extends('layouts.app')



@section('content')
<div class="container-fluid">
  <div id="page-wrapper" class="page-wrapper-cls">
    <div id="page-inner">
      <div class="row">
        <div class="col-md-12">
          <div>
            <div class="panel panel-default">
              <div class="panel-heading"> Bulk Branch Transfer </div>
              <div class="panel-body">
              
              <form class="form-horizontal form-prevent-multiple-submits" role="form" method="POST" action="do-change-branch">
                {{ csrf_field() }}
                <div class="form-group">
                            <label for="to_branch" class="col-md-4 control-label">Transfer To Branch</label>
                    <div class="col-md-4">
                        <select id="to_branch" class="form-control" name="to_branch" value="{{ old('to_branch') }}" required autofocus >
                            <option value="">None</option>
                            @foreach($branches as $branch)
                            <option value="{{ ucwords($branch->username) }}">{{ ucwords($branch->username) }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                        
                <div class="form-group">
                  <label class="col-md-4 control-label" for="">Enter Air WayBill Numbers</label>
                  <div class="col-md-5">
                  	<textarea name="awbs" rows="8" cols="60" style="width: 460px;" required="required" ></textarea>
                  	<br><br>
                  	<input type="submit" name="submit" value="Submit" class="btn btn-info button-prevent-multiple-submits">
                  </div>
                </div>
               </form>

                  @if(session()->has('founds') && !empty(session('founds')))
	              	<div class="alert alert-success">
	              		Branch successfully changed for shipments: 
	              		<?php
	              			foreach(session('founds') as $val)
	              				echo $val.', ';
	              		?>
	              	</div>
	              @endif

	              @if(session()->has('notfounds') && !empty(session('notfounds')))
	              	<div class="alert alert-danger">
	              		AWB not found for shipments: 
	              		<?php
	              			foreach(session('notfounds') as $val)
	              				echo $val.', ';
	              		?>
	              	</div>
	              @endif

	              @if(session()->has('errorFounds') && !empty(session('errorFounds')))
	              	<div class="alert alert-danger">
	              		Branch can't be changed for shipments: 
	              		<?php
	              			foreach(session('errorFounds') as $val)
	              				echo $val.', ';
	              		?>

	              		Shipments must be in one of these two stages: Bag Verified, Shipment Received At BRANCH. 
	              	</div>
	              @endif
                </div>
             
            </div>
            
            
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

@endsection 