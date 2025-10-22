<div class="col-md-10 col-md-offset-1">
    <div class="row">
        <div class="row">
            <div class="col-md-3">
                <div class="form-group">
                    <h5 class="col-md-12 control-label">Total Records Found :
                        <strong>{{ $consignments->total() }}</strong>
                    </h5>
                </div>
            </div>
            <div class="col-md-9">
                <div class="pull-right" style="margin-right: 22px"><strong>Total Selected : </strong><span
                        id="total">0</span></div>
            </div>
        </div>
    </div>
    <div class="panel panel-default panel-table">
        <div class="panel-heading">
            <div class="row">
                <div class="col col-xs-6">
                    <h3 class="panel-title">Print Label</h3>
                </div>
                <div class="col col-xs-6">

                </div>
            </div>
        </div>
        <form method="POST" action="/do-print-label">
            {{ csrf_field() }}
            <div class="panel-body">
                <div class="col-md-1" style="text-align: end;">
                    <div class="form-group">
                        <button type="submit"
                            class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Print
                            Label</button>
                    </div>
                </div>
                <table class="table table-striped table-bordered table-list">
                    <thead>
                        <tr>
                            <th>
                                <input type="checkbox" id="checkAll" onchange="checkCount();">
                            </th>
                            <th>AWB</th>
                            <th>Delivery Partner AWB</th>
                            <th>Client Name</th>
                            <th>Delivery Partner</th>
                            <th>Destination City</th>
                            <th>Destination Pincode</th>
                            <th>Payment Type</th>
                            <th>Amount</th>
                            <th>Last Updated BY</th>
                            <th>Last Updated AT</th>
                            <th>Current Status</th>
                        </tr>
                    </thead>

                    @forelse($consignments as $consignment)
                        <tbody>
                            <tr>
                                <td align="center">

                                    <?php if($consignment->current_status == "Soft Data Upload"){ ?>

                                    <?php }else{ ?>
                                    <input type="checkbox" class='checkbox-btn' onchange="checkCount();"
                                        name="dpAssign[]" value="<?php echo $consignment->id; ?>">
                                    <?php } ?>

                                </td>
                                <td>{{ $consignment->awb }}</td>
                                <td>{{ $consignment->delivery_partner_awb }}</td>
                                <td>{{ $consignment->customer_name }}</td>
                                <td>{{ $consignment->delivery_partner }}</td>
                                <td>{{ $consignment->destination_city }}</td>
                                <td>{{ $consignment->pincode }}</td>
                                <td>{{ $consignment->payment_mode }}</td>
                                <td>
                                    @if (strtoupper($consignment->payment_mode) == 'COD')
                                        {{ $consignment->collectable_value }}
                                    @else
                                        {{ 0 }}
                                    @endif
                                </td>
                                <td>{{ $consignment->last_updated_by }}</td>
                                <td>{{ $consignment->updated_at->format('Y-m-d g:i A') }}</td>
                                <td>{{ $consignment->current_status }}</td>
                            </tr>
                        </tbody>
                        <?php //$i = $i+1;
                        ?>
                    @empty
                        <tbody>
                            <tr>
                                <td colspan="12">No Orders.</td>
                            </tr>
                        </tbody>
                    @endforelse
                </table>

            </div>
        </form>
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

<script>
    jQuery(document).ready(function($) {

        $('#checkAll').click(function() {
            $('input:checkbox').prop('checked', this.checked);
        });

    });
</script>
