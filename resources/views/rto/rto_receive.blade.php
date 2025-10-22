@extends('layouts.app')

@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<div class="container-fluid" style="margin-top:110px;">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">

            <div class="row">
                <div class="col-md-12">
                    <div class="alert alert-danger">

                        <div class="panel panel-default">
                            <div class="panel-heading">
                                RTO Shipments Receive for Bag Code <b>{{$rto_bag->bag_code}}</b>
                            </div>
                            <div class="panel-body">

                                @if(Session::has('success_message'))
                                <div class="alert alert-success"><b>{!! session('success_message') !!}</b></div>
                                @endif

                                @if(Session::has('error_message'))
                                <div class="alert alert-danger"><b>{!! session('error_message') !!}</b></div>
                                @endif

                                <div class="alert alert-danger" role="alert" id="error" style="display: none; font-weight: bold;">

                                </div>

                                <input type="hidden" id="rto_bag_id" name="rto_bag_id" value="{{$rto_bag->id}}">

                                <table class="table table-bordered" cellspacing="0" border="0" id="ctl00_ContentPlaceHolder1_GridView2" style="width:98%;border-collapse:collapse;">
                                    <tbody>
                                        <tr>
                                            <th scope="col">Bag Code</th>
                                            <th scope="col">Shipment Count</th>
                                            <th scope="col">To Hub</th>
                                            <th scope="col">Created Date</th>
                                            <th scope="col">Updated Date</th>
                                        </tr>

                                        <tr>
                                            <td style="width:30px;">
                                                {{ $rto_bag->bag_code }}
                                            </td>

                                            <td style="width:0px;">
                                                <span style="font-size: 13px;">{{count($rto)}}</span>
                                            </td>

                                            <td style="width:0px;">
                                                <span style="font-size: 13px;">{{ $rto_bag->hub }}</span>
                                            </td>
                                            <td style="width:0px;">
                                                <span style="font-size: 13px;">{{ $rto_bag->created_at }}</span>
                                            </td>
                                            <td style="width:0px;">
                                                <span style="font-size: 13px;">{{ $rto_bag->updated_at }}</span>
                                            </td>
                                        </tr>


                                    </tbody>
                                </table>
                                <form class="form-horizontal" role="form" method="POST" action="/getReceiveRtoShipments">
                                    @if (Auth::user()->branch == $rto_bag->hub)
                                    <div class="row">

                                        <div class="col-md-4">
                                            <div class="panel panel-default">
                                                <div class="panel-heading">
                                                    <b>RTO shipments in this bag <span style="color: darkblue;">({{count($rto)}})</span></b>
                                                </div>
                                                <div class="panel-body" style="height:180px;overflow:auto;">
                                                    <table class="table table-bordered">
                                                        <thead>
                                                            <tr>
                                                                <th>Awb</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        @foreach ($rto as $item)

                                                        <tbody>
                                                            <td>{{$item->awb}}</td>
                                                            <td>{{$item->current_status}}</td>
                                                        </tbody>
                                                        @endforeach
                                                    </table>
                                                </div>
                                            </div>



                                        </div>

                                        <div class="col-md-4">
                                            <div class="panel panel-default">
                                                <div class="panel-heading">
                                                    <b>RTO shipments left to be received</b>
                                                </div>
                                                <div class="panel-body" style="height:180px;overflow:auto;">
                                                    <table class="table table-bordered">
                                                        <thead>
                                                            <tr>
                                                                <th>Awb</th>
                                                                <th>Status</th>
                                                            </tr>
                                                        </thead>
                                                        @foreach ($rto as $item)
                                                        @if ($item->current_status == 'RTO Bag Created' || $item->current_status == 'RTO Bag Transit To HUB' || $item->current_status == 'RTO Bag Verified At HUB')
                                                        <tbody>
                                                            <td>{{$item->awb}}</td>
                                                            <td>{{$item->current_status}}</td>
                                                        </tbody>
                                                        @endif
                                                        @endforeach
                                                    </table>

                                                </div>
                                            </div>



                                        </div>


                                        <div class="col-md-4">

                                            {{ csrf_field() }}
                                            <div class="form-group">
                                                <div class="col-md-12">
                                                    <div class="panel panel-default">
                                                        <div class="panel-heading">
                                                            <b>Enter or scan AWB</b>
                                                        </div>
                                                        <div class="panel-body">
                                                            <textarea name="search_box" id="search_box" rows="5" cols="60" class="form-control" style="max-height:auto;max-width: auto;"></textarea>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                            <input id="myInput" name="myInput[]" type="hidden" value="">
                                            <input id="rto_bag_id" name="rto_bag_id" type="hidden" value="{{$rto_bag->id}}">

                                        </div>
                                    </div>
                                    @else
                                    <div class="alert alert-danger"><b>{!! 'Woop\'s, Can not received RTO, bag does not belong to this hub' !!}</b></div>
                                    @endif
                            </div>
                        </div>

                        <div class="row">
                            <div class="col-md-12">
                                <table class="table table-bordered" cellspacing="1" border="1" id="ctl00_ContentPlaceHolder1_GridView2" style="width:98%;border-collapse:collapse;">
                                    <thead>
                                        <tr>
                                            <th scope="col">AWB</th>
                                            <th scope="col">Rto Date</th>
                                            <th scope="col">Customer Name</th>
                                            <th scope="col">Consignee Name</th>
                                            <th scope="col">Branch</th>
                                            <th scope="col">Updated By</th>
                                            <th scope="col">Status</th>
                                        </tr>
                                    </thead>

                                    <tbody id="search-results2">

                                    </tbody>
                                </table>
                            </div>
                            <div class="col-md-11">
                                <div class="form-group pull-right">
                                    <div class="col-md-6 col-md-offset-4">
                                        <input type="submit" formaction="getReceiveRtoShipments" name="" value="Receive RTO Shipment" id="btnSubmitRto" class="btn btn-primary"> &nbsp;&nbsp;&nbsp;&nbsp;
                                    </div>
                                </div>
                            </div>

                        </div>

                        </form>



                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

<script>
    var timer;
    $(document).ready(function() {

        if ($('input[type="hidden"][name*="myInput"]').val() == '') {
            document.getElementById("btnSubmitRto").disabled = true;
        } else {
            document.getElementById("btnSubmitRto").disabled = false;
        }

        $('#search_box').on('keyup', function(e) {
            var code = (e.keyCode || e.which);

            // if(code == 13)
            //  alert(code);

            if (code == 37 || code == 38 || code == 39 || code == 40 || code == 17 || code == 18 || code == 9 || code == 8 || code == 46 || code == 27) {
                return;
            }
            var elems = {};
            if (code == 13) {
                timer = setTimeout(function() {

                    var keywords = $('#search_box').val();
                    var rto_bag_id = $('#rto_bag_id').val();

                    if (keywords.length > 0) {

                        $("#loading").show();

                        $.ajax({

                            url: '/ajax_receive_rto',

                            method: 'GET',

                            data: {
                                keywords: keywords,
                                rto_bag_id: rto_bag_id
                            }

                        }).done(function(response) {
                            //alert(response.status);

                            $("#loading").hide();
                            if (response.status == 'success') {
                                if ($("#myInput").val() != '') {
                                    //alert("if");
                                    if ($("#myInput").val().includes(response.data.awb)) {
                                        alert("Already Scanned.");
                                        $('textarea#search_box').val("");
                                        return;
                                    } else {
                                        $('#search-results2').prepend("<tr id='" + response.data.id + "' > \ <td><a href='/consignments/" + response.data.id + "' target='_blank' ><strong>" + response.data.awb + "</strong></a></td> \ <td>" + response.data.rto_date + "</td> \ <td>" + response.data.customer_name + "</td> \ <td>" + response.data.consignee + "</td> \ <td>" + response.data.branch + "</td> \ <td>" + response.data.last_updated_by + "</td> \ <td align='center'>" + response.data.current_status + "\</tr > ");

                                        var temp = $('#search_box').val();
                                        temp = temp.replace(response.data.awb, '');
                                        temp = temp.trim();
                                        $('#search_box').val(temp);
                                        $('#Btnsubmit').show();
                                        $('textarea#search_box').val("");
                                        if (temp.length == 0)
                                            $('#btnRcv').prop('disabled', false);

                                        $('input[type="hidden"][name*="myInput"]').val($("#myInput").val() + ',' + response.data.awb);

                                        if ($('input[type="hidden"][name*="myInput"]').val() == '') {
                                            document.getElementById("btnSubmitRto").disabled = true;
                                        } else {
                                            document.getElementById("btnSubmitRto").disabled = false;
                                        }
                                    }
                                } else {
                                    //alert("else");
                                    $('#search-results2').prepend("<tr id='" + response.data.id + "' > \ <td><a href='/consignments/" + response.data.id + "' target='_blank' ><strong>" + response.data.awb + "</strong></a></td> \ <td>" + response.data.rto_date + "</td> \ <td>" + response.data.customer_name + "</td> \ <td>" + response.data.consignee + "</td> \ <td>" + response.data.branch + "</td> \ <td>" + response.data.last_updated_by + "</td> \ <td align='center'>" + response.data.current_status + "\</tr > ");

                                    var temp = $('#search_box').val();
                                    temp = temp.replace(response.data.awb, '');
                                    temp = temp.trim();
                                    $('#search_box').val(temp);

                                    $('#Btnsubmit').show();
                                    $('textarea#search_box').val("");
                                    if (temp.length == 0)
                                        $('#btnRcv').prop('disabled', false);

                                    $('input[type="hidden"][name*="myInput"]').val(response.data.awb);

                                    if ($('input[type="hidden"][name*="myInput"]').val() == '') {
                                        document.getElementById("btnSubmitRto").disabled = true;
                                    } else {
                                        document.getElementById("btnSubmitRto").disabled = false;
                                    }

                                }
                            } else if (response.status == 'error') {
                                $('#error').show();
                                $('#error').html(response.message);
                                $('textarea#search_box').val("");

                                if ($('input[type="hidden"][name*="myInput"]').val() == '') {
                                    document.getElementById("btnSubmitRto").disabled = true;
                                } else {
                                    document.getElementById("btnSubmitRto").disabled = false;
                                }
                            }


                        });

                    }

                }, 0);
            }

            return false;

        });

    });

    function down() {

        clearTimeout(timer);

    }



    function clearContents(element) {

        //element.value = '';

    }



    $('fa-trash').on('click', function() {

        $(this).closest('tr').remove();

    });





    $(document).ready(function() {



        $("#tbUser").on('click', '.btnDelete', function() {

            $(this).closest('tr').remove();

            $('#counter').html(function(i, val) {
                return +val - 1
            });

            if ($('#counter').html() < 1)

                $('#Btnsubmit').hide();



        });



    });

    function getMessage(selectObject) {
        if (selectObject.checked) {
            var retVal = confirm("WARNING !! Have you received the COD amount?");
            if (retVal == true) {
                return true;
            } else {
                document.getElementById("override").checked = false;
                return false;
            }
        }
    }

    $('body').bind('copy paste', function(e) {
        e.preventDefault();
        return false;
    });
</script>


@endsection