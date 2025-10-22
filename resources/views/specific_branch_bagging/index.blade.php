@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div class="small_text">
        <div class="page-wrapper-cls" id="page-wrapper">
            <div id="page-inner">
                <div class="row">
                    <div class="col-md-12">
                        <div>
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    HUB : Create Bagging For Specific Branch
                                </div>
                                <div class="panel-body">
                                    <div class="col-md-6">
                                        <form action="/branch-bagging" class="form-horizontal form-prevent-multiple-submits" method="POST" role="form">
                                            {{ csrf_field() }}

                                            <div class="form-group">
                                                <label class="col-md-4 control-label" for="transit_to">
                                                    Transit To
                                                </label>
                                                <div class="col-md-5">
                                                    <select autofocus="" class="form-control" id="transit_to" name="transit_to" required="" value="{{ old('transit_to') }}">
                                                        <option value="">
                                                            None
                                                        </option>
                                                        <option value="branch">
                                                            Branch
                                                        </option>
                                                    </select>
                                                </div>
                                            </div>

                                            <div class="form-group{{ $errors->has('to_hub') ? ' has-error' : '' }}" id="to_hubDiv" style="display: none;">
                                                <label class="col-md-4 control-label" for="to_hub">
                                                    Select HUB
                                                </label>
                                                <div class="col-md-5">
                                                    <select autofocus="" class="form-control" id="to_hub" name="to_hub" required="" value="{{ old('to_hub') }}" disabled="disabled">
                                                        <option value="">
                                                            None
                                                        </option>
                                                        @foreach ($hubs as $hub)
                                                        <option value="{{ ucwords($hub->branch) }}">
                                                            {{ ucwords($hub->branch) }}
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                    @if ($errors->has('to_hub'))
                                                    <span class="help-block">
                                                        <strong>
                                                            {{ $errors->first('to_hub') }}
                                                        </strong>
                                                    </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="form-group{{ $errors->has('to_branch') ? ' has-error' : '' }}" id="to_branchDiv" style="display: none;">
                                                <label class="col-md-4 control-label" for="to_branch">
                                                    Select Branch
                                                </label>
                                                <div class="col-md-5">
                                                    <select autofocus="" class="form-control" id="to_branch" name="to_branch" required="" value="{{ old('to_branch') }}" disabled="disabled">
                                                        <option value="">
                                                            None
                                                        </option>
                                                        @foreach ($branches as $branch)
                                                        <option value="{{ ucwords($branch->username) }}">
                                                            {{ ucwords($branch->username) }}
                                                        </option>
                                                        @endforeach
                                                    </select>
                                                    @if ($errors->has('to_branch'))
                                                    <span class="help-block">
                                                        <strong>
                                                            {{ $errors->first('to_branch') }}
                                                        </strong>
                                                    </span>
                                                    @endif
                                                </div>
                                            </div>
                                            <div class="form-group{{ $errors->has('bag_code') ? ' has-error' : '' }}" id="bagCodeDiv" style="display: none;">
                                            </div>
                                            <div class="form-group{{ $errors->has('seal_number') ? ' has-error' : '' }}" id="sealNumberDiv" style="display: none;">
                                                <label class="col-md-4 control-label" for="seal_number">
                                                    Seal Number
                                                </label>
                                                <div class="col-md-5">
                                                    <input class="form-control" id="seal_number" name="seal_number" placeholder="Please Enter Seal Number" required="" type="text" disabled="disabled">
                                                    @if ($errors->has('seal_number'))
                                                    <span class="help-block">
                                                        <strong>
                                                            {{ $errors->first('seal_number') }}
                                                        </strong>
                                                    </span>
                                                    @endif
                                                    </input>
                                                </div>
                                            </div>
                                            <div class="form-group" id="awbTextAreaDiv" style="display: none;">
                                                <label class="col-md-4 control-label" for="">
                                                    Enter Air WayBill Numbers
                                                </label>
                                                <div class="col-md-5">
                                                    <textarea autofocus="" class="form-control" cols="20" id="search_box" name="awbs" onfocus="clearContents(this);" onkeydown="down()" placeholder="Enter an Air WayBill Number" rows="2" style="height:100px;" disabled="disabled"></textarea>
                                                </div>
                                                <div class="col-md-3">
                                                    <button class="btn btn-success" type="button">
                                                        Total Count
                                                        <span class="badge" id="counter">
                                                            0
                                                        </span>
                                                    </button>
                                                </div>
                                            </div>
                                    </div>

                                    <div class="col-md-6" style="margin-top: 50px;">
                                        <span style="font-weight: bold;color: orangered;">Note: Branch cannot be change
                                            after scanning shipment, Only one shipment can be scann at a time</span><br>
                                        <div class="panel panel-default">
                                            <div class="panel-heading">Message Logs</div>
                                            <div class="panel-body">
                                                @if (session('error_message') != null && session('error_message') != '')
                                                <div class="alert alert-danger" role="alert" style="padding: 10px;">
                                                    <strong>{!! session('error_message') !!} </strong>
                                                </div>
                                                @endif
                                                @if (session('success_message') != null && session('success_message') != '')
                                                <div role="alert" style="padding: 10px;">
                                                    <strong>{!! session('success_message') !!} </strong>
                                                </div>
                                                @endif

                                                <div class="alert alert-danger" id="errorDiv" role="alert" style="padding: 10px;">
                                                </div>
                                                <div id="warningDiv" role="alert" style="padding: 10px;">
                                                </div>


                                            </div>
                                        </div>
                                    </div>

                                </div>
                            </div>
                            <div class="panel panel-default">
                                <?php

                                if (\Session::has('responseMessages')) {
                                    foreach (\Session::get('responseMessages') as $key => $value) {
                                        if (isset($key)) {
                                            if ($value !== '') {
                                                if ($key == 'stepMissings') {
                                                    echo "<div class='alert alert-danger' style='margin-right:100px; margin-left:100px;margin-top:10px;'>
                                                                                        Bag could not be created for these shipments: $value
                                                                                        <br> Reason: Step Missing.
                                                                                    </div>";
                                                }
                                            }
                                            if ($key == 'founds') {
                                                if ($value !== '') {
                                                    echo "<div class='alert alert-success' style='margin-right:100px; margin-left:100px;margin-top:10px;'>
                                                    Bag created successfully for these shipments: $value
                                                </div>";
                                                }
                                            }

                                            if ($key == 'cancelled') {
                                                if ($value !== '') {
                                                    echo "<div class='alert alert-danger' style='margin-right:100px; margin-left:100px;margin-top:10px;'>
                                                                                        Bag could not be created for these shipments: $value
                                                                                        <br> Reason: Shipment Cancelled By Client.
                                                                                    </div>";
                                                }
                                            }
                                        }
                                    }
                                }

                                ?>
                                @if (!isset($consignments))
                                <div class="panel-heading">
                                    Scanned Shipments
                                </div>
                                @else
                                <div class="panel-heading">
                                    In Scanned Consignments Details:
                                </div>
                                @endif
                                <div class="row">
                                    <div class="col-xs-8 col-xs-offset-4">
                                        <img alt="Loading..." height="200" id="loading" src="{{ URL::asset('/image/loading-dash.gif') }}" style="display:none" width="250">
                                        </img>
                                    </div>
                                </div>
                                <div class="panel-body">
                                    <table class="table table-striped table-bordered table-list" id="tbUser">
                                        <thead>
                                            <tr>
                                                <th>
                                                    AWB
                                                </th>
                                                <th>
                                                    Data Received Date
                                                </th>
                                                <th>
                                                    Customer Name
                                                </th>
                                                <th>
                                                    Pincode
                                                </th>
                                                <th>
                                                    Branch
                                                </th>
                                                <th>
                                                    Payment Mode
                                                </th>
                                            </tr>
                                        </thead>
                                        <tbody id="search-results">
                                        </tbody>
                                    </table>
                                    {{ csrf_field() }}
                                    <div class="row">
                                        <div class="form-group">
                                            <br>
                                            <div class="col-md-1 col-md-offset-9">
                                                <input class="btn btn-info button-prevent-multiple-submits" name="submit" type="submit" value="Submit" id="submitBaggingForm" disabled="disabled">
                                                <input id="bag_awb" name="bag_awb[]" type="hidden" value="">
                                                <input id="branch_to" name="branch_to" type="hidden" value="">
                                                </input>
                                                </input>
                                            </div>
                                            </br>
                                            </br>
                                        </div>
                                    </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="loader"></div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script>
    var timer;
    var awbs = [];
    var anotherBranch = 0;
    var branch = '';
    $(document).ready(function() {
        $('#loader').hide();
        //$('#bagCodeDiv').hide();
        document.getElementById('errorDiv').style.visibility = 'hidden';
        document.getElementById('warningDiv').style.visibility = 'hidden';
        $('#transit_to').change(function() {
            var value = $('#transit_to').val();
            if (value != '') {
                $('#to_branchDiv').show();
                $('#to_branch').prop("disabled", false);
                $('#to_hubDiv').hide();
                $('#to_hub').prop("disabled", true);
                $('#override_div').show();
                $('#override').prop("disabled", false);
            } else {
                $('#sealNumberDiv').hide();
                $('#seal_number').prop("disabled", true);
                $('#awbTextAreaDiv').hide();
                $('#search_box').prop("disabled", true);
                $('#submitBaggingForm').prop("disabled", true);
                $('#bag_code').prop("disabled", true);
                $('#bagCodeDiv').hide();
                $('#to_hubDiv').hide();
                $('#to_hub').prop("disabled", true);
                $('#to_branchDiv').hide();
                $('#to_branch').prop("disabled", true);
                $('#override_div').hide();
                $('#override').prop("disabled", true);
            }
        }); //$('#transit_to').change(function(){}) Ends here	
        var selectedBranch = '';
        $('#to_branch').change(function() {
            var value = $('#to_branch').val();
            selectedBranch = value;
            if (value != '') {
                $.ajax({
                    url: '/ajax-get-bag',
                    method: 'GET',
                    data: {
                        branch: value
                    }
                }).done(function(response) {
                    $('#bagCodeDiv').show();
                    $('#sealNumberDiv').show();
                    $('#seal_number').prop("disabled", false);
                    $('#awbTextAreaDiv').show();
                    $('#search_box').prop("disabled", false);
                    $('#bagCodeDiv').html(response);
                });
            } else {
                $('#sealNumberDiv').hide();
                $('#seal_number').prop("disabled", true);
                $('#awbTextAreaDiv').hide();
                $('#search_box').prop("disabled", true);
                $('#submitBaggingForm').prop("disabled", true);
                $('#bag_code').prop("disabled", true);
                $('#bagCodeDiv').hide();
            }
        }); //$('#to_branch').change(function(){}) Ends here



        $('#search_box').on('keyup', function(e) {
            $('#submitBaggingForm').prop("disabled", false);
            var code = (e.keyCode || e.which);
            // do nothing if it's an arrow key
            if (code == 37 || code == 38 || code == 39 || code == 40 || code == 17 || code == 18 ||
                code == 9 || code == 8 || code == 46 || code == 27) {
                return;
            }

            timer = setTimeout(function() {
                var keywords = $('#search_box').val();

                if (keywords.length > 0) {
                    var awbz = $.trim(keywords);
                    $("#loading").show();
                    $.ajax({
                        url: '/ajax-show-specific-branch-bagging',
                        method: 'GET',
                        data: {
                            keywords: awbz
                        }
                    }).done(function(response) {
                        $("#loading").hide();
                        //alert(response.status + i);
                        if (response.status == 'success') {
                            if ($("#" + response.data.id).length == 0) {
                                if (response.data.branch == selectedBranch) {
                                    $('#search-results').prepend("<tr id='" + response
                                        .data.id +
                                        "' > \ <td><a href='/consignments/" +
                                        response.data.id +
                                        "' target='_blank' ><strong>" + response
                                        .data.awb + "</strong></a></td> \ <td>" +
                                        response.data.created_at + "</td> \ <td>" +
                                        response.data.customer_name +
                                        "</td> \ <td>" + response.data.pincode +
                                        "</td> \ <td>" + response.data.branch +
                                        "</td> \ <td>" + response.data
                                        .payment_mode +
                                        "</td> \ <td align='center'><button class='btnDelete' style='color:red;'>Remove</button></td> \ <input type='hidden' value='" +
                                        response.data.awb +
                                        "' name='awbs[]' /> \</tr>");
                                    $('#counter').html(function(i, val) {
                                        return +val + 1
                                    });
                                    $('#to_branch').prop('disabled', true);
                                    $('#transit_to').prop('disabled', true);
                                    if (anotherBranch == 0) {
                                        $('#submitBaggingForm').prop("disabled", false);
                                    } else {
                                        $('#submitBaggingForm').prop("disabled", true);
                                    }
                                    awbs.push(response.data.awb);
                                    document.getElementById("bag_awb").value = awbs;
                                    $('#search_box').val('');
                                    document.getElementById("branch_to").value = selectedBranch;
                                } else {
                                    $('#search-results').prepend(
                                        "<tr style='background-color:#FF0000;color:yellow;' id='" +
                                        response.data.id +
                                        "' > \ <td style='color:black;'><a href='/consignments/" +
                                        response.data.id +
                                        "' target='_blank' ><strong>" + response
                                        .data.awb + "</strong></a></td> \ <td>" +
                                        response.data.created_at + "</td> \ <td>" +
                                        response.data.customer_name +
                                        "</td> \ <td>" + response.data.pincode +
                                        "</td> \ <td>" + response.data.branch +
                                        "</td> \ <td>" + response.data
                                        .payment_mode +
                                        "</td> \ <td align='center'><button class='btnDelete' style='color:red;'>Remove</button></td> \ <input type='hidden' value='" +
                                        response.data.awb +
                                        "' name='awbs[]' /> \</tr>");
                                    $('#counter').html(function(i, val) {
                                        return +val + 1
                                    });
                                    $('#to_branch').prop('disabled', true);
                                    $('#transit_to').prop('disabled', true);
                                    anotherBranch = anotherBranch + 1;
                                    $('#submitBaggingForm').prop("disabled", true);
                                    awbs.push(response.data.awb);
                                    document.getElementById("bag_awb").value = awbs;
                                    $('#search_box').val('');
                                }


                            } else {
                                document.getElementById('warningDiv').style.visibility =
                                    'visible';
                                document.getElementById("warningDiv").innerHTML =
                                    'Already in list:- '.concat(response.data.awb);
                                $('#search_box').val('');
                                $('#to_branch').prop('disabled', true);
                                $('#transit_to').prop('disabled', true);
                                if (anotherBranch == 0) {
                                    $('#submitBaggingForm').prop("disabled", false);
                                } else {
                                    $('#submitBaggingForm').prop("disabled", true);
                                }
                            }
                        } else if (response.status == 'error') {
                            $('#to_branch').prop('disabled', true);
                            $('#transit_to').prop('disabled', true);
                            if (anotherBranch == 0) {
                                $('#submitBaggingForm').prop("disabled", false);
                            } else {
                                $('#submitBaggingForm').prop("disabled", true);
                            }
                            document.getElementById('errorDiv').style.visibility =
                                'visible';
                            document.getElementById("errorDiv").innerHTML = response
                                .message;
                            $('#search_box').val('');
                        }
                    });
                }
            }, 500);
            return false;
        });



    });

    function down() {
        clearTimeout(timer);
    }

    function clearContents() {

    }
    $(document).ready(function() {
        $("#tbUser").on('click', '.btnDelete', function() {
            var currentRow = $(this).closest("tr");
            var td_awb = currentRow.find("td:eq(0)").text();
            for (var i = 0; i < awbs.length; i++) {
                if (awbs[i] == td_awb) {
                    const index = awbs.indexOf(td_awb);
                    if (index > -1) {
                        awbs.splice(index, 1);
                    }
                    break;
                }
            }

            document.getElementById("bag_awb").value = awbs;
            $(this).closest('tr').remove();
            anotherBranch = anotherBranch - 1;
            $('#to_branch').prop('disabled', true);
            $('#transit_to').prop('disabled', true);
            if (anotherBranch == 0) {
                $('#submitBaggingForm').prop("disabled", false);
            } else {
                $('#submitBaggingForm').prop("disabled", true);
            }



            $('#counter').html(function(i, val) {
                return +val - 1
            });
            if ($('#counter').html() < 1)
                $('#Btnsubmit').hide();



        });



    });

    $(function() {
        $('form').submit(function(e) {
            $('#loader').show();
        });
    });
</script>
@endsection