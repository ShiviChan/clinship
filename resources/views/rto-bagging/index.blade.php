@extends('layouts.app')

@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-xs-10 col-xs-offset-1">
                <form method="GET" action="/rto-bagging">
                    <div class="col-md-4">
                        <div class="form-group">
                            <label for="to_branch" class="col-md-6 control-label">Bag Created Date:</label>
                            <div class="col-md-6">
                                <input class="form-control" type="text" name="date" id="datepicker"
                                    placeholder="yyyy-mm-dd">
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group">
                            <div class="col-md-11">
                                <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
                            </div>
                        </div>
                    </div>
            </div>
            </form>
        </div>

        <div class="row">
            <div class="col-xs-8 col-xs-offset-4">
                <img id="loading" src="{{ URL::asset('/image/loading-dash.gif') }}" style="display:none" alt="Loading..."
                    height="200" width="250">
            </div>
        </div>

        <div class="row">

            <div class="col-md-10 col-md-offset-1">
                <h4>Total Records Found : {{ count($rtoBags) }} </h4>
                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">RTO Bags</h3>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        @if (Session::has('success_message'))
                            <div class="alert alert-success">
                                {{ session('success_message') }}
                            </div>
                        @endif
                        <br>
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th align="center">

                                        <em class="fa fa-cog"></em>

                                    </th>
                                    <th>Bag Code</th>
                                    <th>Shipment Count</th>
                                    <th>To Hub</th>
                                    <th>Status</th>
                                    <th>Created Date</th>
                                    <th>Updated Date</th>
                                </tr>
                            </thead>

                            @forelse ($rtoBags as $rto)
                                <tbody>
                                    <tr>
                                        <td align="left">
                                            @if ($rto->is_transited == 1 && $rto->is_verified == 0)
                                                <a class="btn btn-default" href="/rto-bagging/{{ $rto->id }}"
                                                    onclick="return confirm('Are you sure, you want to verify Bag?')"><em
                                                        class="fa fa-check"></em></a>
                                                <a class="btn btn-default" href="/rto-bagging/{{ $rto->id }}/edit"><em
                                                        class="fa fa-eye"></em></a>
                                                        
                                                <a class="btn btn-default" target="_blank"
                                                    href="/rto-bagging/{{ $rto->id }}/manifest"><em
                                                        class="fa fa-print"></em></a>
                                            @else
                                                <a class="btn btn-default" disabled><em class="fa fa-check"></em></a>

                                                <a class="btn btn-default" href="/rto-bagging/{{ $rto->id }}/edit"><em
                                                        class="fa fa-eye"></em></a>
                                                        
                                                <a class="btn btn-default" target="_blank"
                                                    href="/rto-bagging/{{ $rto->id }}/manifest"><em
                                                        class="fa fa-print"></em></a>
                                            @endif
                                        </td>

                                        <td>{{ $rto->bag_code }}</td>
                                        <td>{{ $rto->item_count }}</td>
                                        <td>{{ $rto->hub }}</td>

                                        @if ($rto->is_transited == 0)
                                            <td align="center"> <b>{{ 'Pending To Transit' }}</b>
                                            </td>
                                        @elseif ($rto->is_transited == 1)
                                            @if ($rto->is_verified == 0)
                                                <td align="center"> <b>{{ '&nbsp;In Transit To HUB&nbsp;' }}</b>
                                                </td>

                                            @else
                                                <td align="center"><b> {{ 'Bag Verified At HUB' }} </b> </td>
                                            @endif
                                        @endif

                                        <td>{{ $rto->created_at->format('Y-m-d g:i A') }}</td>
                                        <td>{{ $rto->updated_at->format('Y-m-d g:i A') }}</td>
                                    </tr>
                                </tbody>
                            @empty
                                <tbody>
                                    <td colspan="7" style="text-align: center; color: gray"><strong>Bag Not Found</strong>
                                    </td>
                                </tbody>
                            @endforelse
                        </table>
                    </div>
                    <div class="panel-footer">
                        <div class="row">
                        </div>
                    </div>
                </div>

            </div>
        </div>

    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

    <script>
        $.noConflict(); //Not to conflict with other scripts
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

            if (getUrlParameter('date')) {
                var date = getUrlParameter('date');

            } else {
                var date = new Date();
            }


            $("#datepicker").datepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
            }).datepicker("setDate", date);

            $('#checkAll').click(function() {
                $('input:checkbox').prop('checked', this.checked);
            });
        });
    </script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection
