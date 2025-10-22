@extends('layouts.app')

@section('content')
    <div class="container" style="margin-top:110px;">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading" style="padding-bottom: 20px; margin:auto">
                        <strong>Edit {{ $consignment->order->awb }} History</strong>
                        <span class="pull-right">
                            <a href="/show-order-history/{{ $consignment->order_id }}"><button type="button"
                                    class="btn btn-sm btn-primary btn-create">Back</button></a>

                        </span>
                    </div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="POST"
                            action="/update-order-history/{{ $consignment->id }}">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}

                            <div class="form-group{{ $errors->has('location') ? ' has-error' : '' }}">
                                <label for="location" class="col-md-4 control-label">Location</label>

                                <div class="col-md-6">
                                    <input id="location" type="text" class="form-control" name="location"
                                        value="{{ $consignment->location }}" autofocus>

                                    @if ($errors->has('location'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('location') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('last_updated_by') ? ' has-error' : '' }}">
                                <label for="last_updated_by" class="col-md-4 control-label">Last Updated By</label>

                                <div class="col-md-6">
                                    <input id="last_updated_by" type="text" class="form-control" name="last_updated_by"
                                        value="{{ $consignment->last_updated_by }}" autofocus>

                                    @if ($errors->has('last_updated_by'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('last_updated_by') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('current_status') ? ' has-error' : '' }}">
                                <label for="current_status" class="col-md-4 control-label">Current Status</label>

                                <div class="col-md-6">
                                    <select id="current_status" class="form-control" name="current_status" autofocus>
                                        @foreach ($statuses as $status)
                                            <option value="{{ $status->our_status }}" <?php if ($consignment->current_status == $status->our_status) {
                                                echo 'selected';
                                            } ?>>
                                                {{ $status->our_status }}</option>
                                        @endforeach
                                    </select>

                                    @if ($errors->has('current_status'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('current_status') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('remarks') ? ' has-error' : '' }}">
                                <label for="remarks" class="col-md-4 control-label">Remarks</label>

                                <div class="col-md-6">
                                    <select id="remarks" class="form-control" name="remarks" autofocus>
                                        @foreach ($remarks as $remark)
                                            <option value="{{ $remark->dp_status }}" <?php if ($consignment->remarks == $remark->dp_status) {
                                                echo 'selected';
                                            } ?>>
                                                {{ $remark->dp_status }}</option>
                                        @endforeach
                                    </select>

                                    @if ($errors->has('remarks'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('remarks') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('created_at') ? ' has-error' : '' }}">
                                <label for="created_at" class="col-md-4 control-label">Updated At</label>

                                <div class="col-md-6">
                                    <input id="created_at" type="text" class="form-control" name="created_at"
                                        value="{{ $consignment->created_at }}" disabled>

                                    @if ($errors->has('created_at'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('created_at') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
                                    <button type="submit" class="btn btn-primary">
                                        Update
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
