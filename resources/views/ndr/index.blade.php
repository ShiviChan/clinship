@extends('layouts.app')
@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<br />
<br />
<div class="container">
    <div class="panel panel-primary">
        <div class="panel-heading">
            <div class="panel-title">
                <div class="row">
                    <div class="col-md-9">
                        <h3 style="padding:0px 0px;font-size:20px;"><strong>NDR Upload - import excel file with AWB Nos with details.</strong></h3>
                    </div>
                    <div class="col-md-3">
                        <a href="/ndr/create"><button type="button" class="btn btn-default">Download Sample File</button></a>
                    </div>

                </div>
            </div>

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
            <form style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;" action="{{ URL::to('ndr') }}" class="form-horizontal" method="post" enctype="multipart/form-data">

                <input type="file" name="import_file" />
                {{ csrf_field() }}
                <br />

                <button class="btn btn-primary">Import CSV or Excel File</button>

            </form>
            <br />


        </div>
    </div>
</div>

@endsection