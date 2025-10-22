@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-xs-11 col-xs-offset-1">
            <div style="font-weight: bold; color: black;">Note: Kindly click on <span style="color: blueviolet;"><strong>Filter</strong></span> after selecting date and branch to see Bags</div>
            <form method="GET" action="/multi-bag-transit">
                <div class="form-group">
                    <label for="to_branch" class="col-md-1 control-label">Created Date:</label>
                    <div class="col-md-2">
                        <input class="form-control" type="text" name="date" id="datepicker" placeholder="yyyy-mm-dd">
                    </div>
                    <?php
                    if (isset($_GET['branch'])) {
                        $selectedBranch = $_GET['branch'];
                    } else {
                        $selectedBranch = '';
                    }
                    ?>
                    <label for="to_branch" class="col-md-1 control-label">Select Branch:</label>
                    <div class="col-md-2">
                        <select class="form-control" name="branch">
                            <option value="">Select Branch</option>
                            @foreach ($branchs as $branch)
                            <option value="{{ $branch->branch }}" {{ ( $branch->branch == $selectedBranch) ? 'selected' : '' }}> {{ $branch->branch }} </option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <button type="submit" class="btn btn-sm btn-primary btn-create">Filter</button>
            </form>
        </div>
    </div>
    <div class="row">
        <div class="col-xs-8 col-xs-offset-4"> <img id="loading" src="{{URL::asset('/image/loading-dash.gif')}}" style="display:none" alt="Loading..." height="200" width="250"> </div>
    </div>
    <div class="row" id="search-results">
        <div class="col-md-11 col-md-offset-1">
            <h5>Toatal Records Found : {{ $bags->total() }} </h5>
            <div class="panel panel-default panel-table">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col col-xs-12">
                            <h3 class="panel-title">Bags HUB To Branch</h3>
                        </div>

                    </div>
                </div>
                @if($errors->any())
                <div class="alert alert-danger" role="alert" style="margin: 10px;">
                    <strong>Woops!! </strong> {{$errors->first()}}
                </div>
                @endif
                <form action="multi-bag-transit" method="POST">
                    {{ csrf_field() }}
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th><em class="fa fa-cog"></em></th>
                                    <!--<th class="hidden-xs">ID</th>-->
                                    <th>Bag Code</th>
                                    <th>Seal Number</th>
                                    <th>To Branch</th>
                                    <th>Total Consignments</th>
                                    <th>Bag Satus</th>
                                    <th>Created Date</th>
                                    <th>Updated Date</th>
                                </tr>
                            </thead>
                            @forelse($bags as $bag)
                            <tbody>
                                @if (count($bag->bag_consignments)>0)
                                <tr>
                                    <td align="center">
                                        @if(!$bag->in_transit && !$bag->is_verified)
                                        <label class="btn btn-default">
                                            <input type="checkbox" name="bag_id[]" value="{{$bag->id}}">
                                        </label>
                                        @endif

                                        <a class="btn btn-default" href="/bagging/{{ $bag->id }}" target="_blank"><em class="fa fa-print"></em></a>
                                    </td>
                                    <td>{{ $bag->bag_code }}</td>
                                    <td>{{ $bag->seal_number }}</td>
                                    <td>{{ $bag->to_branch }}</td>
                                    <td>{{ count($bag->bag_consignments) }}</td>
                                    <td>@if($bag->in_transit && !$bag->is_verified) In Transit @elseif($bag->in_transit && $bag->is_verified) Verified @else Processing @endif</td>
                                    <td>{{ $bag->created_at->format('Y-m-d g:i A') }}</td>
                                    <td>{{ $bag->updated_at->format('Y-m-d g:i A') }}</td>
                                </tr>
                                @endif
                                @empty
                                <tr>
                                    <td colspan="8" style="text-align: center;"><strong>No bags found</strong></td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="panel-footer">
                        <div class="row">
                            <div class="col-md-12">
                                <div class="col-md-12 pull-right" style="text-align: end;">
                                    <input class="btn btn-primary" value="In-Transit" type="submit"></input>
                                </div>
                            </div>
                        </div>
                        <div class="row">
                            <div class="col col-xs-3 col-md-3">Page {{ $bags->currentPage() }} of {{ $bags->lastPage()  }} </div>
                            <div class="col col-xs-9 col-md-9 pull-right">
                                <ul class="pagination hidden-xs pull-right" style="margin-top: 0;margin-bottom: 0;">
                                    {{ $bags->appends(request()->input())->links() }}
                                </ul>
                            </div>
                        </div>
                    </div>
                </form>
            </div>
        </div>
        <div id="loader"></div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script>
        $.noConflict(); //Not to conflict with other scripts

        jQuery(document).ready(function($) {
            jQuery('#loader').hide();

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

        });

        jQuery(function() {
            jQuery('form').submit(function(e) {
                jQuery('#loader').show();
            });
        });
    </script>
    @endsection