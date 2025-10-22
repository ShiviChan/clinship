@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">

        <div class="row">
            <div class="col-xs-8 col-xs-offset-4">
                <img id="loading" src="{{ URL::asset('/image/loading-dash.gif') }}" style="display:none" alt="Loading..."
                    height="200" width="250">
            </div>
        </div>
        <div class="row" id="search-results">
            <div class="col-md-10 col-md-offset-1">
                <p>
                <div class="row">
                    <form method="GET" action="/pickup-tracking">

                        <div class="row">
                            <div class="col-md-4">

                                <div class="form-group">
                                    <label for="datepicker_from" class="col-md-6 control-label">Updated From Date:</label>
                                    <div class="col-md-6">
                                        <input class="form-control" type="text" name="date_from" id="datepicker_from"
                                            placeholder="yyyy-mm-dd">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="datepicker_to" class="col-md-6 control-label">Updated To Date:</label>
                                    <div class="col-md-6">
                                        <input class="form-control" type="text" name="date_to" id="datepicker_to"
                                            placeholder="yyyy-mm-dd">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">

                                <div class="form-group">
                                    <label for="to_branch" class="col-md-6 control-label">Sort By Branch:</label>
                                    <div class="col-md-6">
                                        <select id="to_branch" class="form-control" name="branch[]" multiple="multiple"
                                            autofocus>
                                            @foreach ($branches as $branch)
                                                <option value="{{ ucfirst($branch->username) }}"
                                                    {{ !empty(request('branch')) && in_array(ucfirst($branch->username), request('branch')) ? 'selected' : '' }}>
                                                    {{ ucfirst($branch->username) }}</option>
                                            @endforeach
                                            <option value="TBA"
                                                {{ !empty(request('branch')) && in_array('TBA', request('branch')) ? 'selected' : '' }}>
                                                TBA</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                        </div>
                        <div class="row">

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="customer_name" class="col-md-6 control-label">Sort By Client:</label>
                                    <div class="col-md-6">
                                        <select id="customer_name" multiple="multiple" class="form-control"
                                            name="customer_name[]" autofocus>
                                            @foreach ($customers as $customer)
                                                <option value="{{ $customer->username }}"
                                                    {{ !empty(request('customer_name')) && in_array($customer->username, request('customer_name')) ? 'selected' : '' }}>
                                                    {{ $customer->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="customer_name" class="col-md-6 control-label">Sort By Current
                                        Status:</label>
                                    <div class="col-md-6">
                                        <select id="current_status" class="form-control" name="current_status[]"
                                            multiple="multiple" autofocus>
                                            <?php $status = \Config::get('constants');
                              unset($status['deliveryStatus2'], $status['deliveryStatus4'], $status['notCollected'], $status['collected'], $status['inScanhubRev'], $status['outScanToClient'], $status['reverseFinalstatus'], $status['deliveryStatus5']);
                              foreach ($status as $key => $value) {  ?>
                                            <option value="{{ $value }}"
                                                {{ !empty(request('current_status')) && in_array($value, request('current_status')) ? 'selected' : '' }}>
                                                {{ $value }}</option>

                                            <?php } ?>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="customer_name" class="col-md-6 control-label">Choose Pickup Type:</label>
                                    <div class="col-md-6">
                                        <select name="pickuptype" id="ctl00_ContentPlaceHolder1_ddltype"
                                            class="form-control" style="width:200px;">
                                            <option @if (isset($_GET['pickuptype']) && $_GET['pickuptype'] == '0') {{ 'selected' }} @endif value="0" style="color: #000000;">Seller
                                            </option>
                                            <option @if (isset($_GET['pickuptype']) && $_GET['pickuptype'] == '1') {{ 'selected' }} @endif value="1" style="color: #000000;">Customer
                                            </option>

                                        </select>
                                    </div>
                                </div>
                            </div>


                            <div class="col-md-12" style="text-align: end; margin-top: 10px;">
                                <div class="form-group">

                                    <div class="col-md-12">
                                        <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
                                    </div>

                                </div>
                            </div>

                        </div>

                    </form>
                </div>
                <div class="col col-xs-6">
                    <h4>Total Item : <strong>{{ $pickupOrders->total() }}</strong> </h4>
                </div>
                </p>
                <br />
                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Pickup Orders  <strong></strong></h3>
                            </div>
                            <div class="col col-xs-6 text-right">

                                <a
                                    href="/pickup-tracking/exportPickupExcel?date_from=<?php if (isset($_GET['date_from'])) {
                                        echo $_GET['date_from'];
                                    } ?>&date_to=<?php if (isset($_GET['date_to'])) {
                                        echo $_GET['date_to'];
                                    } ?>&branch={{ app('request')->input('branch') ? implode(',', app('request')->input('branch')) : '' }}&customer_name= {{ app('request')->input('customer_name') ? implode(',', app('request')->input('customer_name')) : '' }}&current_status={{ app('request')->input('current_status') ? implode(',', app('request')->input('current_status')) : '' }}&pickuptype=<?php if (isset($_GET['pickuptype'])) {
    echo $_GET['pickuptype'];
} else {
    echo 0;
} ?>"><button
                                        type="button" class="btn btn-sm btn-primary btn-create">Export</button></a>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th><em class="fa fa-cog"></em></th>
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
                            </thead>

                            <?php $count = 0; ?>
                            @forelse($pickupOrders as $pickuporder)
                                <?php $count++; ?>
                                <tbody>
                                    <tr>
                                        <td>{{ $count }}</td>
                                         <td>
                                            <a target="_blank" href="/pickup-tracking/{{ $pickuporder->id }}">
                                                <span style="color: black"><strong>{{ $pickuporder->awb }}</strong></span> </a>
                                        </td>
                                        <td>{{ $pickuporder->client_name }}</td>
                                        <td>{{ $pickuporder->seller_name }}</td>
                                        <td>{{ $pickuporder->seller_pincode }}</td>
                                        <td>{{ $pickuporder->pickup_type }}</td>
                                        <td>{{ $pickuporder->current_status }}</td>
                                        <td>{{ $pickuporder->branch }}</td>
                                        <td>{{ $pickuporder->last_updated_by }}</td>
                                        <td>{{ $pickuporder->last_updated_on }}</td>
                                        <td>{{ $pickuporder->updated_at->format('Y-m-d g:i A') }}</td>
                                    </tr>



                                @empty
                                    <tr>
                                        <td colspan="11" style="text-align: center"><strong>No Pickups.</strong></td>
                                    </tr>

                                </tbody>
                            @endforelse
                        </table>

                    </div>
                    <div class="panel-footer">
                        <div class="row">
                            <div class="col col-xs-4">Page {{ $pickupOrders->currentPage() }} of
                                {{ $pickupOrders->lastPage() }}
                            </div>
                            <div class="col col-xs-8 pull-right">
                                <ul class="pagination hidden-xs pull-right">
                                    {{ $pickupOrders->appends(request()->input())->links() }}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <!--<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>-->
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script>
        //$.noConflict();  //Not to conflict with other scripts
        jQuery(document).ready(function($) {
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

            if (getUrlParameter('date_from')) {
                var date_from = getUrlParameter('date_from');
            } else {
                var date_from = new Date();
            }

            if (getUrlParameter('date_to')) {
                var date_to = getUrlParameter('date_to');
            } else {
                var date_to = new Date();
            }
            $('#datepicker_from').click(function() {
                $('#datepicker_from').datepicker('show');
            });
            $('#datepicker_to').click(function() {
                $('#datepicker_to').datepicker('show');
            });
            $("#datepicker_from").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
                showOn: 'button',
                buttonImageOnly: true,
                buttonImage: "/image/icons8-calendar.png",
            }).datepicker("setDate", date_from);

            $("#datepicker_to").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
                showOn: 'button',
                buttonImageOnly: true,
                buttonImage: "/image/icons8-calendar.png",
            }).datepicker("setDate", date_to);
        });
    </script>
    <script>
        var timer;

        function up() {
            timer = setTimeout(function() {
                var keywords = $('#search_box').val();
                if (keywords.length > 0) {
                    $("#loading").show();
                    $.ajax({
                        url: 'ajax-search-consignments',
                        method: 'GET',
                        data: {
                            keywords: keywords
                        }
                    }).done(function(response) {
                        $("#loading").hide();
                        $('#search-results').html(response);
                    });
                }
            }, 500);
        }

        function down() {
            clearTimeout(timer);
        }
    </script>
    <script>
        //$.noConflict();  //Not to conflict with other scripts
        jQuery(document).ready(function($) {
            $('#customer_name').multiselect({
                includeSelectAllOption: true,
                maxHeight: 200,
                buttonWidth: 200,
                //deselectAll:true
            });

            $('#to_branch').multiselect({
                includeSelectAllOption: true,
                maxHeight: 200,
                buttonWidth: 200,
                //deselectAll:true
            });

            $('#current_status').multiselect({
                includeSelectAllOption: true,
                maxHeight: 200,
                buttonWidth: 200,
                //deselectAll:true
            });

            /* $("button.multiselect").on("click", function () {
               var opened = $(this).parent().hasClass("open");
               if (! opened) {
                 $('.btn-group').addClass('open');
                 $("button.multiselect").attr('aria-expanded', 'true');
               } else {
                 $('.btn-group').removeClass('open');
                 $("button.multiselect").attr('aria-expanded', 'false');
               }
             });*/

            $('.multiselect-container').css('padding', '0px 12px');
            $('.multiselect-selected-text').css('float', 'left');
            //Date time change css
            $('.ui-datepicker-trigger').css('float', 'right');
            $('.ui-datepicker-trigger').css('margin-top', '-34px');
            $('.ui-datepicker-trigger').css('margin-bottom', '20px');
            $('.ui-datepicker-trigger').css('height', '34px');
            $('.ui-datepicker-trigger').css('width', '25px');
        });
    </script>

@endsection
