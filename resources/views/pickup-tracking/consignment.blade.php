@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <div class="container-fluid" style="margin-top:110px;">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">

                <div class="row">
                    <div class="col-md-12">
                        <div>

                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    Pickup Shipment Tracking
                                </div>
                                <div class="panel-body">

                                    @if (Session::has('success_message'))
                                        <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                    @endif

                                    @if (Session::has('error_message'))
                                        <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
                                    @endif

                                    <form class="form-horizontal" role="form" method="POST" action="tracking/consignment">
                                        {{ csrf_field() }}

                                        <div class="form-group">

                                            <br>
                                            <br>
                                            <label class="col-md-4 control-label" for="exampleInputEmail1">Select Tracking
                                                Option
                                                <br>
                                            </label>
                                            <div class="col-md-6">
                                                <select name="trackingtype" id="ctl00_ContentPlaceHolder1_ddltype"
                                                    class="form-control" style="width:450px;">
                                                    <option @if (isset($_POST['trackingtype']) && $_POST['trackingtype'] == '0') {{ 'selected' }} @endif value="0" style="color: #000000;">Air
                                                        Waybill No</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label class="col-md-4 control-label" for="exampleInputEmail1">Enter Selected
                                                Tracking Option </label>
                                            <div class="col-md-6">
                                                <textarea name="trackingdata" rows="2" cols="20"
                                                    id="ctl00_ContentPlaceHolder1_txtwaybillororderno"
                                                    class="form-control"
                                                    style="height:100px;width:450px;">@if (isset($_POST['trackingdata'])){{ trim($_POST['trackingdata']) }} @endif</textarea>
                                            </div>
                                            <br>
                                            <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4"
                                                style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                        </div>
                                        <div class="form-group">
                                            <div class="col-md-6 col-md-offset-4">
                                                <input type="submit" formaction="consignment" name=""
                                                    value="Search Shipment" id="" class="btn btn-info">
                                                &nbsp;&nbsp;&nbsp;&nbsp;
                                                <input type="submit" formaction="exportExcel" name=""
                                                    value="Download Shipment" id=""
                                                    class="btn btn-info">&nbsp;&nbsp;&nbsp;&nbsp;
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>

                            <div>





                                <table class="table table-bordered" cellspacing="0" border="0"
                                    id="ctl00_ContentPlaceHolder1_GridView2" style="width:98%;border-collapse:collapse;">
                                    <tbody>
                                        <tr>
                                            <th scope="col">S No</th>
                                            <th>AWB</th>
                                            <th>Client Name</th>
                                            <th>Customer Name</th>
                                            <th>Customer Pincode</th>
                                            <th>Pickup Type</th>
                                            <th>Current Status</th>
                                            <th>Branch</th>
                                            <th>Last Updated BY</th>
                                            <th>Last Updated AT</th>
                                            <th>Updated At</th>
                                        </tr>


                                        <?php $count = 1; ?>
                                        @if (!empty($consignments))
                                            @foreach ($consignments as $consignment)

                                                <tr>
                                                    <td style="width:30px;">
                                                        {{ $count++ }}
                                                    </td>
                                                    <td>
                                                        <a target="_blank" href="/pickup-tracking/{{ $consignment->id }}">
                                                            <span style="color: black"><strong>{{ $consignment->awb }}</strong></span> </a>
                                                    </td>
                                                    <td>{{ $consignment->client_name }}</td>
                                                    <td>{{ $consignment->seller_name }}</td>
                                                    <td>{{ $consignment->seller_pincode }}</td>
                                                    <td>{{ $consignment->pickup_type }}</td>
                                                    <td>{{ $consignment->current_status }}</td>
                                                    <td>{{ $consignment->branch }}</td>
                                                    <td>{{ $consignment->last_updated_by }}</td>
                                                    <td>{{ $consignment->last_updated_on }}</td>
                                                    <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>
                                                </tr>

                                            @endforeach
                                        @endif
                                    </tbody>
                                </table>
                            </div>

                        </div>
                    </div>
                </div>

            </div>

        </div>
    </div>

@endsection
