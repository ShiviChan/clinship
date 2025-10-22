@extends('layouts.app')
@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div class="row">
            <div class="col-md-10 col-md-offset-1">
                <div class="panel panel-default">
                    <div class="panel-heading">Co Loader Master Bag</div>
                    <div class="panel-body">
                        <form class="form-horizontal form-prevent-multiple-submits" role="form" method="POST"
                            action="/rto-bagging/do-transit" enctype="multipart/form-data">
                            {{ csrf_field() }}
                            <div class="form-group">
                                <label for="bag_code" class="col-md-4 control-label">Bag Code</label>
                                <div class="col-md-6">
                                    <input id="bag_code" type="text" class="form-control" name="bag_code"
                                        value="{{ $rtoBag->bag_code }}" readonly="readonly" autofocus>

                                    @if ($errors->has('bag_code'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('bag_code') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>



                            <div class="form-group{{ $errors->has('source') ? ' has-error' : '' }}">
                                <label for="source" class="col-md-4 control-label">Source</label>

                                <div class="col-md-6">
                                    <input id="source" type="text" class="form-control" name="source"
                                        value="{{ Auth::user()->branch }}" readonly="readonly" autofocus>

                                    @if ($errors->has('source'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('source') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('destination') ? ' has-error' : '' }}">
                                <label for="destination" class="col-md-4 control-label">Destination</label>
                                <div class="col-md-6">
                                    <input id="destination" type="text" class="form-control" name="destination"
                                        value="{{ $rtoBag->hub }}" readonly="readonly" autofocus>

                                    @if ($errors->has('destination'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('destination') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group" id="to_hubDiv">
                                <label class="col-md-4 control-label" for="to_hub">
                                    Select Coloader
                                </label>
                                <div class="col-md-6">
                                    <select autofocus="" class="form-control" id="coloader" name="coloader" required=""
                                        value="{{ old('coloader') }}">
                                        <option value="">
                                            None
                                        </option>
                                        @foreach ($coloaders as $coloader)
                                            <option value="{{ ucwords($coloader->name) }}">
                                                {{ ucwords($coloader->name) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @if ($errors->has('coloader'))
                                        <span class="help-block">
                                            <strong>
                                                {{ $errors->first('coloader') }}
                                            </strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('cd_number') ? ' has-error' : '' }}">
                                <label for="cd_number" class="col-md-4 control-label">CD Number</label>

                                <div class="col-md-6">
                                    <input id="cd_number" type="text" class="form-control" name="cd_number"
                                        value="{{ old('cd_number') }}" autocomplete="off" required>

                                    @if ($errors->has('cd_number'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('cd_number') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('transit_mode') ? ' has-error' : '' }}">
                                <label for="transit_mode" class="col-md-4 control-label">Transit Mode</label>
                                <div class="col-md-6">
                                    <select name="trans_mode" id="trans_mode" class="form-control" required autofocus>
                                        <option value="">None</option>
                                        <option value="Air">Air</option>
                                        <option value="Road">Road</option>
                                        <option value="Train">Train</option>
                                    </select>

                                    @if ($errors->has('transit_mode'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('transit_mode') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <div class="form-group{{ $errors->has('cd_slip') ? ' has-error' : '' }}">
                                <label for="cd_slip" class="col-md-4 control-label">Upload CD Slip</label>
                                <div class="col-md-6">
                                    <input id="cd_slip" type="file" name="cd_slip" style="margin-top: 3px"
                                        accept="image/png, image/jpeg, image/jpg" required autofocus>

                                    @if ($errors->has('cd_slip'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('cd_slip') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>
                            <input id="cd_slip" type="hidden" name="id" value="{{$id}}">
                            
                            <br /><br />
                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
                                    <button type="submit" class="btn btn-primary button-prevent-multiple-submits">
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
@endsection
