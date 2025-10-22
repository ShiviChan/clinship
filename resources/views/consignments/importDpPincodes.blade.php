@extends('layouts.app')



@section('content')

<br />

<br />

<div class="container">

	<div class="panel panel-primary">

		<div class="panel-heading">

			<h3 class="panel-title" style="padding:12px 0px;font-size:25px;"><strong>Upload Delivery Partner Pin Codes</strong></h3>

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

			<div class="row" style="padding-bottom: 30px;">
				<form action="{{ URL::to('upload-dp-pincodes') }}" class="form-horizontal" method="post" enctype="multipart/form-data">
					<div class="col-md-6" style="padding-top:20px;">
						<p>To download the upload template <a href="{{URL::asset('sample/aggr_dp_pincodes_upload_format.xlsx')}}">click here</a></p>
						<br>
						<div class="form-group">
							<label for="dp" class="col-md-3 control-label col-md-offset-1" style="padding: 6px 0 0 30px;">Select DP:</label>
							<div class="col-md-5">
								<select id="dp" class="form-control" name="dp" autofocus required>
									<option value="">None</option>
									@foreach($dps as $dp)
									<option value="{{ $dp->id }}">{{ $dp->name }}</option>
									@endforeach
								</select>
							</div>
						</div>
					</div>
					<div class="col-md-6" style="border-left: 1px solid #333; margin-top:10px">
						<h3>Import File Form:</h3>


						<input type="file" name="import_file" />
						{{ csrf_field() }}
						<br />
						<button class="btn btn-primary">Import Excel File</button>

					</div>
				</form>
			</div>


		</div>

	</div>

</div>



@endsection