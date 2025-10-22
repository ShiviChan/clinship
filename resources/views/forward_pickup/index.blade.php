@extends('layouts.app')
@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
</script>
<div class="container-fluid" style="margin-top:110px;">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">

            <div class="row">
                <div class="col-md-12">
                    <div>

                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Shipment Tracking
                            </div>
                            <div class="panel-body">
                                @if (Session::has('success_message'))
                                <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                @endif

                                @if (Session::has('message'))
                                <?php $data = Session::get('message'); ?>

                                @if ($data['notFound'] != '')
                                <div class="alert alert-danger"><strong>{!! 'AWB number not Found:' !!}
                                        {!! strtoupper($data['notFound']) !!} </strong></div>
                                @endif

                                @if ($data['notSDU'] != '')
                                <div class="alert alert-danger"><strong>{!! 'AWB number current status is not Soft Data Upload:' !!}
                                        {!! strtoupper($data['notSDU']) !!} </strong></div>
                                @endif

                                @if ($data['outForPickup'] != '')
                                <div class="alert alert-success"><strong>{!! 'AWB number is Out for Pickup:' !!}
                                        {!! strtoupper($data['outForPickup']) !!} </strong></div>
                                @endif

                                @endif

                                <form class="form-horizontal" role="form" method="POST" action="/forword_pickup">
                                    {{ csrf_field() }}
                                    <div class="form-group">
                                        <label class="col-md-4 control-label" for="exampleInputEmail1">Enter Selected
                                            Tracking Option </label>
                                        <div class="col-md-6">
                                            <textarea name="awb_no" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno" class="form-control" style="height:200px;width:550px;" placeholder="Example&#10;TEST00001&#10;TEST00002&#10;TEST00003&#10;TEST00004&#10;TEST00005&#10;TEST00006" required>@if (isset($_POST['trackingdata'])) {{ trim($_POST['trackingdata']) }} @endif</textarea>
                                        </div>
                                        <br>
                                        <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4" style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                    </div>
                                    <div class="driver_error" style="text-align: center; color: red; font-size: 16px; margin-top: -11px; margin-bottom: 5px;">
                                        Kindly select Driver to make Out for Pickup</div>
                                    <div class="form-group">
                                        <label class="col-md-4 control-label" for="exampleInputDriver">Select Rider To
                                            Make Ofd </label>
                                        <div class="col-md-3">
                                            <select id="driver_name" multiple="multiple" class="driver_name" name="driver_name[]" autofocus required="required">
                                                @foreach ($drivers as $driver)
                                                <option value="{{ $driver->id }}" {{ !empty(request('name')) && in_array($driver->name, request('name')) ? 'selected' : '' }}>
                                                    {{ $driver->name }}
                                                </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-2">
                                            <button type="submit" id="submit" class="btn btn-sm btn-primary btn-create">Submit</button>
                                        </div>

                                    </div>
                            </div>
                            </form>
                        </div>
                    </div>

                    <div>

                    </div>

                </div>
            </div>
        </div>

    </div>

</div>
</div>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script>
    jQuery(document).ready(function($) {
        $(".driver_error").hide();

        function executeAsync(func) {
            setTimeout(func, 5000);
        }

        $('#driver_name').multiselect({
            includeSelectAllOption: true,
            maxHeight: 200,
            buttonWidth: 200,
            validate: true,
        });

        document.getElementById('submit').onclick = function() {
            var selected = [];
            for (var option of document.getElementById('driver_name').options) {
                if (option.selected) {
                    selected.push(option.value);
                }
            }
            if (selected.length < 1) {
                $(".driver_error").show();
                executeAsync(function() {
                    $(".driver_error").hide();
                });
            } else {
                $(".driver_error").show();
            }

        }

    });
</script>
@endsection