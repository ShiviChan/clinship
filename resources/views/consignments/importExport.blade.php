@extends('layouts.app')
@section('content')
<div class="container">

	<div class="panel panel-primary">
		<div class="panel-heading">
			<h3 class="panel-title" style="padding:12px 0px;font-size:25px;"><strong>Consigmnets Import API - import client csv or excel file into this logistics system </strong></h3>
		</div>
		<div class="panel-body">
			@if ($message = Session::get('success'))
			<div class="alert alert-success" role="alert">
				{{ Session::get('success') }}
			</div>
			@endif

			@if ($message = Session::get('error'))
			<div class="alert alert-danger" role="alert">
				{{ Session::get('error') }}
			</div>
			@endif
			<h3>Import File Form:</h3>
			<form style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;" class="form-prevent-multiple-submits" action="{{ URL::to('api/importExcel') }}" class="form-horizontal" method="post" enctype="multipart/form-data">
				<input type="file" name="import_file" />
				{{ csrf_field() }}
				<br />
				<button class="btn btn-primary button-prevent-multiple-submits">Import CSV or Excel File</button>
			</form>
			<br />
			<h3>Import Pickup File Form:</h3>
			<form style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;" class="form-prevent-multiple-submits" action="{{ URL::to('api/pickupImportExcel') }}" class="form-horizontal" method="post" enctype="multipart/form-data">
				<input type="file" name="import_file" />
				{{ csrf_field() }}
				<br />
				<button class="btn btn-primary button-prevent-multiple-submits">Import CSV or Excel File</button>
			</form>
			<br />
			<h3>Export File From Database:</h3>
			<div style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;">
				<a href="{{ url('api/downloadExcel') }}"><button class="btn btn-success btn-lg">Download Excel</button></a>
			</div>
		</div>
	</div>
</div>

<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection