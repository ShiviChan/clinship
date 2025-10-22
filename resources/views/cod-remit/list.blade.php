@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="row" style="margin-top: 150px">
                <form method="GET" action="/list-cod-remit">
                    <div class="row" style="margin-bottom: 20px">
                        <div class="col-md-3 text-right">
                            <div class="form-group">
                                <label for="to_branch" class="col-md-5 control-label"
                                    style="padding-top: 6px">Client:</label>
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
                        <div class="col-md-3 text-right">
                            <fieldset>
                                <div class="control-group">
                                    <div class="controls">
                                        <label for="date_from" class="col-md-4 control-label" style="padding-top: 6px">Date
                                            From:</label>
                                        <div class="col-md-8 xdisplay_inputx form-group has-feedback">
                                            <input class="form-control" type="text" name="date_from" id="datepicker_from"
                                                placeholder="yyyy-mm-dd">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                        <div class="col-md-3 text-right">
                            <fieldset>
                                <div class="control-group">
                                    <div class="controls">
                                        <label for="date_to" class="col-md-4 control-label" style="padding-top: 6px">Date
                                            To:</label>
                                        <div class="col-md-8 xdisplay_inputx form-group has-feedback">
                                            <input class="form-control" type="text" name="date_to" id="datepicker_to"
                                                placeholder="yyyy-mm-dd">
                                        </div>
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                        <div class="col-md-3text-right" style="padding-right: 27px;">
                            <div class="form-group">
                                <button type="submit" formmethod="get"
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
                                <h3 class="panel-title">Remittances</h3>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th>S. No.</th>
                                    <th>Client</th>
                                    <th>Transaction ID</th>
                                    <th>Sys Generated Trans ID</th>
                                    <th>COD Amount</th>
                                    <th>Remitted Amount</th>
                                    <th>Remitted Date</th>
                                    <th>Orders Remitted</th>
                                    <th>Receipt</th>
                                    <th>Export</th>
                                </tr>
                            </thead>

                            @forelse($codRemits as $codRemit)
                                <tbody>
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $codRemit->user->username }}</td>
                                        <td>{{ $codRemit->transaction_id }}</td>
                                        <td>{{ $codRemit->sys_gen_trans_id }}</td>
                                        <td> {{ $codRemit->amount }}</td>
                                        <td>
                                            @if ($codRemit->custom_amount == '0')
                                                {{ $codRemit->amount }}
                                            @else
                                                {{ $codRemit->custom_amount }}
                                            @endif
                                        </td>
                                        <td>{{ Carbon\Carbon::parse($codRemit->remittance_created_date)->format('d-m-Y') }}
                                        </td>
                                        <td>{{ $codRemit->cod_remittances_orders->count() }}</td>
                                        <td>
                                            @if ($codRemit->deposit_slip == null)
                                                No Slip
                                            @else
                                                <a href="{{ url('/uploads/' . $codRemit->deposit_slip) }}"
                                                    title="Deposit Slip" target="_blank">View Slip</a>
                                            @endif
                                        </td>
                                        <td><a href="export-cod-remit/{{ $codRemit->id }}" title="Export Excel">Export
                                                Excel</a></td>
                                    </tr>
                                </tbody>
                            @empty
                                <tbody>
                                    <tr>
                                        <td colspan="10">No Records.</td>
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

                //Date time change css
                $('.ui-datepicker-trigger').css('float', 'right');
                $('.ui-datepicker-trigger').css('margin-top', '-34px');
                $('.ui-datepicker-trigger').css('margin-bottom', '20px');
                $('.ui-datepicker-trigger').css('height', '34px');
                $('.ui-datepicker-trigger').css('width', '25px');
            });
        </script>
    @endsection
