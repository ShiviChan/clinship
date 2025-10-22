@extends('layouts.app')

@section('content')
    <script>
        function getComboA(selectObject) {
            var value = selectObject.value;
            if (value == 'Delivered') {

                //Show
                document.getElementById('delivered-div').style.display = 'block';

                //Hide
                document.getElementById('undelivered-div').style.display = 'none';
                document.getElementById('lost-div').style.display = 'none';

                //Active
                document.getElementById("remarks-delivered").disabled = false;
                document.getElementById("delivered_date_time").disabled = false;

                //Inactive
                document.getElementById("remarks-undelivered").disabled = true;
                document.getElementById("remarks-lost").disabled = true;
                document.getElementById("current-remarks").disabled = true;

            } else if (value == 'Undelivered') {

                //Show
                document.getElementById('undelivered-div').style.display = 'block';

                //Hide
                document.getElementById('delivered-div').style.display = 'none';
                document.getElementById('lost-div').style.display = 'none';

                //Active
                document.getElementById("remarks-undelivered").disabled = false;

                //Inactive
                document.getElementById("remarks-delivered").disabled = true;
                document.getElementById("delivered_date_time").disabled = true;
                document.getElementById("remarks-lost").disabled = true;
                document.getElementById("current-remarks").disabled = true;
            } else {

                //Show
                document.getElementById('lost-div').style.display = 'block';

                //Hide
                document.getElementById('delivered-div').style.display = 'none';
                document.getElementById('undelivered-div').style.display = 'none';

                //Active
                document.getElementById("remarks-lost").disabled = false;

                //Inactive
                document.getElementById("remarks-delivered").disabled = true;
                document.getElementById("delivered_date_time").disabled = true;
                document.getElementById("remarks-undelivered").disabled = true;
                document.getElementById("current-remarks").disabled = true;
            }
        }
    </script>
    <div class="container" style="margin-top:110px;">
        <div class="row">
            <div class="col-md-8 col-md-offset-2">
                <div class="panel panel-default">
                    <div class="panel-heading" style="padding-bottom: 20px">
                        <strong>Edir Order</strong>
                        @can('isMaster')
                            <span class="pull-right">
                                <a href="/show-order-history/{{ $consignment->id }}"><button type="button"
                                        class="btn btn-sm btn-primary btn-create">Edit History</button></a>

                            </span>
                        @endcan
                    </div>
                    <div class="panel-body">
                        <form class="form-horizontal" role="form" method="POST" action="/orders/{{ $consignment->id }}">
                            {{ csrf_field() }}
                            {{ method_field('PUT') }}

                            <div class="form-group{{ $errors->has('awb') ? ' has-error' : '' }}">
                                <label for="awb" class="col-md-4 control-label">AWB</label>

                                <div class="col-md-6">
                                    <input id="awb" type="text" class="form-control" name="awb"
                                        value="{{ $consignment->awb }}" autofocus>

                                    @if ($errors->has('awb'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('awb') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('delivery_partner_awb') ? ' has-error' : '' }}">
                                <label for="awb" class="col-md-4 control-label">Delivery Partner AWB</label>

                                <div class="col-md-6">
                                    <input id="delivery_partner_awb" type="text" class="form-control"
                                        name="delivery_partner_awb" value="{{ $consignment->delivery_partner_awb }}"
                                        autofocus>

                                    @if ($errors->has('delivery_partner_awb'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('delivery_partner_awb') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('order_id') ? ' has-error' : '' }}">
                                <label for="order_id" class="col-md-4 control-label">Order ID</label>

                                <div class="col-md-6">
                                    <input id="order_id" type="text" class="form-control" name="order_id"
                                        value="{{ $consignment->order_id }}" autofocus>

                                    @if ($errors->has('order_id'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('order_id') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('customer_name') ? ' has-error' : '' }}">
                                <label for="customer_name" class="col-md-4 control-label">Customer Name</label>

                                <div class="col-md-6">
                                    <input id="customer_name" type="text" class="form-control" name="customer_name"
                                        value="{{ $consignment->customer_name }}" autofocus>

                                    @if ($errors->has('customer_name'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('customer_name') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('collectable_value') ? ' has-error' : '' }}">
                                <label for="collectable_value" class="col-md-4 control-label">Collectable Value</label>

                                <div class="col-md-6">
                                    <input id="collectable_value" type="number" class="form-control"
                                        name="collectable_value" value="{{ $consignment->collectable_value }}" autofocus>

                                    @if ($errors->has('collectable_value'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('collectable_value') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('item_description') ? ' has-error' : '' }}">
                                <label for="item_description" class="col-md-4 control-label">Item Description</label>

                                <div class="col-md-6">
                                    <textarea class="form-control" name="item_description" autofocus>{{ $consignment->item_description }}</textarea>

                                    @if ($errors->has('item_description'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('item_description') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('consignee') ? ' has-error' : '' }}">
                                <label for="consignee" class="col-md-4 control-label">Consignee</label>

                                <div class="col-md-6">
                                    <textarea class="form-control" name="consignee" autofocus>{{ $consignment->consignee }}</textarea>

                                    @if ($errors->has('consignee'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('consignee') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('consignee_address') ? ' has-error' : '' }}">
                                <label for="consignee_address" class="col-md-4 control-label">Consignee Address</label>

                                <div class="col-md-6">
                                    <textarea class="form-control" name="consignee_address" autofocus>{{ $consignment->consignee_address }}</textarea>

                                    @if ($errors->has('consignee_address'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('consignee_address') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('destination_city') ? ' has-error' : '' }}">
                                <label for="destination_city" class="col-md-4 control-label">Destination City</label>

                                <div class="col-md-6">
                                    <input id="destination_city" type="text" class="form-control" name="destination_city"
                                        value="{{ $consignment->destination_city }}" autofocus>

                                    @if ($errors->has('destination_city'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('destination_city') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('pincode') ? ' has-error' : '' }}">
                                <label for="pincode" class="col-md-4 control-label">Pincode</label>

                                <div class="col-md-6">
                                    <input id="pincode" type="text" class="form-control" name="pincode"
                                        value="{{ $consignment->pincode }}" autofocus>

                                    @if ($errors->has('pincode'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('pincode') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('state') ? ' has-error' : '' }}">
                                <label for="state" class="col-md-4 control-label">State</label>

                                <div class="col-md-6">
                                    <input id="state" type="text" class="form-control" name="state"
                                        value="{{ $consignment->state }}" autofocus>

                                    @if ($errors->has('state'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('state') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('mobile') ? ' has-error' : '' }}">
                                <label for="mobile" class="col-md-4 control-label">Mobile</label>

                                <div class="col-md-6">
                                    <input id="mobile" type="text" class="form-control" name="mobile"
                                        value="{{ $consignment->mobile }}" autofocus>

                                    @if ($errors->has('mobile'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('mobile') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!--
                                                                                            <div class="form-group{{ $errors->has('current_status') ? ' has-error' : '' }}">
                                                                                                <label for="current_status" class="col-md-4 control-label">Current Status</label>

                                                                                                <div class="col-md-6">
                                                                                                    <input id="current_status" type="text" class="form-control" name="current_status" value="{{ $consignment->current_status }}"  autofocus>

                                                                                                    @if ($errors->has('current_status'))
    <span class="help-block">
                                                                                                            <strong>{{ $errors->first('current_status') }}</strong>
                                                                                                        </span>
    @endif
                                                                                                </div>
                                                                                            </div>
                                                                                            -->
                            <div class="form-group{{ $errors->has('remarks') ? ' has-error' : '' }}">
                                <label for="remarks" class="col-md-4 control-label">Remarks</label>

                                <div class="col-md-6">
                                    <input id="current-remarks" type="text" class="form-control" name="remarks"
                                        value="{{ $consignment->remarks }}" autofocus>

                                    @if ($errors->has('remarks'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('remarks') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <!--
                                                                                            <div class="form-group{{ $errors->has('prev_status') ? ' has-error' : '' }}">
                                                                                                <label for="prev_status" class="col-md-4 control-label">Previous Status</label>

                                                                                                <div class="col-md-6">
                                                                                                    <input id="prev_status" type="text" class="form-control" name="prev_status" value="{{ $consignment->prev_status }}"  autofocus>

                                                                                                    @if ($errors->has('prev_status'))
    <span class="help-block">
                                                                                                            <strong>{{ $errors->first('prev_status') }}</strong>
                                                                                                        </span>
    @endif
                                                                                                </div>
                                                                                            </div>
                                                                                            -->



                            <div class="form-group{{ $errors->has('last_updated_on') ? ' has-error' : '' }}">
                                <label for="last_updated_on" class="col-md-4 control-label">Last Updated_On</label>

                                <div class="col-md-6">
                                    <input id="last_updated_on" type="text" class="form-control"
                                        name="last_updated_on" value="{{ $consignment->last_updated_on }}" autofocus>

                                    @if ($errors->has('last_updated_on'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('last_updated_on') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('last_updated_by') ? ' has-error' : '' }}">
                                <label for="last_updated_by" class="col-md-4 control-label">Last Updated_By</label>

                                <div class="col-md-6">
                                    <input id="last_updated_by" type="text" class="form-control"
                                        name="last_updated_by" value="{{ $consignment->last_updated_by }}" autofocus>

                                    @if ($errors->has('last_updated_by'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('last_updated_by') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('weight') ? ' has-error' : '' }}">
                                <label for="weight" class="col-md-4 control-label">Weight (in grams)</label>

                                <div class="col-md-6">
                                    <input id="weight" type="text" class="form-control" name="weight"
                                        value="{{ $consignment->weight }}" autofocus>

                                    @if ($errors->has('weight'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('weight') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('pcs') ? ' has-error' : '' }}">
                                <label for="pcs" class="col-md-4 control-label">Quantity</label>

                                <div class="col-md-6">
                                    <input id="pcs" type="text" class="form-control" name="pcs"
                                        value="{{ $consignment->pcs }}" autofocus>

                                    @if ($errors->has('pcs'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('pcs') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>


                            <div class="form-group{{ $errors->has('price') ? ' has-error' : '' }}">
                                <label for="price" class="col-md-4 control-label">Price (in Rs)</label>

                                <div class="col-md-6">
                                    <input id="price" type="text" class="form-control" name="price"
                                        value="{{ $consignment->price }}" autofocus>

                                    @if ($errors->has('price'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('price') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('length') ? ' has-error' : '' }}">
                                <label for="length" class="col-md-4 control-label">Length (in CMs)</label>

                                <div class="col-md-6">
                                    <input id="length" type="text" class="form-control" name="length"
                                        value="{{ $consignment->length }}" autofocus>

                                    @if ($errors->has('length'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('length') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('width') ? ' has-error' : '' }}">
                                <label for="width" class="col-md-4 control-label">Width (in CMs)</label>

                                <div class="col-md-6">
                                    <input id="width" type="text" class="form-control" name="width"
                                        value="{{ $consignment->width }}" autofocus>

                                    @if ($errors->has('width'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('width') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('height') ? ' has-error' : '' }}">
                                <label for="height" class="col-md-4 control-label">Height (in CMs)</label>

                                <div class="col-md-6">
                                    <input id="height" type="text" class="form-control" name="height"
                                        value="{{ $consignment->height }}" autofocus>

                                    @if ($errors->has('height'))
                                        <span class="help-block">
                                            <strong>{{ $errors->first('height') }}</strong>
                                        </span>
                                    @endif
                                </div>
                            </div>

                            <div class="form-group{{ $errors->has('payment_mode') ? ' has-error' : '' }}">
                                <label for="payment_mode" class="col-md-4 control-label">Payment Mode</label>

                                <div class="col-md-6">
                                    <select class="form-control" name="payment_mode" autofocus>
                                        @if ($consignment->payment_mode == 'Prepaid')
                                            <option value="Prepaid" selected>Prepaid</option>
                                            <option value="COD">COD</option>
                                            <option value="Reverse">Reverse</option>
                                        @elseif(strtolower(trim($consignment->payment_mode)) == 'cod')
                                            <option value="Prepaid">Prepaid</option>
                                            <option value="COD" selected>COD</option>
                                            <option value="Reverse">Reverse</option>
                                        @else
                                            <option value="Prepaid">Prepaid</option>
                                            <option value="COD">COD</option>
                                            <option value="Reverse" selected>Reverse</option>
                                        @endif
                                    </select>
                                </div>
                            </div>


                            @if (Auth::user()->username == 'subhrajyoti-hub' || Auth::user()->username == 'aman-hub')
                                <div class="form-group{{ $errors->has('current_status') ? ' has-error' : '' }}">
                                    <label for="current_status" class="col-md-4 control-label">Current Status</label>

                                    <div class="col-md-6">

                                        <select id="current_status" class="form-control" name="current_status"
                                            onchange="getComboA(this)" autofocus>
                                            @if ($consignment->current_status == 'Delivered')
                                                <option value="Delivered" selected>Delivered</option>
                                                <option value="Undelivered">Undelivered</option>
                                                <option value="Lost">Lost</option>
                                            @elseif($consignment->current_status == 'Undelivered')
                                                <option value="Delivered">Delivered</option>
                                                <option value="Undelivered" selected>Undelivered</option>
                                                <option value="Lost">Lost</option>
                                            @else
                                                <option value="Delivered">Delivered</option>
                                                <option value="Undelivered">Undelivered</option>
                                                <option value="Lost" selected>Lost</option>
                                            @endif
                                        </select>

                                        @if ($errors->has('current_status'))
                                            <span class="help-block">
                                                <strong>{{ $errors->first('current_status') }}</strong>
                                            </span>
                                        @endif
                                    </div>
                                </div>
                                <div id="delivered-div" style="display: none;">
                                    <div class="form-group">
                                        <label for="remarks" class="col-md-4 control-label">Remarks:</label>
                                        <div class="col-md-6">
                                            <select id="remarks-delivered" class="form-control" name="remarks"
                                                value="{{ old('remarks') }}" required="required" autofocus
                                                disabled="disabled">

                                                <option value="">Please Select Delivery Remarks</option>
                                                <option value="Delivered to the owner" title="">Delivered to the
                                                    owner</option>
                                                <option value="Delivered to the authorized" title="">Delivered to
                                                    the authorized</option>

                                            </select>
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="delivered-date-time-delivered"
                                            class="col-md-4 control-label">Delivered Date Time:</label>
                                        <div class="col-md-6">
                                            <input id="delivered_date_time" class="form-control" type="text"
                                                name="delivered_date_time" placeholder="yyyy-mm-dd" disabled="disabled">
                                        </div>
                                    </div>
                                </div>

                                <div id="undelivered-div" style="display: none;">
                                    <div class="form-group">
                                        <label for="remarks" class="col-md-4 control-label">Remarks:</label>
                                        <div class="col-md-6">
                                            <select id="remarks-undelivered" class="form-control" name="remarks"
                                                value="{{ old('remarks') }}" required="required" autofocus
                                                disabled="disabled">

                                                <option value="">Please Select Undelivery Remarks</option>
                                                <option value="COD Not Ready" title="">COD Not Ready</option>
                                                <option value="House Locked" title="">House Locked</option>
                                                <!--<option value="Customer Out Of Station" title="" >Customer Out Of Station</option>-->
                                                <option value="Customer Asking For Future Delivery" title="">
                                                    Customer Asking For Future Delivery</option>
                                                <option value="Out Of Delivery Area" title="">Out Of Delivery Area
                                                </option>
                                                <option value="Misroute" title="">Misroute</option>
                                                <option value="Address Not Located And Customer Not Contactable"
                                                    title="">Address Not Located And Customer Not Contactable
                                                </option>
                                                <option
                                                    value="Customer Forcibly Open The Shipment And Refused To Accept The Delivery"
                                                    title="">Customer Forcibly Open The Shipment And Refused To
                                                    Accept The Delivery</option>
                                                <!--<option value="Vehicle Breakdown, Could Not Attempt" title="" >Vehicle Breakdown, Could Not Attempt</option>-->
                                                <option value="Order Cancelled By Customer" title="">Order Cancelled
                                                    By Customer</option>
                                                <option value="Vehicle Breakdown Could Not Attempt" title="">Vehicle
                                                    Breakdown Could Not Attempt</option>
                                                <option value="COD Amount Mismatch" title="">COD Amount Mismatch
                                                </option>
                                                <option value="Address Pincode Mismatch" title="">Address Pincode
                                                    Mismatch</option>
                                                <option value="Shipment Lost" title="">Shipment Lost</option>
                                                <option value="Incomplete Address" title="">Incomplete Address
                                                </option>
                                                <option value="Customer Not Contactable" title="">Customer Not
                                                    Contactable</option>

                                            </select>
                                        </div>
                                    </div>

                                </div>

                                <div id="lost-div" style="display: none;">
                                    <div class="form-group">
                                        <label for="remarks" class="col-md-4 control-label">Remarks:</label>
                                        <div class="col-md-6">
                                            <select id="remarks-lost" class="form-control" name="remarks"
                                                value="{{ old('remarks') }}" required="required" autofocus
                                                disabled="disabled">
                                                <option value="">Please Select Lost Remarks</option>
                                                <option value="Lost By Rider" title="">Lost By Rider</option>
                                                <option value="Lost By Co-Loader" title="">Lost By Co-Loader
                                                </option>
                                                <option value="Lost By Co-Loader" title="">Lost By Co-Loader
                                                </option>
                                                <option value="Lost In Intransit By Hub" title="">Lost In Intransit
                                                    By Hub</option>
                                                <option value="Lost In Intransit By Branch" title="">Lost In
                                                    Intransit By Branch</option>
                                            </select>
                                        </div>
                                    </div>

                                </div>
                            @endif

                            <div class="form-group">
                                <div class="col-md-6 col-md-offset-4">
                                    <button type="submit" class="btn btn-primary">
                                        Submit
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
    <script
        src="https://cdnjs.cloudflare.com/ajax/libs/jquery-ui-timepicker-addon/1.6.3/i18n/jquery-ui-timepicker-addon-i18n.js">
    </script>
    <script src="https://cdn.jsdelivr.net/jquery.ui.timepicker.addon/1.4.5/jquery-ui-timepicker-addon.min.js"></script>

    <script>
        $.noConflict(); //Not to conflict with other scripts
        jQuery(document).ready(function($) {



            var getUrlParameter = function getUrlParameter(sParam) {
                var sPageURL = decodeURIComponent(window.location.search.substring(1)),
                    sURLVariables = sPageURL.split('&'),
                    sParameterName,
                    i;

                for (i = 0; i < sURLVariables.length; i++) {
                    sParameterName = sURLVariables[i].split('=');

                    if (sParameterName[0] === sParam) {
                        return sParameterName[1] === undefined ? true : sParameterName[1];
                    }
                }
            };


            if (getUrlParameter('delivered_date_time')) {
                var date_from = getUrlParameter('delivered_date_time');

            } else {
                var delivered_date_time = new Date();
            }
            $("#delivered_date_time").datetimepicker({
                changeMonth: true,
                changeYear: true,
                dateFormat: 'yy-mm-dd',
                defaultDate: new Date(),
            }).datepicker("setDate", date_from);

        });
    </script>
@endsection
