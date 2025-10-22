@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <p>&nbsp;</p>
        </div>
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
                        placeholder="Enter multiple Awb numbers separated by space.." onkeyup="up()" onkeydown="down()">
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
        <div class="row">
            <p>&nbsp;</p><br>
        </div>
        <div class="row" id="search-results">
            <div class="col-md-10 col-md-offset-1">
                <div class="row">

                    <div class="row">
                        <form method="POST" action="/print-label">
                            {{ csrf_field() }}

                            <div class="row">
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="customer_name" class="col-md-5 control-label">Sort By
                                            Client:</label>
                                        <div class="col-md-7">

                                            <select id="customer_name" class="form-control" name="customer_name[]"
                                                multiple="multiple" autofocus>
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->username }}"
                                                        {{ !empty(request('customer_name')) && in_array($customer->username, request('customer_name')) ? 'selected' : '' }}>
                                                        {{ $customer->username }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="to_branch" class="col-md-5 control-label">Sort By Partner:</label>
                                        <div class="col-md-7">
                                            <select id="to_branch" class="form-control" name="del_partner[]"
                                                multiple="multiple" autofocus>
                                                @foreach ($del_partners as $del_partner)
                                                    <option value="{{ ucfirst($del_partner->delivery_partner) }}"
                                                        {{ !empty(request('del_partner')) && in_array(ucfirst($del_partner->delivery_partner), request('del_partner')) ? 'selected' : '' }}>
                                                        {{ ucfirst($del_partner->delivery_partner) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-group">
                                        <label for="to_branch" class="col-md-5 control-label">Records Per Page:</label>
                                        <div class="col-md-7">
                                            <select class="form-control" name="recordPerPage" autofocus>

                                                <option value="20" @if (isset($_POST['recordPerPage']) && $_POST['recordPerPage'] == '20') selected @endif>20
                                                </option>
                                                <option value="50" @if (isset($_POST['recordPerPage']) && $_POST['recordPerPage'] == '50') selected @endif>50
                                                </option>
                                                <option value="100" @if (isset($_POST['recordPerPage']) && $_POST['recordPerPage'] == '100') selected @endif>100
                                                </option>
                                                <option value="200" @if (isset($_POST['recordPerPage']) && $_POST['recordPerPage'] == '200') selected @endif>200
                                                </option>
                                                <option value="500" @if (isset($_POST['recordPerPage']) && $_POST['recordPerPage'] == '500') selected @endif>500
                                                </option>
                                            </select>
                                        </div>
                                    </div>
                                </div>

                            </div><br>
                            <div class="row">
                                <div class="col-md-2 col-md-offset-10">
                                    <div class="form-group">
                                        <button type="submit"
                                            class="btn btn-sm btn-primary btn-create pull-right">Filter</button>
                                    </div>
                                </div>
                            </div>
                            <br>

                        </form>
                    </div>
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
                                <h3 class="panel-title">Print Label</h3>
                            </div>
                            <div class="col col-xs-6">

                            </div>
                        </div>
                    </div>
                    <form method="POST" action="/do-print-label">
                        {{ csrf_field() }}
                        <div class="panel-body">
                            <div class="col-md-1" style="text-align: end;">
                                <div class="form-group">
                                    <button type="submit"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Print
                                        Label</button>
                                </div>
                            </div>
                            <table class="table table-striped table-bordered table-list">
                                <thead>
                                    <tr>
                                        <th>
                                            @if ($consignments->contains('current_status', 'Booked'))
                                                <em class="fa fa-cog"
                                                    style="padding-right: 0px; padding-left: 0px;"></em><input
                                                    type="checkbox" id="checkAll" onchange="checkCount();">
                                            @else
                                                <em class="fa fa-cog"></em>
                                            @endif
                                        </th>
                                        <th>AWB</th>
                                        <th>Delivery Partner AWB</th>
                                        <th>Client Name</th>
                                        <th>Delivery Partner</th>
                                        <th>Destination City</th>
                                        <th>Destination Pincode</th>
                                        <th>Payment Type</th>
                                        <th>Amount</th>
                                        <th>Last Updated BY</th>
                                        <th>Last Updated AT</th>
                                        <th>Current Status</th>
                                    </tr>
                                </thead>

                                @forelse($consignments as $consignment)
                                    <tbody>
                                        <tr>
                                            <td align="center">

                                                <?php if($consignment->current_status == "Booked"){ ?>
                                                <input type="checkbox" class='checkbox-btn' onchange="checkCount();"
                                                    name="dpAssign[]" value="<?php echo $consignment->id; ?>">
                                                <?php } ?>

                                            </td>
                                            <td>{{ $consignment->awb }}</td>
                                            <td>{{ $consignment->delivery_partner_awb }}</td>
                                            <td>{{ $consignment->customer_name }}
                                            @if (isset($consignment->users->user_preferences) && $consignment->users->user_preferences->isNotEmpty())
                                                @foreach ($consignment->users->user_preferences as $preference)
                                                    <input type="hidden" name="user_preferences[]" value="{{ $preference->id }}">
                                                @endforeach
                                            @endif
                                            </td>
                                            <td>{{ $consignment->delivery_partner }}</td>
                                            <td>{{ $consignment->destination_city }}</td>
                                            <td>{{ $consignment->pincode }}</td>
                                            <td>{{ $consignment->payment_mode }}</td>
                                            <td>
                                                @if (strtoupper($consignment->payment_mode) == 'COD')
                                                    {{ $consignment->collectable_value }}
                                                @else
                                                    {{ 0 }}
                                                @endif
                                            </td>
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

        var timer;

        function up() {
            timer = setTimeout(function() {
                var keywords = $('#search_box').val();
                if (keywords.length > 0) {
                    $("#loading").show();
                    $.ajax({
                        url: 'ajax-print-orders',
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
        jQuery(document).ready(function($) {

            $('#checkAll').click(function() {
                $('input:checkbox').prop('checked', this.checked);
            });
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
