@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-xs-8 col-xs-offset-2">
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
                <p>&nbsp;</p>
                <form method="GET" action="/assign-delivery-partner">
                    {{ csrf_field() }}
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="partner" class="col-md-5 control-label">Select Courier:</label>
                                <div class="col-md-7">

                                    <select class="form-control" name="courier" required autofocus>

                                        <option value="">None</option>
                                        @foreach ($couriers as $courier)
                                            <option value="{{ $courier->pickup_location_pincode }}" <?php if (isset($_GET['courier']) && $_GET['courier'] == $courier->pickup_location_pincode) {
                                                echo 'selected';
                                            } ?>>
                                                {{ $courier->pickup_location_pincode }}</option>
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
                <p>&nbsp;</p>

                <div class="row">
                    <form method="POST" action="/do-assign-delivery-partner">
                        {{ csrf_field() }}

                        <div class="row">
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="partner" class="col-md-5 control-label">Select Partner:</label>
                                    <div class="col-md-7">
                                        <select id="partner" class="form-control" name="partner" required autofocus>
                                            <option value="">None</option>
                                            <option value="Delhivery Surface (below 1.5kg)" @if (isset($_POST['partner']) && $_POST['partner'] == 'Delhivery Surface (below 1.5kg)') selected @endif>
                                                Delhivery Surface 0.5kg</option>
                                            <option value="Delhivery Surface (above 1.5kg)" @if (isset($_POST['partner']) && $_POST['partner'] == 'Delhivery Surface (above 1.5kg)') selected @endif>
                                                Delhivery Surface 5kg</option>
                                            <option value="Delhivery Express" @if (isset($_POST['partner']) && $_POST['partner'] == 'Delhivery Express') selected @endif>
                                                Delhivery Air</option>
                                            <option value="Delhivery" @if (isset($_POST['partner']) && $_POST['partner'] == 'Delhivery') selected @endif>
                                                Old Delhivery</option>
                                            <option value="Reverse Delhivery Surface (below 1.5kg)" @if (isset($_POST['partner']) && $_POST['partner'] == 'Reverse Delhivery Surface (below 1.5kg)') selected @endif>Reverse Delhivery Surface 0.5kg</option>
                                            <option value="Reverse Delhivery Surface (above 1.5kg)" @if (isset($_POST['partner']) && $_POST['partner'] == 'Reverse Delhivery Surface (above 1.5kg)') selected @endif>Reverse Delhivery Surface 5kg</option>
                                            <option value="Reverse Delhivery Express" @if (isset($_POST['partner']) && $_POST['partner'] == 'Reverse Delhivery Express') selected @endif>Reverse Delhivery Express</option>    
                                            <option value="Smartr" @if (isset($_POST['partner']) && $_POST['partner'] == 'Smartr') selected @endif>
                                                Smartr
                                            </option>
                                            <option value="ECOM Express" @if (isset($_POST['partner']) && $_POST['partner'] == 'ECOM Express') selected @endif>
                                                ECOM Express
                                            </option>
                                            <option value="Jangoes" @if (isset($_POST['partner']) && $_POST['partner'] == 'Jangoes') selected @endif>
                                                Jangoes
                                            </option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-4">
                                <div class="form-group">
                                    <label for="warehouse" class="col-md-5 control-label">Select Warehouse:</label>
                                    <div class="col-md-7">
                                        <select id="warehouse" class="form-control" name="warehouse" required autofocus>
                                            <option value="">None</option>
                                            @foreach ($warehouses as $warehouse)
                                                <option value="{{ ucfirst($warehouse->id) }}"
                                                    @if (isset($_POST['warehouse']) && $_POST['partner'] == '{{ ucfirst($warehouse->warehouse_name) }}') selected @endif>
                                                    {{ ucfirst($warehouse->warehouse_name) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-1" style="text-align: end;">
                                <div class="form-group">
                                    <button type="submit"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Assign</button>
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
                            <div class="col-md-9">
                                <div class="pull-right" style="margin-right: 22px"><strong>Total Selected : </strong><span
                                        id="total">0</span></div>
                            </div>
                        </div>


                </div>

                <div class="row">
                    @if (isset($errorMsgs) && !empty($errorMsgs))
                        <div class="col-md-12 col-md-offset-0 alert alert-danger">Errors Occured in below
                            orders:<br><br>
                            @foreach ($errorMsgs as $key => $value)
                                <strong>{{ $key }} - </strong>{{ $value }} <br>
                            @endforeach
                            <br />
                        </div>
                    @endif
                    @if (isset($apiError) && !empty($apiError))
                        <div class="col-md-12 col-md-offset-0 alert alert-danger">Following orders cannot be booked!
                            Reason:
                            API error. <br><br>
                            @foreach ($apiError as $key => $value)
                                <strong>{{ $key }} - </strong>{{ $value }} <br>
                            @endforeach
                            <br />
                        </div>
                    @endif
                    @if (isset($success) && !empty($success))
                        <div class="col-md-12 col-md-offset-0 alert alert-success"> Orders:
                            @foreach ($success as $key => $value)
                                <strong>{{ $key }}, </strong>
                            @endforeach
                            have been successfully booked.
                            <br />
                        </div>
                    @endif
                </div>

                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Orders</h3>
                            </div>
                            <div class="col col-xs-6 text-right">
                                <a href="/export-excel-assign-partner?courier=<?php if (isset($_GET['courier'])) {
                                    echo $_GET['courier'];
                                } ?>"><button type="button"
                                        class="btn btn-sm btn-primary btn-create">Export</button></a>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th>
                                        @if ($consignments->contains('current_status', 'Soft Data Upload'))
                                            <em class="fa fa-cog"
                                                style="padding-right: 0px; padding-left: 0px;"></em><input type="checkbox"
                                                onchange="checkCount();" id="checkAll">
                                        @else
                                            <em class="fa fa-cog"></em>
                                        @endif
                                    </th>
                                    <th>AWB</th>
                                    <th>Client Name</th>
                                    <th>Weight</th>
                                    <th>Courier Name</th>
                                    <th>Destination City</th>
                                    <th>Destination Pincode</th>
                                    <th>Payment Type</th>
                                    <th>Declared Amount</th>
                                    <th>Last Updated BY</th>
                                    <th>Last Updated AT</th>
                                    <th>Current Status</th>
                                </tr>
                            </thead>

                            @forelse($consignments as $consignment)
                                <tbody>
                                    <tr>
                                        <td align="center">

                                            <?php if($consignment->current_status == "Soft Data Upload"){ ?>
                                            <input type="checkbox" class='checkbox-btn' onchange="checkCount();"
                                                name="dpAssign[]" value="<?php echo $consignment->id; ?>">
                                            <?php } ?>

                                        </td>
                                        <td>{{ $consignment->awb }}</td>
                                        <td>{{ $consignment->customer_name }}</td>
                                        <td>{{ $consignment->weight }}</td>
                                        <td>{{ $consignment->pickup_location_pincode }}</td>
                                        <td>{{ $consignment->destination_city }}</td>
                                        <td>{{ $consignment->pincode }}</td>
                                        <td>{{ $consignment->payment_mode }}</td>
                                        <td>{{ $consignment->price }}</td>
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
        jQuery(document).ready(function($) {

            $('#loader').hide();

            $(function() {
                $('form').submit(function(e) {
                    $('#loader').show();
                });
            });
            
            $('#checkAll').click(function() {
                $('input:checkbox').prop('checked', this.checked);
            });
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
                        url: 'ajax-search-orders-to-assign',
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
@endsection
