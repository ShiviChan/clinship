@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

    <div class="container-fluid" style="margin-top:110px;">
        <div class="row" id="search-results">
            <div>
                <div class="row" style="margin-top: 150px">
                    <form method="GET" action="/list-pending-cod-remit">
                        <div class="row" style="margin-bottom: 20px">
                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="to_branch" class="col-md-5 control-label">Client:</label>
                                    <div class="col-md-7">
                                        <select class="form-control" name="customer_name" autofocus required>
                                            <option value="">None</option>
                                            <option value="All"
                                                {{ isset($_GET['customer_name']) && $_GET['customer_name'] == 'All' ? 'selected' : '' }}>
                                                All</option>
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
                                <div class="form-group">
                                    <label for="datepicker_from" class="col-md-5 control-label">Order From:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="order_date" id="datepicker_from"
                                            placeholder="yyyy-mm-dd">
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-3">
                                <div class="form-group">
                                    <label for="datepicker_to" class="col-md-5 control-label">Delivered Till:</label>
                                    <div class="col-md-7">
                                        <input class="form-control" type="text" name="delivered_date" id="datepicker_to"
                                            placeholder="yyyy-mm-dd">
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-3text-right" style="padding-right: 27px;">
                                <div class="form-group">
                                    <button type="submit"
                                        class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Filter</button>
                                </div>
                            </div>
                        </div>
                    </form>
                    <div class="row">
                        <div class="col-md-3">
                            <div class="form-group">
                                <h5 class="col-md-12 control-label"><strong>Total Records Found :</strong>
                                    {{ $codRemits->total() }}
                                </h5>
                            </div>
                        </div>
                        <div class="col-md-9">

                        </div>
                    </div>
                    <div class="panel panel-default panel-table">
                        <div class="panel-heading">
                            <div class="row">
                                <div class="col col-xs-6">
                                    <h3 class="panel-title">Pending Remittances</h3>
                                </div>
                                <div class="col col-xs-6 text-right">
                                    <a
                                        href="/export-excel-cod-remit-pending?order_date=<?php if (isset($_GET['order_date'])) {
                                            echo $_GET['order_date'];
                                        } ?>&delivered_date=<?php if (isset($_GET['delivered_date'])) {
                                            echo $_GET['delivered_date'];
                                        } ?>&customer_name=<?php if (isset($_GET['customer_name'])) {
                                            echo $_GET['customer_name'];
                                        } ?>"><button
                                            type="button" class="btn btn-sm btn-primary btn-create">Export</button></a>
                                </div>
                            </div>
                        </div>
                        <div class="panel-body">
                            <table class="table table-striped table-bordered table-list">
                                <thead>
                                    <tr>
                                        <th>S. No.</th>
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

                                @forelse($codRemits as $codRemit)
                                    <tbody>
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td>{{ $codRemit->awb }}</td>
                                            <td>{{ $codRemit->delivery_partner_awb }}</td>
                                            <td>{{ $codRemit->delivery_partner }}</td>
                                            <td>{{ $codRemit->payment_mode }}</td>
                                            <td>{{ $codRemit->collectable_value }}</td>
                                            <td>{{ $codRemit->customer_name }}</td>
                                            <td>{{ $codRemit->mapped_status }}</td>
                                            <td>{{ $codRemit->destination_city }}</td>
                                            <td>{{ Carbon\Carbon::parse($codRemit->created_at)->format('d-m-Y') }}
                                            </td>
                                            <td>{{ Carbon\Carbon::parse($codRemit->updated_at)->format('d-m-Y') }}
                                            </td>
                                        </tr>
                                    </tbody>
                                @empty
                                    <tbody>
                                        <tr>
                                            <td colspan="11">No Records.</td>
                                        </tr>
                                    </tbody>
                                @endforelse
                            </table>

                        </div>

                        <div class="panel-footer">
                            <div class="row">
                                <div class="col col-xs-4">Page {{ $codRemits->currentPage() }} of
                                    {{ $codRemits->lastPage() }}
                                </div>
                                <div class="col col-xs-8 pull-right">
                                    <ul class="pagination hidden-xs pull-right">
                                        {{ $codRemits->appends(request()->input())->links() }}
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
