@extends('layouts.app')

@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <div class="container-fluid" style="margin-top:110px;">
        <div id="page-wrapper" class="page-wrapper-cls">

            <div class="panel panel-default">
                <div class="panel-heading">
                    Message Log
                </div>
                <div class="panel-body">
                    @if (isset($success) && !empty($success))
                        <div class="col-md-12 col-md-offset-0 alert alert-success"> Orders:
                            @foreach ($success as $key => $value)
                                <strong>{{ $key }}, </strong>
                            @endforeach
                            have been successfully updated
                            <br />
                        </div>
                    @endif

                    @if (isset($errorMsgs) && !empty($errorMsgs))
                        <div class="col-md-12 col-md-offset-0 alert alert-danger">Errors Occured in below orders:<br><br>
                            @foreach ($errorMsgs as $key => $value)
                                <strong>{{ $key }} - </strong>{{ $value }} <br>
                            @endforeach
                            <br />
                        </div>
                    @endif

                    @if (isset($notfounds) && !empty($notfounds))
                        <div class="col-md-12 col-md-offset-0 alert alert-danger"> Orders:
                            @foreach ($notfounds as $key => $value)
                                <strong>{{ $key }}, </strong>
                            @endforeach
                            not found
                            <br />
                        </div>
                    @endif
                </div>
            </div>


            <div id="page-inner">
                <div class="row">
                    <div class="col-md-12">
                        <div>
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    Manual Status Update Panel
                                </div>
                                <div class="panel-body">
                                    <form class="form-horizontal" role="form" name="Form"
                                        onsubmit="return validateForm()" method="POST" action="/order-status-update">
                                        {{ csrf_field() }}
                                        <!--<input type="hidden" name="action"     value="show" />-->
                                        @if ($errors->any())
                                            <div class="alert alert-danger">
                                                <ul>
                                                    @foreach ($errors->all() as $error)
                                                        <li>{{ $error }}</li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        @endif
                                        <div class="form-group">
                                            <label for="exampleInputEmail1" class="col-md-4 control-label">Status</label>
                                            <div class="col-md-6">

                                                <select id="status" class="form-control" name="status"
                                                    value="{{ old('status') }}" required autofocus>

                                                    <option value="">Please Select Order Status</option>
                                                    <option value="Booked" title="">Booked</option>
                                                    <option value="Not Picked/Not Handed Over" title="">Not Picked/Not
                                                        Handed Over</option>
                                                    <option value="In Transit" title="">In Transit</option>
                                                    <option value="Out For Delivery" title="">Out For Delivery
                                                    </option>
                                                    <option value="Delivered" title="">Delivered</option>
                                                    <option value="Undelivered" title="">Undelivered</option>
                                                    <option value="RTO In Transit" title="">RTO In Transit</option>
                                                    <option value="RTO Delivered" title="">RTO Delivered
                                                    </option>
                                                    <option value="Lost" title="">Lost</option>
                                                    <option value="Damaged" title="">Damaged</option>
                                                    <option value="Unclaimed Goods" title="">Unclaimed Goods</option>
                                                    <option value="RVP Pickup Done" title="">RVP Pickup Done</option>
                                                    <option value="RVP Pickup Not Ready" title="">RVP Pickup Not Ready
                                                    </option>
                                                    <option value="RVP Pickup Rescheduled by Customer" title="">RVP Pickup Rescheduled by Customer</option>
                                                    <option value="RVP Pickup Pending" title="">RVP Pickup Pending
                                                    </option>
                                                    <option value="RVP Cancelled By Customer" title="">RVP Cancelled
                                                        By Customer</option>
                                                    <option value="RVP Delivered" title="">RVP Delivered</option>
                                                    <option value="RVP Non Serviceable" title="">RVP Non Serviceable
                                                    </option>
                                                    <option value="RVP Reached Maximum Attempt Count" title="">RVP
                                                        Reached Maximum Attempt Count</option>
                                                    <option value="RVP Not Picked Up" title="">RVP Not Picked Up
                                                    </option>
                                                    <option value="RVP Cancelled" title="">RVP Cancelled</option>
                                                    <option value="Customer Not Responding / Not Reachable" title="">
                                                        Customer Not Responding / Not Reachable</option>
                                                    <option value="Wrong Number / Switched Off" title="">Wrong Number
                                                        / Switched Off</option>
                                                    <option value="Pincode Non Serviceable" title="">Pincode Non Serviceable</option>    
                                                </select>
                                            </div>
                                        </div>

                                        <div class="form-group">
                                            <label for="exampleInputEmail1" class="col-md-4 control-label">Waybill</label>
                                            <div class="col-md-6">
                                                <textarea name="awbs" id="awbs" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybill"
                                                    class="form-control" placeholder="Enter waybill and press submit button." style="height:150px;" required>
@if (isset($_POST['awbs']))
{{ trim($_POST['awbs']) }}
@endif
</textarea><br>
                                            </div>
                                        </div>

                                        <div id="delivered-date-time-delivered-div" class="form-group">
                                            <label for="delivered-date-time-delivered" class="col-md-4 control-label">Update
                                                Date & Time:</label>
                                            <div class="col-md-6">
                                                <input id="delivered-date-time-delivered" class="form-control"
                                                    type="text" name="delivered_date_time" id="delivered_date_time"
                                                    placeholder="yyyy-mm-dd" autocomplete="off">
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <div class="col-md-6 pull-right">
                                                <button type="submit" class="btn btn-primary">
                                                    Submit
                                                </button>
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
    </div>
    <div id="loader"></div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-timepicker-addon/1.6.3/i18n/jquery-ui-timepicker-addon-i18n.js">
    </script>
    <script src="https://cdn.jsdelivr.net/jquery.ui.timepicker.addon/1.4.5/jquery-ui-timepicker-addon.min.js"></script>
    <script>
        jQuery(document).ready(function($) {
            $('#loader').hide();
            $(function() {
                $('form').submit(function(e) {
                    $('#loader').show();
                });
            });
            var getUrlParameter = function getUrlParameter(sParam) {
                var sPageURL = decodeURIComponent(window.location.search.substring(1)),
                    sURLVariables = sPageURL.split('&'),
                    sParameterName,
                    i;

                for (i = 0; i < sURLVariables.length; i++) {
                    sParameterName = sURLVariables[i].split('=');

                    if (sParameterName[0] === sParam) {
                        return sParameterName[1] === undefined ? true : sParameterName[1];
                    }
                }
            };
            if (getUrlParameter(' delivered_date_time')) {
                var date_from = getUrlParameter('delivered_date_time');
            } else {
                var date_from = new Date();
            }
            $("#delivered-date-time-delivered").datetimepicker({
                changeMonth: true,
                changeYear: true,
                showSecond: true,
                dateFormat: 'yy-mm-dd',
                timeFormat: 'HH:mm:ss',
                defaultDate: new Date(),
            }).datetimepicker("setDate", date_from);
        });
    </script>
@endsection
