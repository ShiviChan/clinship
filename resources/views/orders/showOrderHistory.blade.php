@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <div class="container-fluid">
        <div class="row" id="search-results">
            <div class="col-md-10 col-md-offset-1">

                <div class="panel panel-default panel-table">
                    <div class="panel-heading" style="padding-bottom: 20px">
                        <strong>Edit {{ $consignment->awb }} History</strong>
                        <span class="pull-right">
                            <a href="/orders/{{ $consignment->id }}/edit"><button type="button"
                                    class="btn btn-sm btn-primary btn-create">Back</button></a>

                        </span>
                    </div>
                    <div class="panel-body">
                        <div class="row">
                            @if (Session::has('success'))
                                <div class="alert alert-success"><strong>{{ Session::get('success') }}</strong></div>
                            @endif
                        </div>
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>
                                    <th>S. No.</th>
                                    <th>Location</th>
                                    <th>Last Updated By</th>
                                    <th>Current Status</th>
                                    <th>Remarks</th>
                                    <th><em class="fa fa-cog"></em></th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($consignment->order_updates as $order_update)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td>{{ $order_update->location }}</td>
                                        <td>{{ $order_update->last_updated_by }}</td>
                                        <td>{{ $order_update->current_status }}</td>
                                        <td>{{ $order_update->remarks }}</td>
                                        <td align="center">
                                            @can('isMaster')
                                                <a class="btn btn-default"
                                                    href="/edit-order-history/{{ $order_update->id }}"><em
                                                        class="fa fa-pencil"></em></a>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="10">No Order History Found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    <div class="panel-footer">
                        <div class="row">

                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
