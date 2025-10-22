@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row" id="search-results">
            <div>
                <div class="row" style="margin-top: 150px">
                    <form action="/cod-remit" enctype="multipart/form-data">

                        <div class="row" style="margin-bottom: 20px">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="to_branch" class="col-md-5 control-label">Client:</label>
                                    <div class="col-md-7">
                                        <select class="form-control" name="customer_name" autofocus required>
                                            <option value="">None</option>
                                            @foreach ($clients as $client)
                                                <option value="{{ $client->id }}"
                                                    {{ isset($_GET['customer_name']) && $_GET['customer_name'] == $client->id ? 'selected' : '' }}>
                                                    {{ ucfirst($client->username) }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <fieldset>
                                    <div class="control-group">
                                        <div class="controls">
                                            <label for="order_date" class="col-md-5 control-label">Order From:</label>
                                            <div class="col-md-7">
                                                <input class="form-control" type="text" name="order_date"
                                                    id="datepicker_from" placeholder="yyyy-mm-dd">
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                            </div>

                            <div class="col-md-3">
                                <fieldset>
                                    <div class="control-group">
                                        <div class="controls">
                                            <label for="delivered_date" class="col-md-5 control-label">Delivered
                                                Till:</label>
                                            <div class="col-md-7">
                                                <input class="form-control" type="text" name="delivered_date"
                                                    id="datepicker_to" placeholder="yyyy-mm-dd">
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="bank" class="col-md-5 control-label">Bank Name:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="bank"
                                            value="{{ isset($_GET['customer_name']) ? $bank_details->bank : '' }}" readonly>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="row" style="margin-bottom: 30px">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="account" class="col-md-5 control-label">Account No.:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="account"
                                            value="{{ isset($_GET['customer_name']) ? $bank_details->account : '' }}"
                                            readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="actual_remit" class="col-md-5 control-label">Actual Amount:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="actual_remit" value="0"
                                            readonly>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="remit_amt" class="col-md-5 control-label">Custom Amount:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="remit_amt" value="0">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="transaction_id" class="col-md-5 control-label">Transaction Id:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="transaction_id" value="">
                                    </div>
                                </div>
                            </div>


                        </div>
                        <div class="row" style="margin-bottom: 20px">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="receipt" class="col-md-5 control-label">Upload Receipt:</label>
                                    <div class="col-md-7">
                                        <input type="file" name="receipt">
                                    </div>

                                </div>
                            </div>
                            <div class="col-md-3">
                                <fieldset>
                                    <div class="control-group">
                                        <div class="controls">
                                            <label for="remit_date" class="col-md-5 control-label">Remit Date:</label>
                                            <div class="col-md-7">
                                                <input class="form-control" type="text" name="remit_date"
                                                    id="datepicker_to2" placeholder="yyyy-mm-dd">
                                            </div>
                                        </div>
                                    </div>
                                </fieldset>
                            </div>
                            <div class="col-md-3 col-md-offset-3 text-right" style="padding-right: 27px;">
                                <div class="form-group">
                                    <button type="submit" formmethod="get"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Filter</button>
                                </div>
                            </div>
                            <br>

                        </div>

                        <div class="row">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <h5 class="col-md-12 control-label"><strong>Total Records Found :</strong>
                                        {{ $consignments->total() }}
                                    </h5>
                                </div>
                            </div>
                            <div class="col-md-9">
                                <div class="pull-right" style="margin-right: 22px"><strong>Total Selected : </strong><span
                                        id="total">0</span></div>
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

                            {{ csrf_field() }}
                            <div class="panel-body">
                                <div class="col-md-12" style="text-align: right;">
                                    <div class="form-group">
                                        <button type="submit" formmethod="post"
                                            class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Submit</button>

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
                                            <th>COD Amount</th>
                                            <th>Client</th>
                                            <th>Status</th>
                                            <th>Destination City</th>
                                            <th>Order Date</th>
                                            <th>Delivered Date</th>
                                        </tr>
                                    </thead>

                                    @forelse($consignments as $consignment)
                                        <tbody>
                                            <tr>
                                                <td align="center">
                                                    <input type="checkbox" class='checkbox-btn' onchange="checkCount();"
                                                        name="doRemit[]" value="<?php echo $consignment->id; ?>">

                                                </td>
                                                <td>{{ $consignment->awb }}</td>
                                                <td>{{ $consignment->delivery_partner_awb }}</td>
                                                <td>{{ $consignment->delivery_partner }}</td>
                                                <td>{{ $consignment->payment_mode }}</td>
                                                <td>{{ $consignment->collectable_value }}</td>
                                                <td>{{ $consignment->customer_name }}</td>
                                                <td>{{ $consignment->mapped_status }}</td>
                                                <td>{{ $consignment->destination_city }}</td>
                                                <td>{{ Carbon\Carbon::parse($consignment->created_at)->format('d-m-Y') }}
                                                </td>
                                                <td>{{ Carbon\Carbon::parse($consignment->updated_at)->format('d-m-Y') }}
                                                </td>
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

            if (getUrlParameter('order_date')) {
                var order_date = getUrlParameter('order_date');
            } else {
                var order_date = new Date();
            }

            if (getUrlParameter('delivered_date')) {
                var delivered_date = getUrlParameter('delivered_date');
            } else {
                var delivered_date = new Date();
            }

            if (getUrlParameter('remit_date')) {
                var remit_date = getUrlParameter('remit_date');
            } else {
                var remit_date = new Date();
            }

            $('#datepicker_from').click(function() {
                $('#datepicker_from').datepicker('show');
            });
            $('#datepicker_to').click(function() {
                $('#datepicker_to').datepicker('show');
            });
            $('#datepicker_to2').click(function() {
                $('#datepicker_to2').datepicker('show');
            });
            $("#datepicker_from").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
                showOn: 'button',
                buttonImageOnly: true,
                buttonImage: "/image/icons8-calendar.png",
            }).datepicker("setDate", order_date);

            $("#datepicker_to").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
                showOn: 'button',
                buttonImageOnly: true,
                buttonImage: "/image/icons8-calendar.png",
            }).datepicker("setDate", delivered_date);

            $("#datepicker_to2").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
                showOn: 'button',
                buttonImageOnly: true,
                buttonImage: "/image/icons8-calendar.png",
            }).datepicker("setDate", remit_date);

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

        function checkCount(elm) {
            var checkboxes = $(".checkbox-btn");
            var currentTextbox = 0;
            var selected = [];
            for (var i = 0; i < checkboxes.length; ++i) {
                if (checkboxes[i].checked) {
                    currentTextbox = currentTextbox + parseFloat($(checkboxes[i]).closest('tr').children('td:eq(5)')
                        .text()) || 0;
                    selected.push(checkboxes[i].value);
                }
            }
            $("[name=actual_remit]").val(currentTextbox);
            document.getElementById("total").innerHTML = selected.length;
        }

        $('#checkAll').click(function() {
            $('input:checkbox').prop('checked', this.checked);
        });
    </script>
@endsection
