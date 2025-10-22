@extends('layouts.app')
@section('content')
    <div class="container-fluid">
        <div class="row" style="margin-top: 140px">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading">Add New Client</div>
                    <div class="panel-body">
                        @if (\Session::has('success'))
                            <div class="alert alert-success">
                                <ul>
                                    <li>{!! \Session::get('success') !!}</li>
                                </ul>
                            </div>
                        @endif
                        <form class="form-horizontal" role="form" method="POST" action="/clients">
                            {{ csrf_field() }}
                            <div class="form-group{{ $errors->has('client_name') ? ' has-error' : '' }}">
                                <label for="client_name" class="col-md-4 control-label">Name</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="client_name" value="" autofocus
                                        required>
                                    @if ($errors->has('client_name'))
                                        <span class="help-block"> <strong>{{ $errors->first('client_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('username_name') ? ' has-error' : '' }}">
                                <label for="username_name" class="col-md-4 control-label">Username</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="username_name" value="" autofocus
                                        required>
                                    @if ($errors->has('username_name'))
                                        <span class="help-block"> <strong>{{ $errors->first('username_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('user_password') ? ' has-error' : '' }}">
                                <label for="user_password" class="col-md-4 control-label">Password</label>
                                <div class="col-md-6">
                                    <input type="password" class="form-control" name="user_password" value=""
                                        autofocus required>
                                    @if ($errors->has('user_password'))
                                        <span class="help-block"> <strong>{{ $errors->first('user_password') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('email_id') ? ' has-error' : '' }}">
                                <label for="email_id" class="col-md-4 control-label">Email ID</label>
                                <div class="col-md-6">
                                    <input type="email" class="form-control" name="email_id" value="" autofocus
                                        required>
                                    @if ($errors->has('email_id'))
                                        <span class="help-block"> <strong>{{ $errors->first('email_id') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('mobile') ? ' has-error' : '' }}">
                                <label for="mobile" class="col-md-4 control-label">Mobile</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="mobile" value="" autofocus>
                                    @if ($errors->has('mobile'))
                                        <span class="help-block"> <strong>{{ $errors->first('mobile') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('bank_name') ? ' has-error' : '' }}">
                                <label for="bank_name" class="col-md-4 control-label">Bank Name</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="bank_name" value="" autofocus
                                        required>
                                    @if ($errors->has('bank_name'))
                                        <span class="help-block"> <strong>{{ $errors->first('bank_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('bank_account') ? ' has-error' : '' }}">
                                <label for="bank_account" class="col-md-4 control-label">Bank AC Number</label>
                                <div class="col-md-6">
                                    <input type="number" class="form-control" name="bank_account"
                                        value="{{ old('bank_account') }}" autofocus required>
                                    @if ($errors->has('bank_account'))
                                        <span class="help-block"> <strong>{{ $errors->first('bank_account') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('ifsc') ? ' has-error' : '' }}">
                                <label for="ifsc" class="col-md-4 control-label">IFSC Code</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="ifsc"
                                        value="{{ old('ifsc') }}" autofocus required>
                                    @if ($errors->has('ifsc'))
                                        <span class="help-block"> <strong>{{ $errors->first('ifsc') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('address') ? ' has-error' : '' }}">
                                <label for="address" class="col-md-4 control-label">Address</label>
                                <div class="col-md-6">
                                    <textarea name="address" rows="2" cols="20" class="form-control" required style="height:150px;"></textarea>
                                    @if ($errors->has('address'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('address') }}</strong> </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('state') ? ' has-error' : '' }}">
                                <label for="state" class="col-md-4 control-label">State</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="state" value="" autofocus>
                                    @if ($errors->has('state'))
                                        <span class="help-block"> <strong>{{ $errors->first('state') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('city') ? ' has-error' : '' }}">
                                <label for="city" class="col-md-4 control-label">City</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="city" value="" autofocus>
                                    @if ($errors->has('city'))
                                        <span class="help-block"> <strong>{{ $errors->first('city') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('pincode') ? ' has-error' : '' }}">
                                <label for="pincode" class="col-md-4 control-label">Pincode</label>
                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="pincode" value="" autofocus>
                                    @if ($errors->has('pincode'))
                                        <span class="help-block"> <strong>{{ $errors->first('pincode') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
                                    <button type="submit" class="btn btn-primary button-prevent-multiple-submits"> Add
                                        Client </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
        <div id="loader"></div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script>
        jQuery(document).ready(function($) {
            $('#loader').hide();
            $(function() {
                $('form').submit(function(e) {
                    $('#loader').show();
                });
            });
        });
    </script>
@endsection
