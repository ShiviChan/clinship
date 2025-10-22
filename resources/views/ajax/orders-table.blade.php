        <div class="row">
            <h4>Toatal Records Found : {{ $consignments->total() }} </h4>
            <div class="panel panel-default panel-table">
                <div class="panel-heading">
                    <div class="row">
                        <div class="col col-xs-6">
                            <h3 class="panel-title">Orders</h3>
                        </div>
                        <div class="col col-xs-6 text-right">
                            {{-- <a href="/3pl-dashboard"><button type="button" class="btn btn-sm btn-primary btn-create">Back
                                    to Dashboard</button></a> --}}
                            @if (Auth::user()->username == 'Dwarka-Hub')
                                <a href="/bulk-delete" target="_blank"><button type="button"
                                        class="btn btn-sm btn-danger btn-create">Bulk Delete</button></a>
                            @endif
                            <a href="/orders/create"><button type="button"
                                    class="btn btn-sm btn-primary btn-create">Add New Order</button></a>
                            <a href="/create-walkin-order"><button type="button"
                                    class="btn btn-sm btn-primary btn-create">Add New Walk-In</button></a>
                            <a
                                href="/orders/exportExcel?date_from=<?php if (isset($_GET['date_from'])) {
                                    echo $_GET['date_from'];
                                } ?>&date_to=<?php if (isset($_GET['date_to'])) {
                                    echo $_GET['date_to'];
                                } ?>&customer_name={{ app('request')->input('customer_name') ? implode(',', app('request')->input('customer_name')) : '' }}&current_status={{ app('request')->input('current_status') ? implode(',', app('request')->input('current_status')) : '' }}&del_partner={{ app('request')->input('del_partner') ? implode(',', app('request')->input('del_partner')) : '' }}"><button
                                    type="button" class="btn btn-sm btn-primary btn-create">Export</button></a>
                        </div>

                    </div>
                </div>
                <div class="panel-body">
                    <table class="table table-striped table-bordered table-list">
                        <thead>
                            <tr>
                                <th><em class="fa fa-cog"></em></th>
                                <!--<th class="hidden-xs">ID</th>-->
                                <th>3PL AWB</th>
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

                        <!--<?php $action = false;
                        $rto_count = 0;
                        $i = 0; ?>-->

                        @forelse($consignments as $consignment)
                            <!--

                      <?php if (empty($consignment->rto_reason)) {
                          $action = true;
                      } else {
                          $rto_count = $rto_count + 1;
                      } ?>

                      -->

                            <tbody>

                                <tr>

                                    <td align="center" style="width: 150px">
                                        <div class="row">
                                            <div class="col-xs-6 col-md-3 col-md-offset-1"><a target="_blank"
                                                    class="btn btn-default" href="/orders/{{ $consignment->id }}"><em
                                                        class="fa fa-eye"></em></a></div>
                                            @if (Auth::user()->username == 'Dwarka-Hub')
                                                <div class="col-xs-6 col-md-3"><a target="_blank"
                                                        class="btn btn-default"
                                                        href="/orders/{{ $consignment->id }}/edit"><em
                                                            class="fa fa-pencil"></em></a></div>
                                            @endif
                                            <div class="col-xs-6 col-md-3">
                                                @if ($consignment->is_walk_in == 1)
                                                    <form action="/do-print-walkin-receipt" method="POST">
                                                        {{ csrf_field() }}
                                                        <input type="hidden" name="conId"
                                                            value="{{ $consignment->id }}"> <button type="submit"
                                                            class="btn btn-default"><em
                                                                class="fa fa-print"></em></button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>

                                    </td>
                                    <td>{{ $consignment->delivery_partner_awb }}</td>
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
                                    <td>{{ $consignment->current_status }}</td>
                                </tr>
                            </tbody>
                            <?php $i = $i + 1; ?>
                        @empty
                            <tbody>
                                <tr>
                                    <td colspan="10">No Orders.</td>
                                </tr>
                            </tbody>
                        @endforelse
                    </table>
                    <!--<?php echo 'RTO Found : ' . $rto_count; ?>-->
                </div>

                <div class="panel-footer">



                    <div class="row">



                        <div class="col col-xs-4">Page {{ $consignments->currentPage() }} of
                            {{ $consignments->lastPage() }}

                        </div>

                        <div class="col col-xs-8 pull-right">

                            <ul class="pagination hidden-xs pull-right">



                                {{ $consignments->appends(request()->input())->links() }}



                            </ul>



                        </div>

                    </div>

                </div>

            </div>

        </div>
