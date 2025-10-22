@extends('layouts.app')
@section('content')

    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">

                <div class="row">
                    <div class="col-md-12">
                        <div>

                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    RTO Receive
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

                                        @if ($data['statusMismatch'] != '')
                                            <div class="alert alert-danger"><strong>{!! 'AWB number current status Mismatch:' !!}
                                                    {!! strtoupper($data['statusMismatch']) !!} </strong></div>
                                        @endif

                                        @if ($data['receviedByHub'] != '')
                                            <div class="alert alert-success"><strong>{!! 'AWB number is Received By Hub:' !!}
                                                    {!! strtoupper($data['receviedByHub']) !!} </strong></div>
                                        @endif

                                    @endif

                                    <form class="form-horizontal" role="form" method="POST" action="/rto-bagging">
                                        {{ csrf_field() }}
                                        <div class="form-group">
                                            <label class="col-md-4 control-label" for="exampleInputEmail1">Enter AWB Numbers </label>
                                            <div class="col-md-6">
                                                <textarea name="awb_no" rows="2" cols="20" class="form-control"
                                                    style="height:200px;width:550px;"
                                                    placeholder="Example&#10;TEST00001&#10;TEST00002&#10;TEST00003&#10;TEST00004&#10;TEST00005&#10;TEST00006"
                                                    required>@if (isset($_POST['trackingdata'])) {{ trim($_POST['trackingdata']) }} @endif</textarea>
                                            </div>
                                            <br>
                                            <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4"
                                                style="color:Red;visibility:hidden;">Enter Selected Tracking Option</span>
                                        </div>

                                        <div class="form-group">
                                            <div class="col-md-6 col-md-offset-7">
                                                <button type="submit" id="submit"
                                                    class="btn btn-sm btn-primary btn-create">Submit</button>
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

    </script>
@endsection
