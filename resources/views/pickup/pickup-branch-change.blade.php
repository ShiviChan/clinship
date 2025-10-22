@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>

    <div class="container-fluid">

        <div class="row" id="search-results">

            <div class="col-md-11 col-md-offset-1">

                <h4>Total Records Found : {{ $orders->total() }} </h4>
                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Pickup</h3>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">

                        @if (Session::has('success'))
                            <p class="alert alert-info">{{ Session::get('success') }}</p>
                        @endif

                        @if (Session::has('error'))
                            <p class="alert alert-danger">{{ Session::get('error') }}</p>
                        @endif
                        <form action="/seller-pickups" method="POST">
                            {{ csrf_field() }}
                            <table class="table table-striped table-bordered table-list">
                                <thead>
                                    <tr>
                                        <th><em class="fa fa-cog"></em></th>
                                        <th>AWB</th>
                                        <th>Seller Name</th>
                                        <th>Seller Pincode</th>
                                        <th>Seller Address</th>
                                        <th>Client Name</th>
                                        <th>Branch</th>
                                        <th>Current Status</th>
                                        <th>Created Date</th>
                                    </tr>
                                </thead>
                                @forelse($orders as $order)
                                    <tbody>

                                        <tr>
                                            <td align="center">
                                                <input type="checkbox" name="pickups[]" value="{{ $order->id }}">
                                            </td>
                                            <td>{{ $order->awb }}</td>
                                            <td>{{ $order->seller_name }}</td>
                                            <td>{{ $order->seller_pincode }}</td>
                                            <td style="max-width: 350px">{{ $order->seller_address }}</td>
                                            <td>{{ $order->client_name }}</td>
                                            <td>{{ $order->branch }}</td>
                                            <td>{{ $order->current_status }}</td>
                                            <td>{{ $order->created_at->format('Y-m-d g:i A') }}</td>

                                        </tr>

                                    </tbody>

                                @empty

                                    <tr>
                                        <td colspan="9" style="text-align: center"><span>Pickup Not Found</span></td>
                                    </tr>

                                @endforelse
                            </table>

                            <div class="row">
                                <div class="form-group">
                                    <label style="text-align: end" class="col-md-8 control-label"
                                        for="exampleInputEmail1">Select Branch</label>
                                    <div class="col-md-4">
                                        <select name="branch" id="ctl00_ContentPlaceHolder1_ddltype" class="form-control"
                                            style="width:450px;" required>
                                            @foreach ($branchs as $branch)
                                                <option>{{ $branch->branch }}</option>
                                            @endforeach

                                        </select>
                                    </div>
                                </div>

                            </div>
                            <div class="row">
                                <div class="col-md-11 col-md-offset-1" style="text-align: end; margin-top: 5px;">
                                    <input type="submit" onclick="clicked(event)" name="" value="Change Branch" id=""
                                        class="btn btn-danger">
                                </div>
                            </div>
                        </form>
                    </div>


                    <div class="panel-footer">
                        <div class="row">
                            <div class="col col-xs-4">Page {{ $orders->currentPage() }} of
                                {{ $orders->lastPage() }}
                            </div>
                            <div class="col col-xs-8 pull-right">
                                <ul class="pagination hidden-xs pull-right">
                                    {{ $orders->appends(request()->input())->links() }}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
        <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>


        <script>
            function clicked(e) {
                if (!confirm('Hey Master-Hub are you sure change branch of selected pickup?')) {
                    e.preventDefault();
                }
            }
        </script>


    @endsection
