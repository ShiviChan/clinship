@extends('layouts.app')

@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading" style="padding-bottom: 20px">
                        <strong>Edit Bank Details Of {{ $bankDetail->username }}</strong>
                    </div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="POST"
                            action="/update-bank-details/{{ $bankDetail->id }}">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}

                            <div class="form-group{{ $errors->has('username') ? ' has-error' : '' }}">
                                <label for="username" class="col-md-4 control-label">Client Name</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="username"
                                        value="{{ $bankDetail->username }}" disabled>

                                    @if ($errors->has('username'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('username') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('bank') ? ' has-error' : '' }}">
                                <label for="bank" class="col-md-4 control-label">Bank Name</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="bank"
                                        value="{{ $bankDetail->bank }}" autofocus>

                                    @if ($errors->has('bank'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('bank') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('account') ? ' has-error' : '' }}">
                                <label for="account" class="col-md-4 control-label">Account Number</label>

                                <div class="col-md-6">
                                    <input type="text" class="form-control" name="account"
                                        value="{{ $bankDetail->account }}" autofocus>

                                    @if ($errors->has('account'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('account') }}</strong>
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
