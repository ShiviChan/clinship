@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row" id="search-results">
            <div class="col-md-10 col-md-offset-1">
                <div class="row">
                    <div class="col-md-3">
                        <div class="form-group">
                            <h5 class="col-md-12 control-label">Total Records Found :
                                <strong>{{ $warehouses->total() }}</strong>
                            </h5>
                        </div>
                    </div>
                </div>
                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Warehouses</h3>
                            </div>
                            <div class="col col-xs-6 text-right">

                                <a href="/warehouse/create" target="_blank"><button type="button"
                                        class="btn btn-sm btn-primary btn-create">Add New</button></a>

                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th><em class="fa fa-cog"></em></th>
                                    <th>Name</th>
                                    <th>Address</th>
                                    <th>State</th>
                                    <th>City</th>
                                    <th>Pincode</th>
                                    <th>Contact</th>
                                    <th>Active</th>
                                </tr>
                            </thead>

                            @forelse($warehouses as $warehouse)
                                <tbody>
                                    <tr>
                                        <td align="center" style="width: 100px">
                                            <a class="btn btn-default" href="/warehouse/{{ $warehouse->id }}/edit"><em
                                                    class="fa fa-pencil"></em></a>

                                            <form action="/warehouse/{{ $warehouse->id }}" method="POST" class="pull-right"
                                                onsubmit="return confirm('Are you sure you want to delete?')">
                                                {{ csrf_field() }} {{ method_field('DELETE') }}<button type="submit"
                                                    class="btn btn-danger"><em class="fa fa-trash"></em></button></form>

                                        </td>
                                        <td>{{ $warehouse->warehouse_name }}</td>
                                        <td>{{ $warehouse->warehouse_address }}</td>
                                        <td>{{ $warehouse->warehouse_state }}</td>
                                        <td>{{ $warehouse->warehouse_city }}</td>
                                        <td>{{ $warehouse->warehouse_pincode }}</td>
                                        <td>{{ $warehouse->warehouse_contact }}</td>
                                        <td>
                                            @if ($warehouse->is_active == '0')
                                                No
                                            @else
                                                Yes
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>

                            @empty
                                <tbody>
                                    <tr>
                                        <td colspan="10">No Warehouses.</td>
                                    </tr>
                                </tbody>
                            @endforelse
                        </table>

                    </div>
                    <div class="panel-footer">
                        <div class="row">
                            <div class="col col-xs-4">Page {{ $warehouses->currentPage() }} of
                                {{ $warehouses->lastPage() }}
                            </div>
                            <div class="col col-xs-8 pull-right">
                                <ul class="pagination hidden-xs pull-right">
                                    {{ $warehouses->appends(request()->input())->links() }}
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
