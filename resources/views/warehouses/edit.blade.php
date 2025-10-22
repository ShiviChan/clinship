@extends('layouts.app')

@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        Edit Warehouse
                    </div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="POST" action="/warehouse/{{ $warehouse->id }}">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}

                            <div class="form-group{{ $errors->has('warehouse_name') ? ' has-error' : '' }}">
                                <label for="warehouse_name" class="col-md-4 control-label">Name</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="warehouse_name"
                                        value="{{ $warehouse->warehouse_name }}" autofocus>

                                    @if ($errors->has('warehouse_name'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('warehouse_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('warehouse_address') ? ' has-error' : '' }}">
                                <label for="warehouse_address" class="col-md-4 control-label">Address</label>

                                <div class="col-md-6">

                                    <textarea class="form-control" name="warehouse_address" rows="4" cols="50" autofocus>{{ $warehouse->warehouse_address }}</textarea>

                                    @if ($errors->has('warehouse_address'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('warehouse_address') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('warehouse_state') ? ' has-error' : '' }}">
                                <label for="warehouse_state" class="col-md-4 control-label">State</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="warehouse_state"
                                        value="{{ $warehouse->warehouse_state }}" autofocus>

                                    @if ($errors->has('warehouse_state'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('warehouse_state') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('warehouse_city') ? ' has-error' : '' }}">
                                <label for="warehouse_city" class="col-md-4 control-label">City</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="warehouse_city"
                                        value="{{ $warehouse->warehouse_city }}" autofocus>

                                    @if ($errors->has('warehouse_city'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('warehouse_city') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('warehouse_pincode') ? ' has-error' : '' }}">
                                <label for="warehouse_pincode" class="col-md-4 control-label">Pincode</label>

                                <div class="col-md-6">
                                    <input type="number" class="form-control" name="warehouse_pincode"
                                        value="{{ $warehouse->warehouse_pincode }}" autofocus>

                                    @if ($errors->has('warehouse_pincode'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('warehouse_pincode') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('warehouse_contact') ? ' has-error' : '' }}">
                                <label for="warehouse_contact" class="col-md-4 control-label">Contact</label>

                                <div class="col-md-6">
                                    <input type="text" type="number" class="form-control" name="warehouse_contact"
                                        value="{{ $warehouse->warehouse_contact }}" autofocus>

                                    @if ($errors->has('warehouse_contact'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('warehouse_contact') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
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
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-timepicker-addon/1.6.3/i18n/jquery-ui-timepicker-addon-i18n.js">
    </script>
    <script src="https://cdn.jsdelivr.net/jquery.ui.timepicker.addon/1.4.5/jquery-ui-timepicker-addon.min.js"></script>
@endsection
