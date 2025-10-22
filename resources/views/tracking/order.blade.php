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
                                    Order Tracking
                                </div>
                                <div class="panel-body">

                                    @if (Session::has('success_message'))
                                        <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                    @endif

                                    @if (Session::has('error_message'))
                                        <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
                                    @endif

                                    <form class="form-horizontal" role="form" method="POST" action="tracing/order">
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
                                                    <option @if (isset($_POST['trackingtype']) && $_POST['trackingtype'] == '0') {{ 'selected' }} @endif
                                                        value="0" style="color: #000000;">Air Waybill No</option>
                                                    <option @if (isset($_POST['trackingtype']) && $_POST['trackingtype'] == '1') {{ 'selected' }} @endif
                                                        value="1" style="color: #000000;">DP Air Waybill No</option>
                                                    <option @if (isset($_POST['trackingtype']) && $_POST['trackingtype'] == '2') {{ 'selected' }} @endif
                                                        value="2" style="color: #000000;">Order No</option>
                                                    <option @if (isset($_POST['trackingtype']) && $_POST['trackingtype'] == '3') {{ 'selected' }} @endif
                                                        value="3" style="color: #000000;">Mobile No</option>

                                                </select>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <label class="col-md-4 control-label" for="exampleInputEmail1">Enter AWB Numbers
                                            </label>
                                            <div class="col-md-6">
                                                <textarea name="trackingdata" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno"
                                                    class="form-control" style="height:100px;width:450px;">
@if (isset($_POST['trackingdata']))
{{ trim($_POST['trackingdata']) }}
@endif
</textarea>
                                            </div>
                                            <br>
                                            <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4"
                                                style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                        </div>
                                        <div class="form-group">
                                            <div class="col-md-6 col-md-offset-4">
                                                <input type="submit" formaction="order" name="" value="Search Order"
                                                    id="" class="btn btn-info"> &nbsp;&nbsp;&nbsp;&nbsp;
                                                <input type="submit" formaction="exportExcel" name=""
                                                    value="Download Order" id=""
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
                                            <th scope="col">AWB</th>
                                            <th scope="col">Upload Date</th>
                                            <th scope="col">Delivery Partner AWB</th>
                                            <th scope="col">Customer Name</th>
                                            <th scope="col">Consignee Name</th>
                                            <th scope="col">City</th>
                                            <th scope="col">Updated By</th>
                                            <th scope="col">Status</th>
                                            <th scope="col">Last Updated On</th>
                                        </tr>
                                        <?php $count = 1; ?>
                                        @if (!empty($consignments))
                                            @foreach ($consignments as $consignment)
                                                <tr>
                                                    <td style="width:30px;">
                                                        {{ $count++ }}
                                                    </td>

                                                    <td style="width:0px;">
                                                        <a target="_blank" href="/orders/{{ $consignment->id }}"
                                                            style="color:Black; font-size: 13px;"><strong>{{ $consignment->awb }}</strong></a>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span style="font-size: 13px;">{{ $consignment->created_at }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span
                                                            style="font-size: 13px;">{{ $consignment->delivery_partner_awb }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span
                                                            style="font-size: 13px;">{{ $consignment->customer_name }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span style="font-size: 13px;">{{ $consignment->consignee }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span
                                                            style="font-size: 13px;">{{ $consignment->destination_city }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span
                                                            style="font-size: 13px;">{{ $consignment->last_updated_by }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span
                                                            style="font-size: 13px;">{{ $consignment->current_status }}</span>
                                                    </td>

                                                    <td style="width:0px;">
                                                        <span
                                                            style="font-size: 13px;">{{ $consignment->updated_at }}</span>
                                                    </td>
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
