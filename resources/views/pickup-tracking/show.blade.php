@extends('layouts.app')
@section('content')
<script type="text/javascript" src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
<script src="{{asset('https://cdnjs.cloudflare.com/ajax/libs/bootstrap-multiselect/0.9.13/js/bootstrap-multiselect.js')}}"></script>
    <div class="container-fluid" style="margin-top:110px;">
        <div id="wrapper" class="wrapper">
            <div id="page-inner">
                <div class="row">
                    <div class="col-md-12">
                        <div>
                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h3>Pickup Status</h3>

                                </div>
                                <div class="panel-body">
                                    <table width="100%" class="table table-bordered" style="color:#000000;font-size:14px;"
                                        cellpadding="10px" cellspacing="0">
                                        <tbody>
                                            <tr>
                                                <td style="width:40%">Order Created Date</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lbluploaddate">{{ $consignment->created_at->format('Y-m-d g:i A') }}
                                                    </span></td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%">AirWaybillnumber</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_lblAirWaybillnumber">{{ $consignment->awb }}</span>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td style="width:40%"> Seller Name</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->seller_name }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%"> Pickup Pincode</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->seller_pincode }}</span>
                                                </td>
                                            </tr>
                                              <tr>
                                                <td style="width:40%"> Seller / Customer Address</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->seller_address }}</span>
                                                </td>
                                            </tr>
                                             <tr>
                                                <td style="width:40%"> Seller / Customer Phone</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->seller_contact_number }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%"> Pickup Quantity</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label3">{{ $consignment->recieved_count }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%">Last Update At</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label24">{{ $consignment->updated_at }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%">Branch</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label19">
                                                        {{ $consignment->branch }} </span>
                                                </td>
                                            </tr>

                                            <tr>
                                                <td style="width:40%">Current Status</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label22">{{ $consignment->current_status }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%">Remarks</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">{{ $consignment->remarks }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%">Message Ofd Response</td>
                                                <td style="width:60%"> <span
                                                        id="ctl00_ContentPlaceHolder1_repshipment_ctl01_Label23">{{ $consignment->message_ofp_response }}</span>
                                                </td>
                                            </tr>
                                            <tr>
                                                <td style="width:40%">Manifest Image</td>
                                                <td style="width:60%">
                                                    <?php
                                                    $imgUrl = [];
                                                    if ($consignment->manifest_image_url != '') {
                                                        $url = substr($consignment->manifest_image_url, 0, -1);
                                                        $imgUrl = explode(',', $url);
                                                    } ?>
                                                    @if ($imgUrl != '')
                                                        @foreach ($imgUrl as $iurl)
                                                            <img data-target="#divImage" data-toggle="modal"
                                                                src="{{ url('http://branch.asnmcare.com/storage/' . $iurl) }}"
                                                                width="60" height="60" />
                                                        @endforeach
                                                    @endif



                                                </td>
                                            </tr>

                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            @if ($consignment->client_name == 'Nykaafashion')
                                <div class="panel panel-default">
                                    <div class="panel-heading">
                                        <h3>Pickup PO Details</h3>
                                    </div>
                                    <div class="panel-body">
                                        <div class="form-group">
                                            <label for="manifest_image_url" class="col-md-4 control-label">Po
                                                Details</label>
                                            <div class="col-md-6">
                                                <table class="table table-bordered table-dark">
                                                    <thead>
                                                        <tr>
                                                            <th scope="col">S.N</th>
                                                            <th scope="col">Po No.</th>
                                                            <th scope="col">Shipment Count</th>
                                                            <th scope="col">Bag Count</th>
                                                        </tr>
                                                    </thead>
                                                    @php
                                                        $i = 1;
                                                    @endphp
                                                    @forelse ($orderDetails as $item)
                                                        <tbody>
                                                            <tr>
                                                                <th scope="row">{{ $i }}</th>
                                                                <td>{{ $item->po_number }}</td>
                                                                <td>{{ $item->item_count }}</td>
                                                                <td>{{ $item->bag_count }}</td>
                                                            </tr>
                                                        </tbody>
                                                        @php
                                                            $i++;
                                                        @endphp
                                                    @empty
                                                        <tr>
                                                            <td colspan="4" style="text-align: center"><strong>No
                                                                    Item</strong></td>
                                                        </tr>
                                                    @endforelse

                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif


                            <div class="panel panel-default">
                                <div class="panel-heading">
                                    <h3>Pickup History</h3>
                                </div>
                                <div class="panel-body">
                                    <div id="ctl00_ContentPlaceHolder1_pnlhistory">
                                        <div>
                                            <table class="table table-bordered" cellspacing="0" border="0"
                                                id="ctl00_ContentPlaceHolder1_GridView2"
                                                style="width:98%;border-collapse:collapse;">
                                                <tbody>
                                                    <tr>
                                                        <th scope="col">S No</th>
                                                        <th scope="col">UpDated On</th>
                                                        <th scope="col">Updated By</th>
                                                        <th scope="col">Status</th>
                                                        <th scope="col">Remarks</th>

                                                    </tr>

                                                    <?php $i = 1; ?>
                                                    @foreach ($consignment->PickupOrder_updates as $update)
                                                        <tr>
                                                            <td style="width:30px;">
                                                                {{ $i }}
                                                            </td>
                                                            <?php $i++; ?>

                                                            <td style="width:0px;">
                                                                <span
                                                                    id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblcause4">{{ $update->created_at->format('Y-m-d g:i A') }}</span>
                                                            </td>
                                                            <td style="width:0px;">
                                                                <span
                                                                    id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblupdatedby">
                                                                    <?php if (strpos($update->last_updated_by, '- Delivery Partner') !== false) {
                                                                        echo 'Concerned Branch';
                                                                    } else {
                                                                        echo $update->last_updated_by;
                                                                    } ?></span>
                                                            </td>
                                                            <td style="width:0px;">
                                                                <span
                                                                    id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">
                                                                    <?php if (strpos($update->current_status, 'Out To') !== false) {
                                                                        echo 'Out To Concerned Branch';
                                                                    } else {
                                                                        echo $update->current_status;
                                                                    } ?>
                                                                </span>
                                                            </td>
                                                            <td style="width:0px;">
                                                                <span
                                                                    id="ctl00_ContentPlaceHolder1_GridView2_ctl02_lblbagcode">{{ $update->remarks }}</span>
                                                            </td>
                                                        </tr>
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


    <div class="modal fade" id="divImage" tabindex="-1" role="dialog" aria-hidden="false">
        <span style="position: absolute; right:10px; top:10px;"><img onclick="hello()"
                src="{{ url('http://branch.asnmcare.com/image/ic_close.svg') }}" alt="Los Angeles"
                style="width:45px; height:45px;"></span>
        <div class="container">
            <div id="myCarousel" class="carousel slide" data-ride="carousel">
                <ol class="carousel-indicators">
                    @foreach ($imgUrl as $key => $iurl)
                        <li data-target="#myCarousel" data-slide-to="{{ $key }}" <?php if ($key == 0) {
    echo "class='active'";
} ?>></li>
                    @endforeach

                </ol>
                <div class="carousel-inner">
                    @foreach ($imgUrl as $key => $iurl)
                        <div <?php if ($key == 0) {
    echo "class='item active'";
} else {
    echo "class='item'";
} ?> class="item">
                            <img src="{{ url('http://branch.asnmcare.com/storage/' . $iurl) }}" alt="Los Angeles"
                                style="width:100%;">
                        </div>
                    @endforeach
                </div>
                <a class="left carousel-control" href="#myCarousel" data-slide="prev">
                    <span class="glyphicon glyphicon-chevron-left"></span>
                    <span class="sr-only">Previous</span>
                </a>
                <a class="right carousel-control" href="#myCarousel" data-slide="next">
                    <span class="glyphicon glyphicon-chevron-right"></span>
                    <span class="sr-only">Next</span>
                </a>
            </div>
        </div>
    </div>

    <script>
        function hello() {
            console.log("img Clicked");
            $("#divImage").modal("hide");

        }
    </script>

@endsection