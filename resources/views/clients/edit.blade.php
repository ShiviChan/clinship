@extends('layouts.app')

@section('content')
    <div class="container-fluid">
        <div class="row" style="margin-top: 140px">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading">
                        Edit Client
                    </div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="POST" action="/clients/{{ $client->id }}">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}

                            <div class="form-group{{ $errors->has('client_name') ? ' has-error' : '' }}">
                                <label for="client_name" class="col-md-4 control-label">Name</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="client_name"
                                        value="{{ $client->name }}" autofocus>

                                    @if ($errors->has('client_name'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('client_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('username_name') ? ' has-error' : '' }}">
                                <label for="username_name" class="col-md-4 control-label">Username</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="username_name"
                                        value="{{ $client->username }}" autofocus>

                                    @if ($errors->has('username_name'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('username_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('user_password') ? ' has-error' : '' }}">
                                <label for="user_password" class="col-md-4 control-label">Password</label>

                                <div class="col-md-6">
                                    <input type="password" class="form-control" name="user_password" value=""
                                        placeholder="Password can't be shown" autofocus>

                                    @if ($errors->has('user_password'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('user_password') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('email_id') ? ' has-error' : '' }}">
                                <label for="email_id" class="col-md-4 control-label">Email ID</label>

                                <div class="col-md-6">
                                    <input type="email" class="form-control" name="email_id" value="{{ $client->email }}"
                                        autofocus>

                                    @if ($errors->has('email_id'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('email_id') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            @if (!empty($client->user_address))
                                <div class="form-group{{ $errors->has('mobile') ? ' has-error' : '' }}">
                                    <label for="mobile" class="col-md-4 control-label">Mobile</label>

                                    <div class="col-md-6">
                                        <input type="text" class="form-control" name="mobile"
                                            value="{{ $client->user_address->mobile }}" autofocus>

                                        @if ($errors->has('mobile'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('mobile') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="form-group{{ $errors->has('bank_name') ? ' has-error' : '' }}">
                                <label for="bank_name" class="col-md-4 control-label">Bank Name</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="bank_name" value="{{ $client->bank }}"
                                        autofocus>

                                    @if ($errors->has('bank_name'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('bank_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('bank_account') ? ' has-error' : '' }}">
                                <label for="bank_account" class="col-md-4 control-label">Bank AC Number</label>

                                <div class="col-md-6">
                                    <input type="number" class="form-control" name="bank_account"
                                        value="{{ $client->account }}" autofocus>

                                    @if ($errors->has('bank_account'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('bank_account') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('ifsc') ? ' has-error' : '' }}">
                                <label for="ifsc" class="col-md-4 control-label">IFSC Code</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="ifsc"
                                        value="{{ $client->ifsc }}" autofocus>

                                    @if ($errors->has('ifsc'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('ifsc') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            @if (!empty($client->user_address))
                                <div class="form-group{{ $errors->has('address') ? ' has-error' : '' }}">
                                    <label for="address" class="col-md-4 control-label">Address</label>

                                    <div class="col-md-6">

                                        <textarea class="form-control" name="address" rows="4" cols="50" autofocus>{{ $client->user_address->address }}</textarea>

                                        @if ($errors->has('address'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('address') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="form-group{{ $errors->has('state') ? ' has-error' : '' }}">
                                    <label for="state" class="col-md-4 control-label">State</label>

                                    <div class="col-md-6">
                                        <input type="text" class="form-control" name="state"
                                            value="{{ $client->user_address->state }}" autofocus>

                                        @if ($errors->has('state'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('state') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="form-group{{ $errors->has('city') ? ' has-error' : '' }}">
                                    <label for="city" class="col-md-4 control-label">City</label>

                                    <div class="col-md-6">
                                        <input type="text" class="form-control" name="city"
                                            value="{{ $client->user_address->city }}" autofocus>

                                        @if ($errors->has('city'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('city') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                <div class="form-group{{ $errors->has('pincode') ? ' has-error' : '' }}">
                                    <label for="pincode" class="col-md-4 control-label">Pincode</label>

                                    <div class="col-md-6">
                                        <input type="text" class="form-control" name="pincode"
                                            value="{{ $client->user_address->pincode }}" autofocus>

                                        @if ($errors->has('pincode'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('pincode') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            @endif

                            <div class="form-group{{ $errors->has('is_active') ? ' has-error' : '' }}">
                                <label for="is_active" class="col-md-4 control-label">Status</label>

                                <div class="col-md-6">
                                    <select class="form-control" name="is_active" autofocus>
                                        @if ($client->is_active == 0)
                                            <option value="1">Active</option>
                                            <option value="0" selected>Inactive</option>
                                        @else
                                            <option value="1" selected>Active</option>
                                            <option value="0">Inactive</option>
                                        @endif
                                    </select>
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
