@extends('layouts.app')

@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <div class="container-fluid" style="margin-top:110px;">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">

                <div class="row">
                    <div class="col-md-12">
                        <div>

                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    Order Bulk Delete
                                </div>
                                <div class="panel-body">

                                    @if (Session::has('success_message'))
                                        <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                    @endif

                                    @if (Session::has('error_message'))
                                        <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
                                    @endif

                                    <form class="form-horizontal" role="form" method="POST" action="do-bulk-delete"
                                        onsubmit="return confirm('Are you sure you want to delete?')">
                                        {{ csrf_field() }}

                                        <div class="form-group">
                                            <label class="col-md-4 control-label" for="exampleInputEmail1">Enter AWBs To
                                                Delete</label>
                                            <div class="col-md-6">
                                                <textarea name="deletedata" rows="2" cols="20" id="ctl00_ContentPlaceHolder1_txtwaybillororderno"
                                                    class="form-control" style="height:100px;width:450px;" required>
@if (isset($_POST['deletedata']))
{{ trim($_POST['deletedata']) }}
@endif
</textarea>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <div class="col-md-6 col-md-offset-7">
                                                <input type="submit" value="Delete" class="btn btn-danger">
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
@endsection
