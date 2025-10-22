@extends('layouts.app')
@section('content')
<div class="container-fluid" style="margin-top:110px;">
    <div class="row" id="search-results">

        <div class="col-md-12">
            <div class="panel panel-default panel-table">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col col-xs-6">
                            <h1 class="panel-title">Misroute List</h1>
                        </div>
                        <div class="col col-xs-6" style="text-align: end">
                            <h3 class="panel-title"><strong>{{ count($consignments) }} Missroute Receive</strong>
                            </h3>
                        </div>
                    </div>
                </div>
                <div class="panel-body">
                    @if (Session::has('success'))
                    <div class="alert alert-success">
                        {{ session('success') }}
                    </div>
                    @endif

                    @if (Session::has('error'))
                    <div class="alert alert-danger">
                        {{ session('error') }}
                    </div>
                    @endif

                    @if (Session::has('mismatch_error'))
                    <div class="alert alert-danger">
                        {{ session('mismatch_error') }}
                    </div>
                    @endif


                    <br>
                    <div class="row">
                        <div class="col col-md-8">
                            <table class="table table-striped table-bordered table-list" style='font-size:90%'>
                                <?php $count = 1; ?>
                                <thead>
                                    <tr>
                                        <th align="left">
                                            S.n
                                        </th>
                                        <th>AWB</th>
                                        <th>Consignee</th>
                                        <th>Branch</th>
                                        <th>Date</th>
                                        <th>Remarks (Time)</th>
                                    </tr>
                                </thead>

                                @foreach ($consignments as $consignment)
                                <tbody>
                                    <tr>
                                        <td align="left">
                                            {{ $count }}
                                        </td>
                                        <td>{{ $consignment->awb }}</td>
                                        <td>{{ $consignment->consignee }}</td>
                                        <td>{{ $consignment->branch }}</td>
                                        <td>{{ Carbon\Carbon::parse($consignment->updated_at)->format('m-d') }}
                                        <td style="color: crimson;">
                                            @foreach ($consignment->misroute_remarks as $items)
                                            {{$items->remarks.' ( '.$items->created_at.' )'}}<br>
                                            @endforeach
                                        </td>
                                    </tr>

                                </tbody>
                                <?php $count++; ?>
                                @endforeach

                            </table>

                        </div>
                        <div class="col col-md-4" style="text-align: end">

                            <div class="row">
                                <div class="form-group">
                                    <div class="col-md-6">
                                        <form action="/misroute" method="POST">
                                            {{ csrf_field() }}
                                            <span style="float: left;"><strong>Enter AWB to receive</strong></span>
                                            <textarea name="awbs" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno" class="form-control" placeholder="TESTP00001&#13;&#10;TESTP00002&#13;&#10;TESTP00003&#13;&#10;TESTC00001&#13;&#10;TESTC00002&#13;&#10;" style="height:150px;width:450px;" required></textarea>

                                            <button type="submit" class="btn btn-primary" style="margin-top: 20px">Receive</button>
                                        </form>
                                    </div>
                                    <br>
                                    <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4" style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                </div>
                            </div>
                            <hr>
                            <div class="row">
                                <div class="form-group">
                                    <div class="col-md-6">
                                        <form action="misroute/getMisrouteRemarks" method="POST">
                                            {{ csrf_field() }}
                                            <span style="float: left;"><strong>Enter AWB To Check Remarks</strong></span>
                                            <textarea name="awbs" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno" class="form-control" placeholder="TESTP00001&#13;&#10;TESTP00002&#13;&#10;TESTP00003&#13;&#10;TESTC00001&#13;&#10;TESTC00002&#13;&#10;" style="height:150px;width:450px;" required></textarea>

                                            <button type="submit" class="btn btn-primary" style="margin-top:20px;margin-left: 10px;">See Remarks</button>
                                        </form>
                                    </div>
                                    <br>
                                    <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4" style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                </div>
                            </div>
                            <?php

                            $result = array();
                            if (session()->get('remarks') != null || session()->get('remarks') != '') {
                                $result = json_decode(session()->get('remarks'), true);
                            }
                            ?>
                            <br>
                            <table class="table table-striped table-bordered table-list" style='font-size:90%'>
                                <thead>
                                    <tr>
                                        <th>AWB</th>
                                        <th>Remarks (Time)</th>
                                    </tr>
                                </thead>
                                @forelse ($result as $res)
                                <tbody style="text-align: left;">
                                    <tr>
                                        <td>{{$res['awb']}}</td>
                                        <td>
                                            @foreach ($res['misroute_remarks'] as $rem)
                                            {{$rem['remarks'].' ('.$rem['created_at'].')'}}<br>
                                            @endforeach
                                        </td>
                                    </tr>
                                </tbody>
                                @empty
                                <td colspan="2" style="text-align: center;"><strong>There is no data in table</strong></td>
                                @endforelse
                            </table>




                        </div>
                    </div>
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


    });
</script>

<script language="JavaScript">
    function toggle(className, elem) {

        var elements = document.getElementsByClassName(className);
        var l = elements.length;

        if (elem.checked) {
            for (var i = 0; i < l; i++) {
                elements[i].checked = true;
            }
        } else {
            for (var i = 0; i < l; i++) {
                elements[i].checked = false;
            }
        }
    }
</script>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection