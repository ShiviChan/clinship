@extends('layouts.app')
@section('content')

<head>
    <meta name="csrf-token" content="{{ csrf_token() }}" />
</head>

<div class="container">
    <div class="row">
        <div class="panel panel-default">
            <div class="panel-heading"><strong>Update Shipping Details</strong></div>
            <div class="panel-body">
                <div class="row">
                    <div id="error_div" class="alert alert-danger" style="margin: 10px; display: none;">
                    </div>
                    @if (Session::get('success_message')!='')
                    <div class="alert alert-success" style="margin: 10px;">
                        {{Session::get('success_message')}}
                    </div>
                    @endif
                    <div class="col-md-4">
                        <form action="/get_shipment_details" method="POST" id="myFormId">
                            <div class="form-group">
                                <label for="email">Enter AWB:</label>
                                <input type="text" class="form-control" name="awb" placeholder="AWB" autocomplete="off" autofocus required>
                            </div>
                            <input class="btn btn-primary" type="submit" value="Get Details">
                        </form>
                    </div>

                    <div class="col-md-8">
                        <form action="/updateShipmentDetails" method="POST">
                            {!! csrf_field() !!}
                            <div class="form-group">
                                <input type="hidden" name="id" id="id">
                                <label for="awb">AWB:</label>
                                <input type="text" class="form-control" id="awb" name="awb" placeholder="AWB" autocomplete="off" readonly required>
                                <label for="mobile">Mobile:</label>
                                <input type="text" class="form-control" id="mobile" name="mobile" placeholder="mobile" autocomplete="off" required>
                                <label for="pincode">Pincode:</label>
                                <input type="text" class="form-control" id="pincode" name="pincode" placeholder="Pincode" autocomplete="off" required>
                                <label for="address">Address:</label>
                                <input type="text" class="form-control" id="address" name="address" placeholder="Address" autocomplete="off" required>
                            </div>
                            <input class="btn btn-primary" type="submit" value="Submit Changes">
                        </form>
                    </div>
                </div>


            </div>
        </div>
    </div>
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script>
    $("form#myFormId").submit(function() {
        var mydata = $("form#myFormId").serialize();
        $.ajax({
            type: "POST",
            url: "/get_shipment_details",
            headers: {
                'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
            },
            data: mydata,
            success: function(response, textStatus, xhr) {
                if (response['error'] == 'false') {
                    $("#id").val(response['data']['id']);
                    $("#awb").val(response['data']['awb']);
                    $("#mobile").val(response['data']['mobile']);
                    $("#pincode").val(response['data']['pincode']);
                    $("#address").val(response['data']['consignee_address']);

                } else {
                    $("#error_div").show();
                    $('#error_div').text(response['message']);
                }
            },
            error: function(xhr, textStatus, errorThrown) {
                console.log("error");
            }
        });
        return false;
    });
</script>


@endsection