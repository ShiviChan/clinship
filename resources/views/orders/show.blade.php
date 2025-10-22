@extends('layouts.app')
@section('content')
    <div class="container-fluid" style="margin-top:110px;">
        <div id="page-wrapper" class="page-wrapper-cls">
            <div id="page-inner">
                <div class="row">
                    <div class="col-md-12" style="padding-left: 0;padding-right: 0;padding-top: 1%;">
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <div class="row">
                                    <div class="col-md-5">
                                        Order Current Status
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="panel-body">
                                        <table class="table table-bordered customClass">
                                            <tbody>
                                                <tr>
                                                    <td colspan="2"
                                                        style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px; text-align:center">
                                                        <strong>Sender Details</strong>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Order Upload
                                                            Date</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lbluploaddate">{{ $consignment->created_at->format('Y-M-d g:i A') }}
                                                        </span></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>AWB</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->awb }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Order ID</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->order_id }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>3PL AWB</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->delivery_partner_awb }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client Name</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->users) && $consignment->is_walk_in == 0)
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->users->name }}</span>
                                                        @else
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->sender_name }}</span>
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client Address</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->users->user_address) && $consignment->is_walk_in == 0)
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->users->user_address->address }}</span>
                                                        @else
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->sender_address }}</span>
                                                        @endif
                                                    </td>
                                                </tr>



                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client Pincode</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->users->user_address) && $consignment->is_walk_in == 0)
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->users->user_address->pincode }}</span>
                                                        @else
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->sender_pincode }}</span>
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client City</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->users->user_address) && $consignment->is_walk_in == 0)
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->users->user_address->city }}</span>
                                                        @else
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->sender_city }}</span>
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client State</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->users->user_address) && $consignment->is_walk_in == 0)
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->users->user_address->state }}</span>
                                                        @else
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->sender_state }}</span>
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client Mobile</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->users->user_address) && $consignment->is_walk_in == 0)
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->users->user_address->mobile }}</span>
                                                        @else
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->sender_mobile }}</span>
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Client Weight</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->weight }}
                                                            kg</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Dimension
                                                            (LxBxH)</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->length }}
                                                            X {{ $consignment->width }} X
                                                            {{ $consignment->height }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Volumetric
                                                            Weight</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ ($consignment->length * $consignment->width * $consignment->height) / 5000 }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Is RTO</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">
                                                            @if ($consignment->rto_initiated)
                                                                Yes
                                                            @else
                                                                No
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Is COD
                                                            Remitted</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">
                                                            @if ($consignment->cod_remittance_id != null)
                                                                Yes
                                                            @else
                                                                No
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Current
                                                            Status</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label22">{{ $consignment->current_status }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Remarks</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">{{ $consignment->remarks }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Last Update
                                                            Date</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->updated_at }}</span>
                                                    </td>
                                                </tr>

                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>
                                                <tr>
                                                    <td colspan="2"
                                                        style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px; text-align:center">
                                                        <strong>Receiver Details</strong>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Del Partner AWB</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->delivery_partner_awb }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Consignee
                                                            Name</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->consignee }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Consignee
                                                            Address</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->consignee_address }}</span>
                                                    </td>
                                                </tr>



                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Pincode</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->pincode }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>City</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->destination_city }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>State</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->state }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Consignee
                                                            Mobile</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->mobile }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Payment
                                                            Mode</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->payment_mode }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Product
                                                            Description</strong>
                                                    </td>
                                                    <td
                                                        style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;word-wrap:break-word;max-width: 350px;">
                                                        <span class="span_hover"
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->item_description }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Updated Product
                                                            Description</strong>
                                                    </td>
                                                    <td
                                                        style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;word-wrap:break-word;max-width: 350px;">
                                                        <span class="span_hover"
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->updated_item_description }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Declared Value
                                                            (Price)</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">
                                                            @if ($consignment->price)
                                                                {{ $consignment->price }} Rs /-
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>COD Amount</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->collectable_value }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Quantity</strong>
                                                    </td>
                                                    <td
                                                        style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;word-wrap:break-word;max-width: 350px;">
                                                        <span class="span_hover"
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->pcs }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Updated Weight</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">
                                                            @if ($consignment->updated_weight != null)
                                                                @if ($consignment->updated_weight && $consignment->updated_weight < 1000)
                                                                    {{ $consignment->updated_weight }} kg
                                                                @else
                                                                    {{ $consignment->updated_weight / 1000 }} kg
                                                                @endif
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Updated Dimension
                                                            (LxBxH)</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">
                                                            @if ($consignment->updated_length != null && $consignment->updated_width != null && $consignment->updated_height != null)
                                                                {{ $consignment->updated_length }} X
                                                                {{ $consignment->updated_width }} X
                                                                {{ $consignment->updated_height }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Updated Volumetric
                                                            Weight</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;"> <span
                                                            id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ ($consignment->updated_length * $consignment->updated_width * $consignment->updated_height) / 5000 }}</span>
                                                    </td>
                                                </tr>

                                            </tbody>

                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>
                                                <tr>
                                                    <td colspan="2"
                                                        style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px; text-align:center">
                                                        <strong>Pickup
                                                            Warehouse Details</strong>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Name</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                                {{ $consignment->warehouse->warehouse_name }}
                                                            </span>
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Address</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                                {{ $consignment->warehouse->warehouse_address }}
                                                            </span>
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>State</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                                {{ $consignment->warehouse->warehouse_state }}
                                                            </span>
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>City</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                                {{ $consignment->warehouse->warehouse_city }}
                                                            </span>
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Pincode</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                                {{ $consignment->warehouse->warehouse_pincode }}
                                                            </span>
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Contact</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                                {{ $consignment->warehouse->warehouse_contact }}
                                                            </span>
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Active</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        @if (isset($consignment->warehouse))
                                                            @if ($consignment->warehouse->is_active == 1)
                                                                <span
                                                                    id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">Yes</span>
                                                            @else
                                                                <span
                                                                    id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">No</span>
                                                            @endif
                                                        @else
                                                            &nbsp;
                                                        @endif
                                                    </td>
                                                </tr>
                                            </tbody>

                                        </table>
                                    </div>
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>
                                                <tr>
                                                    <td colspan="2"
                                                        style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px; text-align:center">
                                                        <strong>Pickup Address</strong>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Name</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                            @if ($consignment->pickup_location_name != null)
                                                                {{ $consignment->pickup_location_name }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Address</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                            @if ($consignment->pickup_location_address != null)
                                                                {{ $consignment->pickup_location_address }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>State</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                            @if ($consignment->pickup_location_state != null)
                                                                {{ $consignment->pickup_location_state }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>City</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                            @if ($consignment->pickup_location_city != null)
                                                                {{ $consignment->pickup_location_city }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Pincode</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                            @if ($consignment->pickup_location_pincode != null)
                                                                {{ $consignment->pickup_location_pincode }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <strong>Contact</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px; padding: 3px 8px 3px 8px;">
                                                        <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">
                                                            @if ($consignment->pickup_location_contact_number != null)
                                                                {{ $consignment->pickup_location_contact_number }}
                                                            @else
                                                                &nbsp;
                                                            @endif
                                                        </span>
                                                    </td>
                                                </tr>
                                            </tbody>

                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Order History
                            </div>
                            <div class="panel-body">
                                <div id="ctl00_ContentPlaceHolder1_pnlhistory">
                                    <div>
                                        <table class="table table-bordered" cellspacing="0" border="0"
                                            id="ctl00_ContentPlaceHolder1_GridView2"
                                            style="width:100%;border-collapse:collapse;">
                                            <tbody>
                                                <tr>
                                                    <th scope="col">S No</th>
                                                    <th scope="col">Updated On</th>
                                                    <th scope="col">Location</th>
                                                    <th scope="col">Updated By</th>
                                                    <th scope="col">Status</th>
                                                    <th scope="col">Remarks</th>
                                                </tr>
                                                <?php $count = $consignment->order_updates->count(); ?>
                                                @foreach ($consignment->order_updates->sortByDesc('created_at') as $update)
                                                    <tr>
                                                        <td style="width:30px;">
                                                            {{ $count }}
                                                        </td>
                                                        <td style="width:0px;">
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblcause4">{{ $update->created_at }}</span>
                                                        </td>
                                                        <td style="width:0px;">
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblshipmentdate">{{ $update->location }}</span>
                                                        </td>
                                                        <td style="width:0px;">
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblupdatedby">{{ $update->last_updated_by }}</span>
                                                        </td>
                                                        <td style="width:0px;">
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">{{ $update->current_status }}</span>
                                                        </td>
                                                        <td style="width:0px;">
                                                            <span
                                                                id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">{{ $update->remarks }}</span>
                                                        </td>

                                                    </tr>
                                                    <?php $count--; ?>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection
