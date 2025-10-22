@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row" id="search-results">
            <div class="col-md-10 col-md-offset-1">
                <p>&nbsp;</p>
                <p>&nbsp;</p>

                <div class="row">
                    <form method="GET" action="/list-manifest">
                        {{ csrf_field() }}

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="del_partner" class="col-md-5 control-label">Select Partner:</label>
                                    <div class="col-md-7">
                                        <select class="form-control" name="del_partner" autofocus>
                                            <option value="" <?php if (isset($_GET['del_partner']) && $_GET['del_partner'] == '') {
                                                echo 'selected';
                                            } ?>>None</option>
                                            @foreach ($del_partners as $del_partner)
                                                <option value="{{ $del_partner->delivery_partner }}" <?php if (isset($_GET['del_partner']) && $_GET['del_partner'] == $del_partner->delivery_partner) {
                                                    echo 'selected';
                                                } ?>>
                                                    {{ $del_partner->delivery_partner }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="warehouse" class="col-md-5 control-label">Select Warehouse:</label>
                                    <div class="col-md-7">
                                        <select class="form-control" name="warehouse" autofocus>
                                            <option value="" <?php if (isset($_GET['warehouse']) && $_GET['warehouse'] == '') {
                                                echo 'selected';
                                            } ?>>None</option>
                                            @foreach ($warehouses as $warehouse)
                                                <option value="{{ $warehouse->id }}" <?php if (isset($_GET['warehouse']) && $_GET['warehouse'] == $warehouse->id) {
                                                    echo 'selected';
                                                } ?>>
                                                    {{ $warehouse->warehouse_name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-1" style="text-align: end;">
                                <div class="form-group">
                                    <button type="submit"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Filter</button>
                                </div>
                            </div>

                        </div>
                    </form>
                    <br>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <h5 class="col-md-12 control-label">Total Records Found :
                                    <strong>{{ $consignments->total() }}</strong>
                                </h5>
                            </div>
                        </div>
                        <div class="col-md-9">
                            <div class="pull-right" style="margin-right: 22px"><strong>Total Selected : </strong><span
                                    id="total">0</span></div>
                        </div>
                    </div>


                </div>

                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Orders</h3>
                            </div>
                        </div>
                    </div>
                    <form method="POST" action="/do-print-manifest">
                        {{ csrf_field() }}
                        <div class="panel-body">
                            <div class="col-md-1" style="text-align: end;">
                                <div class="form-group">
                                    <input type="submit"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits"
                                        name="action" value="Print" />
                                </div>
                            </div>
                            <div class="col-md-11" style="text-align: right;">
                                <div class="form-group">
                                    <input type="submit"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits"
                                        name="action" value="Export" />
                                </div>
                            </div>
                            <table class="table table-striped table-bordered table-list">
                                <thead>
                                    <tr>
                                        <th>
                                            <input type="checkbox" id="checkAll" onchange="checkCount();">
                                        </th>
                                        <th>AWB</th>
                                        <th>DP AWB</th>
                                        <th>Courier Name</th>
                                        <th>Payment Mode</th>
                                        <th>Amount</th>
                                        <th>Contents</th>
                                        <th>Weight</th>
                                        <th>Destination City</th>
                                        <th>Warehouse</th>
                                        <th>Created Date</th>
                                    </tr>
                                </thead>

                                @forelse($consignments as $consignment)
                                    <tbody>
                                        <tr>
                                            <td align="center">
                                                <input type="checkbox" class='checkbox-btn' onchange="checkCount();"
                                                    name="dpAssign[]" value="<?php echo $consignment->id; ?>">

                                            </td>
                                            <td>{{ $consignment->awb }}</td>
                                            <td>{{ $consignment->delivery_partner_awb }}</td>
                                            <td>{{ $consignment->delivery_partner }}</td>
                                            <td>{{ $consignment->payment_mode }}</td>
                                            <td>{{ $consignment->price }}</td>
                                            <td>{{ $consignment->item_description }}</td>
                                            <td>{{ $consignment->weight }}</td>
                                            <td>{{ $consignment->destination_city }}</td>
                                            <td>{{ $consignment->warehouse->warehouse_name }}</td>
                                            <td>{{ Carbon\Carbon::parse($consignment->created_at)->format('d-m-Y') }}</td>
                                        </tr>
                                    </tbody>
                                    <?php //$i = $i+1;
                                    ?>
                                @empty
                                    <tbody>
                                        <tr>
                                            <td colspan="12">No Orders.</td>
                                        </tr>
                                    </tbody>
                                @endforelse
                            </table>

                        </div>
                    </form>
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
        <div id="loader"></div>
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

        function checkCount(elm) {
            var checkboxes = document.getElementsByClassName("checkbox-btn");
            var selected = [];
            for (var i = 0; i < checkboxes.length; ++i) {
                if (checkboxes[i].checked) {
                    selected.push(checkboxes[i].value);
                }
            }
            document.getElementById("total").innerHTML = selected.length;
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
            $('#checkAll').click(function() {
                $('input:checkbox').prop('checked', this.checked);
            });
        });
    </script>
@endsection
