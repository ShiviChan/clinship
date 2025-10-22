@extends('layouts.app')

@section('content')
<br/>
<br/>
	<div class="container">		
		<div class="panel panel-primary">
		  <div class="panel-heading">
		    <h3 class="panel-title" style="padding:12px 0px;font-size:25px;"><strong>RTO Upload - import excel file with AWB Nos for processing consignment RTO.</strong></h3>
		  </div>
		  <div class="panel-body">

		  		@if ($message = Session::get('success_message'))
					<div class="alert alert-success alert-dismissable" role="alert">
						  <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
						{{ Session::get('success_message') }}
					</div>
				@endif

				@if ($message = Session::get('error_message'))
					<div class="alert alert-danger alert-dismissable" role="alert">
						  <a href="#" class="close" data-dismiss="alert" aria-label="close">&times;</a>
						{{ Session::get('error_message') }}
					</div>
				@endif

				<h3>Import File:</h3>
				<form style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;" action="{{ URL::to('rto/rto_process') }}" class="form-horizontal" method="post" enctype="multipart/form-data">

					<input type="file" name="import_file" />
					{{ csrf_field() }}
					<br/>

					<button class="btn btn-primary">Import CSV or Excel File</button>

				</form>
				<br/>

		    	<!--
		    	<h3>Export File From Database:</h3>
		    	<div style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;"> 		
			    	<a href="{{ url('api/downloadExcel/xls') }}"><button class="btn btn-success btn-lg">Download Excel xls</button></a>
					<a href="{{ url('api/downloadExcel/xlsx') }}"><button class="btn btn-success btn-lg">Download Excel xlsx</button></a>
					<a href="{{ url('api/downloadExcel/csv') }}"><button class="btn btn-success btn-lg">Download CSV</button></a>
		    	</div>
		    	-->

		  </div>
		</div>
	</div>

@endsection
