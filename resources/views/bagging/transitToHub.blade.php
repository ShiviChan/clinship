@extends('layouts.app')

@section('content')
<div class="container" style="margin-top:110px;">
    <div class="row">
        <div class="col-md-10 col-md-offset-1">
            <div class="panel panel-default">
                <div class="panel-heading">Co Loader Master Bag</div>
                <div class="panel-body">
                    <form class="form-horizontal form-prevent-multiple-submits" role="form" method="POST" action="/do-coloader-intransit" enctype="multipart/form-data" >
                        {{ csrf_field() }}

                        <div class="form-group{{ $errors->has('pod_code') ? ' has-error' : '' }}">
                            <label for="bag_code" class="col-md-4 control-label">Master Bag Code</label>

                            <div class="col-md-6">
                                <input id="bag_code" type="text" class="form-control" name="bag_code" value="{{ $bag_code }}" readonly="readonly" autofocus>

                                @if ($errors->has('bag_code'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('bag_code') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group{{ $errors->has('co_loader_name') ? ' has-error' : '' }}">
                            <label for="co_loader_name" class="col-md-4 control-label">Co Loader Name</label>

                            <div class="col-md-6">
                                <input id="co_loader_name" type="text" class="form-control" name="co_loader_name" value="{{ $coloaderName }}" readonly="readonly" autofocus>

                                @if ($errors->has('co_loader_name'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('co_loader_name') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <input type="hidden" name="created_by" value="{{ Auth::user()->branch }}" />
                        <input type="hidden" name="co_loader_id" value="{{ $coloaderId }}" />
                        <input id="bagIds" type="hidden" name="bagIds" value="{{$bagIds}}" />
                        <input id="urlToRedirect" type="hidden" name="urlToRedirect" value="{{$urlToRedirect}}" />
                        <div class="form-group{{ $errors->has('no_of_bags') ? ' has-error' : '' }}">
                            <label for="no_of_bags" class="col-md-4 control-label">No. of Bags</label>

                            <div class="col-md-6">
                                <input type="text" class="form-control" name="no_of_bags" value="{{ $bagCount }}" readonly="readonly" autofocus>

                                @if ($errors->has('no_of_bags'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('no_of_bags') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>


                        <div class="form-group{{ $errors->has('cd_number') ? ' has-error' : '' }}">
                            <label for="cd_number" class="col-md-4 control-label">CD Number</label>

                            <div class="col-md-6">
                                <input id="cd_number" type="text" class="form-control" name="cd_number" value="{{ old('cd_number') }}" required autofocus>

                                @if ($errors->has('cd_number'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('cd_number') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>

                        <div class="form-group{{ $errors->has('source') ? ' has-error' : '' }}">
                            <label for="source" class="col-md-4 control-label">Source</label>

                            <div class="col-md-6">
                                <input id="source" type="text" class="form-control" name="source" value="{{ Auth::user()->branch }}" readonly="readonly" autofocus>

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
                                <input id="destination" type="text" class="form-control" name="destination" value="{{ $destinationHub }}" readonly="readonly" autofocus>

                                @if ($errors->has('destination'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('destination') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="form-group{{ $errors->has('weight') ? ' has-error' : '' }}">
                            <label for="weight" class="col-md-4 control-label">Actual Weight</label>

                            <div class="col-md-6">
                                <input id="weight" type="text" class="form-control" name="weight" value="<?php echo number_format((float)$total_weight, 2, '.', '') ?> Kgs" readonly="readonly" autofocus>

                                @if ($errors->has('weight'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('weight') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="form-group{{ $errors->has('vol_weight') ? ' has-error' : '' }}">
                            <label for="vol_weight" class="col-md-4 control-label">Volumetric Weight</label>

                            <div class="col-md-6">
                                <input id="vol_weight" type="text" class="form-control" name="vol_weight" value="{{ old('vol_weight') }}" required autofocus>

                                @if ($errors->has('vol_weight'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('vol_weight') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
                        <div class="form-group{{ $errors->has('transit_mode') ? ' has-error' : '' }}">
                            <label for="transit_mode" class="col-md-4 control-label">Transit Mode</label>

                            <div class="col-md-6">
                                <input id="transit_mode" type="text" class="form-control" name="transit_mode" value="{{ old('transit_mode') }}" required autofocus>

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
                                <input id="cd_slip" type="file" name="cd_slip" style="margin-top: 3px" accept="image/png, image/jpeg, image/jpg" required autofocus>

                                @if ($errors->has('cd_slip'))
                                    <span class="help-block">
                                        <strong>{{ $errors->first('cd_slip') }}</strong>
                                    </span>
                                @endif
                            </div>
                        </div>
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
    <div id="loader"></div>
</div>

<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

<script>
jQuery(document).ready(function($){

$('#loader').hide();

$(function() {
    $('form').submit(function(e) {
      $('#loader').show();
    });
  });

});
</script>
@endsection
