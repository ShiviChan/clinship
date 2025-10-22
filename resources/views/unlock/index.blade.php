@extends('layouts.app')
@section('content')
<div class="container-fluid" style="margin-top:110px;">

    <div class="panel panel-default">
        <div class="panel-heading">
            Get Shipment Unlock
        </div>
        <div class="panel panel-default" style="margin: 10px;">
            <div class="panel-heading">
                <span style="color: gray; font-weight: bold;">Message Logs.</span>
            </div>
            <div class="panel-body">
                @if(Session::has('error_message'))
                @if (session('error_message') !=null && session('error_message') !='')
                <div class="alert alert-danger"><strong> {!!'Invalid Awb\'s : '!!} {!! session('error_message') !!} </strong> </div>
                @endif
                @endif
                @if(Session::has('success_message'))
                @if (session('success_message') !=null && session('success_message') !='')
                <div class="alert alert-success"><strong> {!!'Unlocked Awb\'s : '!!} {!! session('success_message') !!} </strong> </div>
                @endif
                @endif
            </div>

        </div>
        <div class="panel-body">
            <form action="unlock" method="POST">
                {{ csrf_field() }}
                <div class="row">
                    <div class="col-md-6 col-md-offset-3">
                        <div class="form-group">
                            <label for="awbnumbers" id="lable">Input AWB Numbers</label><br>
                            <textarea id="awb" name="awbs" rows="6" cols="30" class="form-control" placeholder="Enter AWB." required></textarea>
                        </div>
                        <div class="form-group">
                            <input formaction="unlock" class="btn btn-info" id="button" type="submit" value="Unlock">
                        </div>
                    </div>
            </form>
        </div>

    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection