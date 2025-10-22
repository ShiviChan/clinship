@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-xs-8 col-xs-offset-2" style="margin-top:10px; z-index:0">
                <div class="input-group">
                    <div class="input-group-btn search-panel">
                        <button type="button" class="btn btn-default dropdown-toggle" data-toggle="dropdown">
                            <span id="search_concept">Search: </span></span>
                        </button>

                    </div>
                    <input type="hidden" name="search_param" value="all" id="search_param">
                    <input type="text" class="form-control" name="x" id="search_box"
                        placeholder="Enter multiple Order numbers separated by space.." onkeyup="up()" onkeydown="down()">
                    <span class="input-group-btn">
                        <button class="btn btn-default" type="button"><i class="fa fa-search" aria-hidden="true"></i>
                        </button>
                    </span>
                </div>
            </div>
            <p>&nbsp;</p>
        </div>
        <div class="row">
            <div class="col-xs-8 col-xs-offset-4">
                <img id="loading" src="{{ URL::asset('/image/loading-dash.gif') }}" style="display:none" alt="Loading..."
                    height="200" width="250">
            </div>
        </div>
        <div class="row" id="search-results">
            <div class="col-md-10 col-md-offset-1">

                <div class="row" style="margin-top: 40px">
                    <form method="GET" action="/orders">

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="datepicker_from" class="col-md-5 control-label">From Date:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="date_from" id="datepicker_from"
                                            placeholder="yyyy-mm-dd">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="datepicker_to" class="col-md-5 control-label">To Date:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="date_to" id="datepicker_to"
                                            placeholder="yyyy-mm-dd">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="to_branch" class="col-md-5 control-label">Sort By Partner:</label>
                                    <div class="col-md-7">
                                        <select id="to_branch" class="form-control" name="del_partner[]" multiple="multiple"
                                            autofocus>
                                            @foreach ($del_partners as $del_partner)
                                                <option value="{{ ucfirst($del_partner->delivery_partner) }}"
                                                    {{ !empty(request('del_partner')) && in_array(ucfirst($del_partner->delivery_partner), request('del_partner')) ? 'selected' : '' }}>
                                                    {{ ucfirst($del_partner->delivery_partner) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="customer_name" class="col-md-5 control-label">Sort By Client:</label>
                                    <div class="col-md-7">
                                        <select id="customer_name" multiple="multiple" class="form-control"
                                            name="customer_name[]" autofocus>
                                            @foreach ($customers as $customer)
                                                <option value="{{ $customer->username }}"
                                                    {{ !empty(request('customer_name')) && in_array($customer->username, request('customer_name')) ? 'selected' : '' }}>
                                                    {{ $customer->name }}</option>
                                            @endforeach
                                            <option value="1"
                                                {{ !empty(request('customer_name')) && in_array('1', request('customer_name')) ? 'selected' : '' }}>
                                                Walk In</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="customer_name" class="col-md-5 control-label">Sort By Status:</label>
                                    <div class="col-md-7">
                                        <select id="current_status" class="form-control" name="current_status[]"
                                            multiple="multiple" autofocus>
                                            <?php $status = \Config::get('constants3pl');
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
                                    <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
                                </div>
                            </div>
                        </div>
                        <br>
                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5 class="col-md-12 control-label">Total Records Found :
                                        <strong>{{ $consignments->total() }}</strong>
                                    </h5>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Orders</h3>
                            </div>
                            <div class="col col-xs-6 text-right">
                                @if (Auth::user()->username == 'Dwarka-Hub')
                                    <a href="/bulk-delete" target="_blank"><button type="button"
                                            class="btn btn-sm btn-danger btn-create">Bulk Delete</button></a>
                                @endif
                                <a href="/orders/create" target="_blank"><button type="button"
                                        class="btn btn-sm btn-primary btn-create">Add New</button></a>
                                <a
                                    href="/orders/exportExcel?date_from=<?php if (isset($_GET['date_from'])) {
                                        echo $_GET['date_from'];
                                    } ?>&date_to=<?php if (isset($_GET['date_to'])) {
                                        echo $_GET['date_to'];
                                    } ?>&customer_name={{ app('request')->input('customer_name') ? implode(',', app('request')->input('customer_name')) : '' }}&current_status={{ app('request')->input('current_status') ? implode(',', app('request')->input('current_status')) : '' }}&del_partner={{ app('request')->input('del_partner') ? implode(',', app('request')->input('del_partner')) : '' }}"><button
                                        type="button" class="btn btn-sm btn-primary btn-create">Export</button></a>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th><em class="fa fa-cog"></em></th>
                                    <!--<th class="hidden-xs">ID</th>-->
                                    <th>AWB</th>
                                    <th>Order ID</th>
                                    <th>3PL AWB</th>
                                    <th>Client Name</th>
                                    <th>Payment Type</th>
                                    <th>Amount</th>
                                    <th>Pincode</th>
                                    <th>Last Updated BY</th>
                                    <th>Last Updated AT</th>
                                    <th>Current Status</th>
                                </tr>
                            </thead>
                            <!--<?php $action = false;
                            $rto_count = 0; //$i=0;
                            ?>-->
                            @forelse($consignments as $consignment)
                                <!--
                                                                                                                                                                                  <?php if (empty($consignment->rto_reason)) {
                                                                                                                                                                                      $action = true;
                                                                                                                                                                                  } else {
                                                                                                                                                                                      $rto_count = $rto_count + 1;
                                                                                                                                                                                  } ?>
                                                                                                                                                                                  -->
                                <tbody>
                                    <tr>
                                        <td align="center">
                                            <a target="_blank" class="btn btn-default"
                                                href="/orders/{{ $consignment->id }}"><em class="fa fa-eye"></em></a>
                                            @if (Auth::user()->username == 'Dwarka-Hub')
                                                <a target="_blank" class="btn btn-default"
                                                    href="/orders/{{ $consignment->id }}/edit"><em
                                                        class="fa fa-pencil"></em></a>
                                            @endif

                                            <div class="col-xs-6 col-md-3">
                                                @if ($consignment->is_walk_in == 1)
                                                    <form action="/do-print-walkin-receipt" method="POST">
                                                        {{ csrf_field() }}
                                                        <input type="hidden" name="conId"
                                                            value="{{ $consignment->id }}"> <button type="submit"
                                                            class="btn btn-default"><em class="fa fa-print"></em></button>
                                                    </form>
                                                @endif
                                            </div>

                                            {{-- <form action="/orders/{{ $consignment->id }}" method="POST"
                                                class="pull-right"
                                                onsubmit="return confirm('Are you sure you want to delete?')">
                                                {{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit"
                                                    class="btn btn-danger"><em class="fa fa-trash"></em></button></form> --}}

                                        </td>
                                        <!--<td class="hidden-xs">{{ $consignment->id }}</td>-->
                                        <td>{{ $consignment->awb }}</td>
                                        <td>{{ $consignment->order_id }}</td>
                                        <td>{{ $consignment->delivery_partner_awb }}</td>
                                        <td>{{ $consignment->customer_name }}</td>
                                        <td>{{ $consignment->payment_mode }}</td>

                                        <td>
                                            @if (strtoupper($consignment->payment_mode) == 'COD')
                                                {{ $consignment->collectable_value }}
                                            @else
                                                {{ 0 }}
                                            @endif
                                        </td>
                                        <td>{{ $consignment->pincode }}</td>
                                        <td>{{ $consignment->last_updated_by }}</td>
                                        <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>
                                        <td>{{ $consignment->current_status }}</td>
                                    </tr>
                                </tbody>
                                <?php //$i = $i+1;
                                ?>
                            @empty
                                <tbody>
                                    <tr>
                                        <td colspan="10">No Orders.</td>
                                    </tr>
                                </tbody>
                            @endforelse
                        </table>
                        <!--<?php echo 'RTO Found : ' . $rto_count; ?>-->
                    </div>
                    <div class="panel-footer">
                        <div class="row">
                            <div class="col col-xs-4">Page {{ $consignments->currentPage() }} of
                                {{ $consignments->lastPage() }}
                            </div>
                            <div class="col col-xs-8 pull-right">
                                <ul class="pagination hidden-xs pull-right">
                                    {{ $consignments->appends(request()->input())->links() }}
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
                        url: 'ajax-search-orders',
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
                enableFiltering: true,
                enableCaseInsensitiveFiltering: true,
                //deselectAll:true
            });

            $('#to_branch').multiselect({
                includeSelectAllOption: true,
                maxHeight: 200,
                buttonWidth: 200,
                enableFiltering: true,
                enableCaseInsensitiveFiltering: true,
                //deselectAll:true
            });

            $('#current_status').multiselect({
                includeSelectAllOption: true,
                maxHeight: 200,
                buttonWidth: 200,
                enableFiltering: true,
                enableCaseInsensitiveFiltering: true,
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
