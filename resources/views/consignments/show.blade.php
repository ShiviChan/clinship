@extends('layouts.app')
@section('content')
<div class="container-fluid" style="margin-top:110px;">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">
            <div class="row">
                <div class="col-md-12" style="padding-left: 5%;padding-right: 5%;padding-top: 1%;">
                    <div>
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <div class="row">
                                    <div class="col-md-5">
                                        Shipment Current Status
                                    </div>
                                    <div class="pull-right" style="margin-right: 10px;">
                                        @if (!$ndrs->isEmpty())
                                        <button type="button" class="btn btn-warning" data-toggle="collapse" data-target="#ndr">See NDR</button>
                                        @endif
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-4">
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Shipment Upload
                                                            Date</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lbluploaddate">{{ $consignment->created_at->format('Y-M-d g:i A') }}
                                                        </span></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;">
                                                        <strong>AirWaybillnumber</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->awb }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Current
                                                            Status</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label22">{{ $consignment->current_status }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Consignee
                                                            Name</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->consignee }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Consignee
                                                            Mobile</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->mobile }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Consignee
                                                            Address</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->consignee_address }}</span>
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
                                                    <td style="width:40%;font-size: 14px;"> <strong>Product
                                                            Description</strong></td>
                                                    <td style="width:60%;font-size: 14px;word-wrap:break-word;max-width: 350px;"> <span class="span_hover" id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->item_description }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Payment
                                                            Mode</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->payment_mode }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>COD Amount</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->collectable_value }}</span>
                                                    </td>
                                                </tr>

                                                @if ($consignment->drs)
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Delivery
                                                            Boy</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->drs->delivery_boy }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Delivery Boy
                                                            Mobile</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->drs->mobile }}</span>
                                                    </td>
                                                </tr>
                                                @else
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Delivery
                                                            Boy</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">No
                                                            delivery boy</span></td>
                                                </tr>
                                                @endif
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Last Update
                                                            Date</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->updated_at }}</span>
                                                    </td>
                                                </tr>
                                                @if ($consignment->rto_date != null && $consignment->rto_date != '')
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Rto Initiated At</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->rto_date }}</span>
                                                    </td>
                                                </tr>
                                                @endif
                                            </tbody>

                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Pincode</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->pincode }}</span>
                                                    </td>
                                                </tr>
                                                
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Branch</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label19">{{ $consignment->branch }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Remarks</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">{{ $consignment->remarks }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Weight</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">@if ($consignment->weight && $consignment->weight < 1000) {{ $consignment->weight }} kg @else {{ $consignment->weight / 1000 }} kg @endif</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Price</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">@if ($consignment->price) {{ $consignment->price }} Rs /- @endif</span>
                                                    </td>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>SMS Response -
                                                            OFD</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">@if ($consignment->message_ofd_response) {{ $consignment->message_ofd_response }} @endif</span>
                                                    </td>

                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Transport Type</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label1">@if ($consignment->transport_type) {{ $consignment->transport_type }} @endif</span>
                                                    </td>

                                                </tr>
                                            </tbody>

                                        </table>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="panel panel-default collapse" id="ndr">
                            <div class="panel-heading" style="background: #4f4d46; color: #fff;">
                                NDR History
                            </div>
                            <div class="panel-body">
                                <div id="ctl00_ContentPlaceHolder1_pnlhistory">
                                    <div>
                                        <table class="table table-bordered" cellspacing="0" border="0" id="ctl00_ContentPlaceHolder1_GridView2" style="width:100%;border-collapse:collapse;">
                                            <tbody>
                                                <tr>
                                                    <th scope="col">S No</th>
                                                    <th scope="col">Ndr Instruction</th>
                                                    <th scope="col">Remarks</th>
                                                    <th scope="col">Address</th>
                                                    <th scope="col">Pincode</th>
                                                    <th scope="col">Next Attempt Date</th>
                                                    <th scope="col">Customers Interaction</th>
                                                    <th scope="col">Delivery Attempts</th>
                                                    <th scope="col">Created At</th>
                                                </tr>
                                                <?php $count = $ndrs->count(); ?>
                                                @foreach ($ndrs->sortByDesc('created_at') as $ndr)
                                                <tr>
                                                    <td style="width:30px;">
                                                        {{ $count }}
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ $ndr->ndr_instruction }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ $ndr->remarks }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ $ndr->address }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ $ndr->pincode }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ Carbon\Carbon::parse($ndr->next_attempt_date)->format('Y-m-d') }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ $ndr->customers_interaction }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ $ndr->delivery_attempts }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span>{{ Carbon\Carbon::parse($ndr->created_at)->format('Y-m-d g:i A') }}</span>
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

                        <div class="panel panel-default">
                            <div class="panel-heading">
                                Shipment History
                            </div>
                            <div class="panel-body">
                                <div id="ctl00_ContentPlaceHolder1_pnlhistory">
                                    <div>
                                        <table class="table table-bordered" cellspacing="0" border="0" id="ctl00_ContentPlaceHolder1_GridView2" style="width:100%;border-collapse:collapse;">
                                            <tbody>
                                                <tr>
                                                    <th scope="col">S No</th>
                                                    <th scope="col">Updated On</th>
                                                    <th scope="col">Location</th>
                                                    <th scope="col">Updated By</th>
                                                    <th scope="col">Status</th>
                                                    <th scope="col">Remarks</th>
                                                    <th scope="col">Bag Code</th>
                                                    <th scope="col">DRSCode</th>
                                                    <th scope="col">FE Name</th>
                                                </tr>
                                                <?php $count = $consignment->consignment_updates->count(); ?>
                                                @foreach ($consignment->consignment_updates->sortByDesc('created_at') as $update)
                                                <tr>
                                                    <td style="width:30px;">
                                                        {{ $count }}
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblcause4">{{ $update->created_at->format('Y-m-d g:i A') }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblshipmentdate">{{ $update->location }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblupdatedby">{{ $update->last_updated_by }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">{{ $update->current_status }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">{{ $update->remarks }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">{{ $update->bag_code }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblshipmentdate">{{ $update->drs_code }}</span>
                                                    </td>
                                                    <td style="width:0px;">
                                                        <span id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblshipmentdate">{{ $update->delivery_boy }}</span>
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
</div>
<script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
@endsection