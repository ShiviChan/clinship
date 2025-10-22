@extends('layouts.app')
@section('content')
    <div class="container-fluid" style="margin-top:110px;">

        <div class="panel panel-primary" style="margin-top: 140px">
            <div class="panel-heading">
                <h3 class="panel-title" style="padding:12px 0px;font-size:25px;">
                    @if ($type == 'bulk')
                        <strong>Upload Bulk Orders</strong>
                    @else
                        <strong>Update Weight Dimension</strong>
                    @endif
                </h3>

            </div>
            <div class="panel-body">
                @if ($message = Session::get('success'))
                    <div class="alert alert-success" role="alert">
                        {{ Session::get('success') }}
                    </div>
                @endif

                @if ($message = Session::get('error'))
                    <div class="alert alert-danger" role="alert">
                        {{ Session::get('error') }}
                    </div>
                @endif
                @if ($type == 'bulk')
                    <h3>Import Orders Excel File:</h3>
                    <form style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;"
                        class="form-prevent-multiple-submits" action="{{ URL::to('do-upload-excel') }}"
                        class="form-horizontal" method="post" enctype="multipart/form-data">
                        <input type="file" name="import_file" />
                        {{ csrf_field() }}
                        <br />
                        <button class="btn btn-primary button-prevent-multiple-submits">Import CSV or Excel File</button>
                    </form>
                    <br />
                @else
                    <h3>Import Weight Dimension Update Excel File:</h3>
                    <form style="border: 4px solid #a1a1a1;margin-top: 15px;padding: 20px;"
                        class="form-prevent-multiple-submits" action="{{ URL::to('do-upload-excel-weight-dimension') }}"
                        class="form-horizontal" method="post" enctype="multipart/form-data">
                        <input type="file" name="import_file" />
                        {{ csrf_field() }}
                        <br />
                        <button class="btn btn-primary button-prevent-multiple-submits">Import CSV or Excel File</button>
                    </form>
                    <br />
                @endif
            </div>
        </div>
    </div>

    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection
