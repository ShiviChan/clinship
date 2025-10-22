@extends('layouts.app')
@section('content')
<div class="container-fluid">
    <div id="page-wrapper" class="page-wrapper-cls">
        <div id="page-inner">
            <div class="row">
                <div class="col-md-12" style="padding-left: 5%;padding-right: 5%;padding-top: 1%;">
                    <div>
                        <div class="panel panel-default">
                            <div class="panel-heading">
                                <strong>Ndr Details</strong>
                            </div>
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>NDR Upload
                                                            Date</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lbluploaddate">{{ $ndr->created_at->format('Y-M-d g:i A') }}
                                                        </span></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>NDR Recevied
                                                            Date</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lbluploaddate">{{ $ndr->ndr_recevied_at }}
                                                        </span></td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;">
                                                        <strong>AirWaybillnumber</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $ndr->awb }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"><strong>Order No</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label22">{{ $ndr->order_no }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Branch</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->branch }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Customer
                                                            Name</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->customer_name }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Consignee
                                                            Mobile</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->mobile }}</span>
                                                    </td>
                                                </tr>





                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="panel-body">
                                        <table class="table table-bordered">
                                            <tbody>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Customers Interaction</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->customers_interaction }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Delivery Attempts</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->delivery_attempts }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Pickup Date</strong>
                                                    </td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->pickup_date }}</span>
                                                    </td>
                                                </tr>


                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Remarks</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->remarks }}</span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Ndr Instruction</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->ndr_instruction }}</span>
                                                    </td>
                                                </tr>

                                                <tr>
                                                    <td style="width:40%;font-size: 14px;"> <strong>Address</strong></td>
                                                    <td style="width:60%;font-size: 14px;"> <span id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $ndr->address }}</span>
                                                    </td>
                                                </tr>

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
@endsection