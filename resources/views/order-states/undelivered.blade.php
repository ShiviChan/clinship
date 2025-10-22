@extends('layouts.app')
@section('content')
    <script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script
        src="{{ asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js') }}">
    </script>
    <div class="container-fluid" style="margin-top:110px;">
        <div class="col-xs-8 col-xs-offset-2">
            <div class="row">
                <p>&nbsp;</p>
                <ul class="nav nav-tabs">
                    <li role="presentation"><a href="/list-booked">Booked ({{ $booked }})</a></li>
                    <li role="presentation"><a href="/list-ready-for-pickup">Ready For Pickup
                            ({{ $readyForPickup }})</a></li>
                    <li role="presentation"><a href="/list-in-transit">In Transit ({{ $inTransit }})</a></li>
                    <li role="presentation"><a href="/list-out-for-delivery">Out For Delivery ({{ $ofd }})</a></li>
                    <li role="presentation"><a href="/list-delivered">Delivered ({{ $delivered }})</a></li>
                    <li role="presentation" class="active"><a href="#">Undelivered ({{ $undelivered->total() }})</a>
                    </li>

                </ul>

            </div>
            <div class="row">
                <p>&nbsp;</p>
            </div>
            <div class="row">
                <div class="panel panel-default panel-table">
                    <div class="panel-heading">
                        <div class="row">
                            <div class="col col-xs-6">
                                <h3 class="panel-title">Undelivered Orders</h3>
                            </div>
                            <div class="col col-xs-6 text-right">
                                <a href="/order-state-export-excel?state=Undelivered"><button type="button"
                                        class="btn btn-sm btn-primary btn-create">Export</button></a>
                            </div>
                        </div>
                    </div>
                    <div class="panel-body">
                        <table class="table table-striped table-bordered table-list">
                            <thead>
                                <tr>

                                    <th>AWB</th>
                                    <th>Client Name</th>
                                    <th>Payment Type</th>
                                    <th>Amount</th>
                                    <th>Pincode</th>
                                    <th>Last Updated BY</th>
                                    <th>Last Updated AT</th>
                                    <th>Current Status</th>
                                </tr>
                            </thead>

                            @forelse($undelivered as $consignment)
                                <tbody>
                                    <tr>

                                        <td>{{ $consignment->awb }}</td>
                                        <td>{{ $consignment->customer_name }}</td>
                                        <td>{{ $consignment->payment_mode }}</td>

                                        <td>
                                            @if (strtoupper($consignment->payment_mode) == 'COD')
                                                {{ $consignment->collectable_value }}
                                            @else
                                                {{ 0 }}
                                            @endif
                                        </td>
                                        <td>{{ $consignment->pincode }}</td>
                                        <td>{{ $consignment->last_updated_by }}</td>
                                        <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>
                                        <td>{{ $consignment->mapped_status }}</td>
                                    </tr>
                                </tbody>
                                <?php //$i = $i+1;
                                ?>
                            @empty
                                <tbody>
                                    <tr>
                                        <td colspan="10">No Orders.</td>
                                    </tr>
                                </tbody>
                            @endforelse
                        </table>

                    </div>
                    <div class="panel-footer">
                        <div class="row">
                            <div class="col col-xs-4">Page {{ $undelivered->currentPage() }} of
                                {{ $undelivered->lastPage() }}
                            </div>
                            <div class="col col-xs-8 pull-right">
                                <ul class="pagination hidden-xs pull-right">
                                    {{ $undelivered->appends(request()->input())->links() }}
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
