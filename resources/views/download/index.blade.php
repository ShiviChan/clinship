@extends('layouts.app')
@section('content')
<style>
    div.gallery {
        margin: 5px;
        border: 1px solid #ccc;
        float: left;
        width: 180px;
    }

    div.gallery:hover {
        border: 1px solid #777;
    }

    div.gallery img {
        width: 100%;
        height: auto;
    }

    div.desc {
        padding: 15px;
        text-align: center;
    }
</style>
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<div class="container-fluid">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">
            <div class="row">
                <div class="col-md-12">
                    <div>

                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Download Image From Url
                            </div>
                            <div class="panel-body">

                                @if (Session::has('success_message'))
                                <div class="alert alert-success"><em> {!! session('success_message') !!}</em></div>
                                @endif

                                @if (Session::has('error_message'))
                                <div class="alert alert-danger"><em> {!! session('error_message') !!}</em></div>
                                @endif

                                <form class="form-horizontal" role="form" method="POST" action="tracking/consignment">
                                    {{ csrf_field() }}
                                    <div class="form-group">
                                        <label class="col-md-4 control-label" for="exampleInputEmail1">Enter Url Here</label>
                                        <div class="col-md-6">
                                            <textarea name="trackingdata" rows="4" cols="50" id="ctl00_ContentPlaceHolder1_txtwaybillororderno" class="form-control" style="height:150px;width:850px;" required>@if(isset($_POST['trackingdata'])){{trim($_POST['trackingdata'])}}@endif</textarea>
                                        </div>
                                        <br>
                                        <span id="ctl00_ContentPlaceHolder1_RequiredFieldValidator4" style="color:Red;visibility:hidden;">Enter Url Here</span>
                                    </div>
                                    <div class="form-group">
                                        <div class="col-md-6 col-md-offset-4">
                                            <input type="submit" formaction="downloads" name="" value="Show Image" id="" class="btn btn-info">
                                            &nbsp;&nbsp;&nbsp;&nbsp;
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>

                        <div class="row">

                            <div class="container-fluid">
                                <div id="page-wrapper" class="page-wrapper-cls">
                                    <div id="page-inner">
                                        <div class="row">
                                            <div class="col-md-12">
                                                @if (!empty($items))
                                                @forelse ($items as $item)
                                                <div class="gallery" style="width: 180px; height: 180px;">
                                                    <a href="{{$item}}" download="w3logo">
                                                        <img src="{{$item}}" alt="Invalid Url" width="180" height="180" style="width: 180px; height: 180px;">
                                                    </a>
                                                </div>
                                                @empty
                                                @endforelse
                                                @endif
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

    </div>
</div>

@endsection