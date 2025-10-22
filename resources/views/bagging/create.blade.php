@extends('layouts.app')

@section('content')
<div class="container-fluid" style="margin-top:110px;">
    <div class="page-wrapper-cls" id="page-wrapper">
        <div id="page-inner">
            <div class="row">
                <div class="col-md-12">
                    <div>
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <div class="row">
                                    <div class="col-md-6">
                                        Step 2 : HUB : Create Bagging
                                    </div>
                                    <div class="col-md-6" style="text-align: right;">
                                        <a href="/branch-bagging" type="button" class="btn btn-primary" role="button">Same Branch Bagging</a>
                                    </div>
                                </div>
                            </div>
                            <div class="panel-body">

                                <form action="/bagging" class="form-horizontal form-prevent-multiple-submits" method="POST" role="form">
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
                                                <option value="hub">
                                                    HUB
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
                                                @foreach($hubs as $hub)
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
                                                @foreach($branches as $branch)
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
                                            <textarea autofocus="" class="form-control" cols="20" id="search_box" name="awbs" onfocus="clearContents(this);" onkeydown="down()" placeholder="<?php if (Auth::user()->branch === 'Dwarka-Hub' || Auth::user()->branch === 'Pune1-Hub' || Auth::user()->branch === 'Ahmedabad1-Hub' ||  Auth::user()->branch === 'faraz-hub' || Auth::user()->branch === 'Dahisar-Hub' || Auth::user()->branch === 'Hyderabad-Hub' || Auth::user()->branch === 'RT-Nagar-Hub' || Auth::user()->branch === 'Patna-Hub' || Auth::user()->branch === 'Guwahati-Hub' || Auth::user()->branch === 'Kolkata-Hub' || Auth::user()->branch === 'Pune-Hub' || Auth::user()->branch === 'Mumbai-Hub' || Auth::user()->branch === 'Andheri-Hub' || Auth::user()->branch === 'Agra-Hub' || Auth::user()->branch === 'Aligarh-Hub' || Auth::user()->branch === 'Bareilly-Hub' || Auth::user()->branch === 'Mathura-Hub' || Auth::user()->branch === 'Ludhiana-Hub' || Auth::user()->branch === 'Jaipur-Hub' || Auth::user()->branch === 'Dehradun-Hub' || Auth::user()->branch === 'Varanasi-Hub' || Auth::user()->branch === 'Jalandhar-Hub' || Auth::user()->branch === 'Gorakhpur-Hub' || Auth::user()->branch === 'Udaipur-Hub' || Auth::user()->branch === 'Ranchi-Hub' || Auth::user()->branch === 'Ahmedabad-Hub' || Auth::user()->branch === 'Azadpur-Hub' || Auth::user()->branch === 'Patel Nagar Hub' || Auth::user()->branch === 'South Delhi1 Hub' || Auth::user()->branch === 'Geeta Colony-Hub' || Auth::user()->branch === 'Noida-Sec-44-Hub') echo 'You can enter Multiple AWB no one after other on each line';
                                                                                                                                                                                                else echo 'Enter an Air WayBill Number'; ?>" rows="2" style="height:100px;" disabled="disabled"></textarea>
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
                        </div>
                        <div class="panel panel-default">

                            <?php

                            if (\Session::has('responseMessages')) {
                                //echo "<pre>";print_r(\Session::get('responseMessages'));die;

                                foreach (\Session::get('responseMessages') as $key => $value) {
                                    //echo $key; die;
                                    if (isset($key)) {
                                        if ($key == 'branchMismatches') {
                                            echo "<div class='alert alert-danger'>
                                                    Bag could not be created for these shipments: $value
                                                    <br> Reason: Branch and bag mismatch.
                                                </div>";
                                        }

                                        if ($key == 'stepMissings') {
                                            echo "<div class='alert alert-danger'>
                                                    Bag could not be created for these shipments: $value
                                                    <br> Reason: Step Missing.
                                                </div>";
                                        }

                                        if ($key == 'founds') {
                                            echo "<div class='alert alert-success'>
                                                    Bag created successfully for these shipments: $value
                                                </div>";
                                        }

                                        if ($key == 'cancelled') {
                                            echo "<div class='alert alert-danger'>
                                                    Bag could not be created for these shipments: $value
                                                    <br> Reason: Shipment Cancelled By Client.
                                                </div>";
                                        }
                                    }
                                }

                                //die("out of for");
                            }

                            ?>
                            @if(!isset($consignments))
                            <div class="panel-heading">
                                Message Log
                            </div>
                            @else
                            <div class="panel-heading">
                                In Scanned Consignments Details:
                            </div>
                            @endif
                            <div class="row">
                                <div class="col-xs-8 col-xs-offset-4">
                                    <img alt="Loading..." height="200" id="loading" src="{{URL::asset('/image/loading-dash.gif')}}" style="display:none" width="250">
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
                                        <div id="override_div" style="display: none;" class="col-md-3 col-md-offset-9">
                                            <label class="checkbox-inline">
                                                <input id="override" name="override" onchange=" getMessage(this) " type="checkbox" value="1" disabled="disabled">
                                                Override Branch & Bag Mismatch
                                                </input>
                                            </label>
                                        </div>
                                        <br>
                                        <br>
                                        <div class="col-md-1 col-md-offset-9">
                                            <input class="btn btn-info button-prevent-multiple-submits" name="submit" type="submit" value="Submit" id="submitBaggingForm" disabled="disabled">
                                            <input id="awb" name="awbsSingle" type="hidden" value="">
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
    <div id="loader"></div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js">
</script>
<script>
    var timer;
    $(document).ready(function() {

        $('#loader').hide();
        //$('#bagCodeDiv').hide();

        $('#transit_to').change(function() {

            var value = $('#transit_to').val();
            if (value != '') {
                if (value == 'hub') {
                    $('#to_hubDiv').show();
                    $('#to_hub').prop("disabled", false);
                    $('#to_branchDiv').hide();
                    $('#to_branch').prop("disabled", true);
                    $('#override_div').hide();
                    $('#override').prop("disabled", true);
                } else {
                    $('#to_branchDiv').show();
                    $('#to_branch').prop("disabled", false);
                    $('#to_hubDiv').hide();
                    $('#to_hub').prop("disabled", true);
                    $('#override_div').show();
                    $('#override').prop("disabled", false);
                }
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

        $('#to_hub').change(function() {

            var value = $('#to_hub').val();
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
        }); //$('#to_hub').change(function(){}) Ends here

        $('#to_branch').change(function() {

            var value = $('#to_branch').val();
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


        var awbs = [];
        $('#search_box').on('keyup', function(e) {
            $('#submitBaggingForm').prop("disabled", false);
            var code = (e.keyCode || e.which);
            // do nothing if it's an arrow key
            if (code == 37 || code == 38 || code == 39 || code == 40 || code == 17 || code == 18 || code == 9 || code == 8 || code == 46 || code == 27) {
                return;
            }

            <?php if (Auth::user()->branch === 'Dwarka-Hub' || Auth::user()->branch === 'faraz-hub' || Auth::user()->branch === 'Dahisar-Hub' || Auth::user()->branch === 'Pune1-Hub' || Auth::user()->branch === 'Ahmedabad1-Hub' || Auth::user()->branch === 'Hyderabad-Hub' || Auth::user()->branch === 'RT-Nagar-Hub' || Auth::user()->branch === 'Patna-Hub' || Auth::user()->branch === 'Guwahati-Hub' || Auth::user()->branch === 'Kolkata-Hub' || Auth::user()->branch === 'Pune-Hub' || Auth::user()->branch === 'Mumbai-Hub' || Auth::user()->branch === 'Andheri-Hub' || Auth::user()->branch === 'Agra-Hub' || Auth::user()->branch === 'Aligarh-Hub' || Auth::user()->branch === 'Bareilly-Hub' || Auth::user()->branch === 'Mathura-Hub' || Auth::user()->branch === 'Ludhiana-Hub' || Auth::user()->branch === 'Jaipur-Hub' || Auth::user()->branch === 'Dehradun-Hub' || Auth::user()->branch === 'Varanasi-Hub' || Auth::user()->branch === 'Jalandhar-Hub' || Auth::user()->branch === 'Gorakhpur-Hub' || Auth::user()->branch === 'Udaipur-Hub' || Auth::user()->branch === 'Ranchi-Hub' || Auth::user()->branch === 'Ahmedabad-Hub' || Auth::user()->branch === 'Azadpur-Hub' || Auth::user()->branch === 'Patel Nagar Hub' || Auth::user()->branch === 'South Delhi1 Hub' || Auth::user()->branch === 'Geeta Colony-Hub' || Auth::user()->branch === 'Noida-Sec-44-Hub') { ?>
                timer = setTimeout(function() {
                    var keywords = $('#search_box').val().split(/\n/);

                    for (var i = 0; i < keywords.length; i++) {
                        if (keywords[i].length > 0) {
                            var awbz = $.trim(keywords[i]);
                            $("#loading").show();
                            $.ajax({
                                url: '/ajax-show-bagging',
                                method: 'GET',
                                data: {
                                    keywords: awbz
                                }
                            }).done(function(response) {
                                $("#loading").hide();
                                //alert(response.status + i);
                                if (response.status == 'success') {
                                    if ($("#" + response.data.id).length == 0) {
                                        //it doesn't exist
                                        $('#search-results').prepend("<tr id='" + response.data.id + "' > \ <td><a href='/consignments/" + response.data.id + "' target='_blank' ><strong>" + response.data.awb + "</strong></a></td> \ <td>" + response.data.created_at + "</td> \ <td>" + response.data.customer_name + "</td> \ <td>" + response.data.pincode + "</td> \ <td>" + response.data.branch + "</td> \ <td>" + response.data.payment_mode + "</td> \ </tr>");
                                        $('#counter').html(function(i, val) {
                                            return +val + 1
                                        });
                                        $('#submitBaggingForm').prop("disabled", false);
                                        // $('#search_box').val('');
                                    } else {
                                        //   alert('This AWB Already added in the list !');
                                    }
                                } else if (response.status == 'error') {
                                    alert(response.message);
                                }
                            });
                        }
                    }
                    // 			$('#search_box').val('');
                }, 500);
                //alert(timer);
            <?php } else {
            ?>
                timer = setTimeout(function() {
                    var keywords = $('#search_box').val();

                    if (keywords.length > 0) {
                        var awbz = $.trim(keywords);
                        $("#loading").show();
                        $.ajax({
                            url: '/ajax-show-bagging',
                            method: 'GET',
                            data: {
                                keywords: awbz
                            }
                        }).done(function(response) {
                            $("#loading").hide();
                            //alert(response.status + i);
                            if (response.status == 'success') {
                                if ($("#" + response.data.id).length == 0) {
                                    //it doesn't exist
                                    $('#search-results').prepend("<tr id='" + response.data.id + "' > \ <td><a href='/consignments/" + response.data.id + "' target='_blank' ><strong>" + response.data.awb + "</strong></a></td> \ <td>" + response.data.created_at + "</td> \ <td>" + response.data.customer_name + "</td> \ <td>" + response.data.pincode + "</td> \ <td>" + response.data.branch + "</td> \ <td>" + response.data.payment_mode + "</td> \ </tr>");
                                    $('#counter').html(function(i, val) {
                                        return +val + 1
                                    });
                                    $('#submitBaggingForm').prop("disabled", false);
                                    awbs.push(response.data.awb);
                                    $('#awb').val(JSON.stringify(awbs));
                                    $('#search_box').val('');

                                } else {
                                    alert('This AWB Already added in the list !');
                                    $('#search_box').val('');
                                }
                            } else if (response.status == 'error') {
                                alert(response.message);
                                $('#search_box').val('');
                            }
                        });
                    }
                }, 500);



            <?php

            }
            ?>
            return false;
        }); //$('#search_box').on('keyup', function(e){}) Ends here



    }); //$(document).ready(function(){}) Ends here

    function down() {
        clearTimeout(timer);
    }

    function clearContents(element) {
        //element.value = '';
    }

    function getMessage(selectObject) {
        if (selectObject.checked) {
            var retVal = confirm("WARNING !! This will override consignment & bag branch mismatch by changing the default consignment branch to this bag's branch.");
            if (retVal == true) {
                return true;
            } else {
                document.getElementById("override").checked = false;
                return false;
            }
        }
    }


    $(function() {
        $('form').submit(function(e) {
            $('#loader').show();
        });
    });
</script>
@endsection