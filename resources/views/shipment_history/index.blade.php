@extends('layouts.app')

@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<div class="container-fluid">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">

            <div class="row">
                <div class="col-md-12">
                    <div>

                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Get Undelivered History
                            </div>
                            <div class="panel-body">

                                @if(Session::has('success_message'))
                                <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                @endif

                                @if(Session::has('error_message'))
                                <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
                                @endif

                                <form class="form-horizontal" role="form" method="POST" action="/get_shipment_history">
                                    {{ csrf_field() }}

                                    <div class="form-group">

                                        <br>
                                        <br>
                                        <label class="col-md-4 control-label" for="exampleInputEmail1">Select Tracking Option
                                            <br>
                                        </label>
                                        <div class="col-md-6">
                                            <select name="trackingtype" id="ctl00_ContentPlaceHolder1_ddltype" class="form-control" style="width:450px;" disabled>
                                                <option @if(isset($_POST['trackingtype']) && $_POST['trackingtype']=='0' ) {{ 'selected' }} @endif value="0" style="color: #000000;">Air Waybill No</option>
                                                <option @if(isset($_POST['trackingtype']) && $_POST['trackingtype']=='1' ) {{ 'selected' }} @endif value="1" style="color: #000000;">Order No</option>
                                                <option @if(isset($_POST['trackingtype']) && $_POST['trackingtype']=='2' ) {{ 'selected' }} @endif value="2" style="color: #000000;">Mobile No</option>

                                            </select>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label class="col-md-4 control-label" for="exampleInputEmail1">Enter Selected Tracking Option </label>
                                        <div class="col-md-6">
                                            <textarea name="trackingdata" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno" class="form-control" style="height:100px;width:450px;">@if(isset($_POST['trackingdata'])){{ trim($_POST['trackingdata']) }}@endif</textarea>
                                        </div>
                                        <br>
                                        <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4" style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                    </div>
                                    <div class="form-group">
                                        <div class="col-md-6 col-md-offset-4">
                                            <input type="submit" formaction="get_shipment_history" name="" value="Download Shipment" id="" class="btn btn-info">&nbsp;&nbsp;&nbsp;&nbsp;
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>

@endsection