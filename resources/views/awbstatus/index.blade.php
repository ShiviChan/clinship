@extends('layouts.app')

@section('content')

<script>
    function show_fields() {
        var value = document.getElementById("remarks-delivered");
        if (value.value == 'Delivered to the authorized') {
            document.getElementById("relative_name").style.display = 'inline';
            document.getElementById("relation").style.display = 'inline';
        } else {
            document.getElementById("relative_name").style.display = 'none';
            document.getElementById("relation").style.display = 'none';
        }
    }

    function validateForm() {
        if (document.getElementById('status').value == '') {
            alert("Kindly select consignment status.");
            return false;
        }
        if (document.getElementById('remarks-delivered').value == 'Please Select Delivery Remarks') {
            alert("Kindly select Remarks.");
            return false;
        }

        var awbs = document.getElementById("awbs").value;
        if (awbs == null || awbs == "") {
            alert("Please Enter AWB No.");
            return false;
        }

        if (document.getElementById('remarks-delivered').value == 'Delivered to the authorized') {
            if (document.getElementById('relation_field').value == '' || document.getElementById('relative_name_field').value == '') {
                alert('Relation or Relative name is not filled');
                return false;
            }
        }
        if (document.getElementById('delivered-date-time-delivered').value == '') {
            alert('Delivered Date can\'t be empty');
            return false;
        }


    }
</script>
<div class="container-fluid">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">
            <div class="row">
                <div class="col-md-12">
                    <div>
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Message Log
                            </div>
                            <div class="panel-body">
                                @if(Session::has('message'))
                                <?php $data = Session::get('message'); ?>
                                @if($data['delivered']!='')
                                <div class="alert alert-success"><strong> {!!'Delivered Awb: '!!} {!!$data['delivered']!!}</strong></div>
                                @endif

                                @if($data['not_found']!='')
                                <div class="alert alert-danger"><strong> {!!'Awb no. not found:'!!} {!!$data['not_found']!!}</strong></div>
                                @endif

                                @if($data['not_ofd']!='')
                                <div class="alert alert-danger"><strong>{!!'Awb no. not Out for Delivery:'!!} {!!strtoupper($data['not_ofd'])!!} </strong></div>
                                @endif
                                @endif
                            </div>
                        </div>
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Mark Delivered With POD
                            </div>
                            <div class="panel-body">
                                <form class="form-horizontal" role="form" name="Form" onsubmit="return validateForm()" method="POST" action="/awbstatus" novalidate>
                                    {{ csrf_field() }}
                                    @if ($errors->any())
                                    <div class="alert alert-danger">
                                        <ul>
                                            @foreach ($errors->all() as $error)
                                            <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                    @endif
                                    <div class="form-group">
                                        <label for="exampleInputEmail1" class="col-md-4 control-label">Status</label>
                                        <div class="col-md-6">
                                            <select id="status" onchange="getComboA(this)" class="form-control" name="status" value="{{ old('status') }}" required autofocus>
                                                <option value="">Please Select Consignment Status</option>
                                                <option value="Delivered" title="">Delivered</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group{{ $errors->has('remarks') ? ' has-error' : '' }}">
                                        <label for="remarks" class="col-md-4 control-label">Remarks</label>

                                        <div class="col-md-6">
                                            <select onchange="show_fields(this)" id="remarks-delivered" class="form-control" name="remarks" value="{{ old('remarks') }}" required autofocus>
                                                <option value="Please Select Delivery Remarks">Please Select Delivery Remarks</option>
                                                <option value="Delivered to the owner" title="">Delivered to the owner</option>
                                                <option value="Delivered to the authorized" title="">Delivered to the authorized</option>

                                            </select>
                                            @if ($errors->has('remarks'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('remarks') }}</strong>
                                            </span>
                                            @endif

                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="exampleInputEmail1" class="col-md-4 control-label">Waybill</label>
                                        <div class="col-md-6">
                                            <textarea name="awbs" id="awbs" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybill" class="form-control" placeholder="Scan waybill and press submit button." style="height:150px;" required></textarea><br>
                                        </div>
                                    </div>

                                    <div id="relative_name" class="form-group" style="display:none">
                                        <label for="received-by-delivered" class="col-md-4 control-label">Authorized Person Name:</label>
                                        <div class="col-md-6">
                                            <input id="relative_name_field" placeholder="Relative Name" type="text" class="form-control" name="relative_name" />
                                        </div>
                                    </div>

                                    <div id="relation" class="form-group" style="display:none">
                                        <label for="received-by-delivered" class="col-md-4 control-label">Relation:</label>
                                        <div class="col-md-6">
                                            <input id="relation_field" placeholder="Relation" type="text" class="form-control" name="relation" />
                                        </div>
                                    </div>

                                    <div id="delivered-date-time-delivered-div" class="form-group">
                                        <label for="delivered-date-time-delivered" class="col-md-4 control-label">Delivered Date Time:</label>
                                        <div class="col-md-6">
                                            <input id="delivered-date-time-delivered" class="form-control" type="text" name="delivered_date_time" id="delivered_date_time" placeholder="yyyy-mm-dd" autocomplete="off">
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <div class="col-md-6 pull-right">
                                            <button type="submit" class="btn btn-primary">
                                                Submit
                                            </button>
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
</div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-timepicker-addon/1.6.3/i18n/jquery-ui-timepicker-addon-i18n.js"></script>
<script src="https://cdn.jsdelivr.net/jquery.ui.timepicker.addon/1.4.5/jquery-ui-timepicker-addon.min.js"></script>

<script>
    $.noConflict(); //Not to conflict with other scripts
    jQuery(document).ready(function($) {

        $("#delivered-date-time-delivered").datetimepicker({
            changeMonth: true,
            changeYear: true,
            dateFormat: 'yy-mm-dd',
            defaultDate: new Date(),
        }).datepicker("setDate", date_from);



        if (getUrlParameter('show_future_deliveryDate')) {
            var date_from = getUrlParameter('show_future_deliveryDate');

        } else {
            var show_future_delivery_date = new Date();
        }

    });
</script>

@endsection