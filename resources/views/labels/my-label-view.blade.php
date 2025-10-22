<!DOCTYPE html>

<html lang="en">

<head>

    <style>
        .page-break {

            page-break-after: always;

        }



        td {

            padding-top: 0;

            padding-bottom: 0;

        }



        body {

            font-family: 'Open Sans', 'Arial', sans-serif;

            color: #000000;

            font-size: 17pt;

            background-color: #FAFAFA;

        }

        .pickupAddress {
            font-size: 14pt;
        }
    </style>

</head>

<body>

    <?php
    
    $numItems = count($orders);
    
    $i = 0;
    
    ?>

    @foreach ($orders as $order)
        <div class="container" style="border:3px solid #333; padding-left:5px; padding-right:5px">

            <div class="row">

                <div class="col-md-5">

                    <p><strong>
                        @if (strtolower(trim($order->payment_mode)) == 'reverse' || strtolower(trim($order->payment_mode)) == 'pickup')
                            From:
                        @else
                            To:
                        @endif    
                    </strong><br>

                        <strong>{{ $order->consignee }}</strong><br>

                        {{ $order->consignee_address }}, {{ $order->destination_city }},

                        {{ $order->state }} - {{ $order->pincode }}<br>

                        MOBILE NO: {{ substr(trim($order->mobile), 0, 10) }}
                    </p>

                </div>

            </div>

            <hr style="border:3px solid #333" />

            <div class="row">

                <div class="col-md-12">

                    <table width="100%">

                        <tr>

                            <td style="text-align: center">
                                <p>Order Date:
                                    <strong>{{ Carbon\Carbon::parse($order->created_at)->format('d-m-Y') }}</strong><br>

                                    Invoice No: {{ $order->order_id }}
                                </p>
                            </td>

                            <td style="text-align: center"><strong>JANGOES</strong><br><img
                                    src="data:image/png;base64,{{ DNS1D::getBarcodePNG($order->awb, 'C128', 2, 50) }}"
                                    alt="barcode" /><br>

                                <strong>{{ $order->awb }}</strong>
                            </td>

                        </tr>

                    </table>

                </div>

            </div>

            <hr style="border:3px solid #333" />

            <div class="row">

                <div class="col-md-12">

                    <table width="100%">

                        <tr>

                            <td style="text-align: center">

                                @if (strtolower(trim($order->payment_mode)) == 'prepaid')
                                    <h1>PREPAID</h1>
                                @elseif (strtolower(trim($order->payment_mode)) == 'reverse' || strtolower(trim($order->payment_mode)) == 'pickup')
                                    <h1>REVERSE</h1>
                                @else
                                    <h1>COD<br>Rs.{{ $order->collectable_value }}</h1>
                                @endif

                                <!-- <h4>WEIGHT: {{ $order->weight }} KG</h4> -->

                            </td>

                            <td style="text-align: center">

                                <?php if(strpos(strtolower($order->delivery_partner), "nimbus") !== false){
                                echo '<strong>'.strtoupper(str_replace('Nimbus Post - ', '', $order->delivery_partner)).'</strong><br>';
                            } elseif (strpos(strtolower($order->delivery_partner), "shipway") !== false) {
                                    if(strpos(strtolower($order->delivery_partner), "surface (5kg)") !== false){
                                        echo '<strong>'.strtoupper(str_replace('Shipway - Shipway ', '', str_replace(' Surface (5kg)', '', $order->delivery_partner))).'</strong><br>';
                                    } else {
                                        echo '<strong>'.strtoupper(str_replace('Shipway - Shipway ', '', str_replace(' (0.5kg)', '', $order->delivery_partner))).'</strong><br>';
                                    }
                            } elseif (strpos(strtolower($order->delivery_partner), "delhivery") !== false) {
                                    if(strpos(strtolower($order->delivery_partner), "delhivery surface (below 1.5kg)") !== false){
                                        echo '<strong>'.strtoupper(str_replace(' Surface (below 1.5kg)', '', $order->delivery_partner)).'</strong><br>';
                                    } elseif(strpos(strtolower($order->delivery_partner), "delhivery surface (above 1.5kg)") !== false){
                                        echo '<strong>'.strtoupper(str_replace(' Surface (above 1.5kg)', '', $order->delivery_partner)).'</strong><br>';
                                    } else {
                                        echo '<strong>'.strtoupper($order->delivery_partner).'</strong><br>';
                                    }
                            } else{
                            ?>
                                <strong>{{ strtoupper($order->delivery_partner) }}</strong><br>

                                <?php } ?>

                                <img src="data:image/png;base64,{{ DNS1D::getBarcodePNG($order->delivery_partner_awb, 'C128', 3, 80) }}"
                                    alt="barcode" /><br>

                                <strong>{{ $order->delivery_partner_awb }}</strong>
                                <?php if(strtolower(trim($order->delivery_partner)) == 'smartr'){ ?>
                                <br><br>
                                <span style="font-size:20px; font-weight: bold;">ORG:
                                    {{ $order->org }}&nbsp;&nbsp;&nbsp;DST: {{ $order->dst }}</span>

                                <?php } ?>
                            </td>

                        </tr>

                    </table>

                </div>

            </div>

            <hr style="border:3px solid #333" />

            <div class="row">

                <div class="col-md-12" style="border: 1px solid #333; height:100px ">

                    {{-- <table width="100%" cellspacing="0" cellpadding="0" style="border: 1px solid #333">

                        <tr style="line-height: 20px; min-height: 20px; height: 20px">

                            <th style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333">
                                <p>SKU</p>
                            </th>

                            <th style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333">
                                <p>Item Name</p>
                            </th>

                            <th style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333">
                                <p>Qty.</p>
                            </th>

                            <th style="text-align: center; border-bottom:1px solid #333">
                                <p>Amount</p>
                            </th>

                        </tr>

                        <tr style="line-height: 20px; min-height: 20px; height: 20px">

                            <td style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333;">
                                <p>N/A</p>
                            </td>

                            <td style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333;">
                                <p>{{ $order->item_description }}</p>
                            </td>

                            <td style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333;">
                                <p>{{ $order->pcs }}</p>
                            </td>

                            <td style="text-align: center; border-bottom:1px solid #333">
                                @if (strtolower(trim($order->payment_mode)) == 'prepaid')
                                    <p>Rs. {{ $order->price }}</p>
                                @else
                                    <p>Rs. {{ $order->collectable_value }}</p>
                                @endif

                            </td>

                        </tr>
                    </table> --}}

                </div>

            </div>

            <hr style="border:3px solid #333" />

            <div class="row">

                <div class="col-md-12" class="pickupAddress">

                    <p>Pickup and Return Address:<br>

                        {{ $order->warehouse_name }}, {{ $order->warehouse_address }} {{ $order->warehouse_city }},
                        {{ $order->warehouse_state }} - {{ $order->warehouse_pincode }}</p>

                    <p>Mobile No.: {{ $order->warehouse_contact }}</p>

                </div>

            </div>



        </div>

        <?php if(++$i !== $numItems) { ?>

        <div class="page-break"></div>

        <?php } ?>



        <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->

        <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>

        <!-- Latest compiled and minified JavaScript -->

        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"
            integrity="sha384-Tc5IQib027qvyjSMfHjOMaLkfuWVxZxUPnCJA7l2mCWNIpG9mGCD8wGNIcPD7Txa" crossorigin="anonymous">
        </script>
    @endforeach

</body>

</html>
