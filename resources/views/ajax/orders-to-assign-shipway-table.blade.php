<div class="col-md-10 col-md-offset-1">
    <form method="POST" action="/do-assign-delivery-partner-shipway">
        {{ csrf_field() }}
        <p>&nbsp;</p>
        <div class="row">

            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="to_branch" class="col-md-5 control-label">Select Partner:</label>
                        <div class="col-md-7">
                            <select id="partner" class="form-control" name="partner" required autofocus>
                                <option value="">None</option>
                                @foreach ($couriers as $courier)
                                    <option value="{{ $courier['id'] }}">{{ $courier['name'] }}</option>
                                @endforeach
                            </select>

                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group">
                        <label for="warehouse" class="col-md-5 control-label">Select Warehouse:</label>
                        <div class="col-md-7">
                            <select id="warehouse" class="form-control" name="warehouse" required autofocus>
                                <option value="">None</option>
                                @foreach ($warehouses as $warehouse)
                                    <option value="{{ trim($warehouse->id) }}"
                                        @if (isset($_POST['warehouse']) && $_POST['warehouse'] == '{{ ucwords($warehouse->warehouse_name) }}') selected @endif>
                                        {{ ucwords($warehouse->warehouse_name) }}</option>
                                @endforeach
                                @foreach ($warehouses2 as $val)
                                    <option value="{{ trim($val['warehouse_id']) }}"
                                        @if (isset($_POST['warehouse']) && $_POST['warehouse'] == ucwords(trim($val['title']))) selected @endif>
                                        {{ ucwords(trim($val['title'])) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                </div>
                <div class="col-md-1" style="text-align: end;">
                    <div class="form-group">
                        <button type="submit"
                            class="btn btn-sm btn-primary btn-create button-prevent-multiple-submits">Assign</button>
                    </div>
                </div>

            </div>
            <br>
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
                            id="total2">0</span></div>
                </div>
            </div>


        </div>

        <div class="panel panel-default panel-table">
            <div class="panel-heading">
                <div class="row">
                    <div class="col col-xs-6">
                        <h3 class="panel-title">Orders</h3>
                    </div>
                </div>
            </div>
            <div class="panel-body">
                <table class="table table-striped table-bordered table-list">
                    <thead>
                        <tr>
                            <th>
                                @if ($consignments->contains('current_status', 'Soft Data Upload'))
                                    <em class="fa fa-cog" style="padding-right: 0px; padding-left: 0px;"></em><input
                                        type="checkbox" onchange="checkCount();" id="checkAll2">
                                @else
                                    <em class="fa fa-cog"></em>
                                @endif
                            </th>
                            <th>AWB</th>
                            <th>Client Name</th>
                            <th>Weight</th>
                            <th>Courier Name</th>
                            <th>Destination City</th>
                            <th>Destination Pincode</th>
                            <th>Payment Type</th>
                            <th>Declared Amount</th>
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
                                    <input type="checkbox" class='checkbox-btn-2' onchange="checkCount();"
                                        name="dpAssign[]" value="<?php echo $consignment->id; ?>">
                                    <?php } ?>
                                </td>
                                <td>{{ $consignment->awb }}</td>
                                <td>{{ $consignment->customer_name }}</td>
                                <td>{{ $consignment->weight }}</td>
                                <td>{{ $consignment->pickup_location_pincode }}</td>
                                <td>{{ $consignment->destination_city }}</td>
                                <td>{{ $consignment->pincode }}</td>
                                <td>{{ $consignment->payment_mode }}</td>
                                <td>{{ $consignment->price }}</td>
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
    </form>
</div>
<script>
    function checkCount(elm) {
        var checkboxes = document.getElementsByClassName("checkbox-btn-2");
        var selected = [];
        for (var i = 0; i < checkboxes.length; ++i) {
            if (checkboxes[i].checked) {
                selected.push(checkboxes[i].value);
            }
        }
        document.getElementById("total2").innerHTML = selected.length;
    }

    jQuery(document).ready(function($) {
        $('#checkAll2').click(function() {
            $('input:checkbox').prop('checked', this.checked);
        });
    });
</script>
