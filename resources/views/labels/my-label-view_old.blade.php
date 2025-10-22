
<!DOCTYPE html>
<html lang="en">
<head>
    <style>
        .page-break {
            page-break-after: always;
        }

        td{
            padding-top: 0;
            padding-bottom: 0;
        }

        body
        {
            font-family: 'Open Sans', 'Arial', sans-serif;
            color: #000000;
            font-size: 15pt;
            background-color: #FAFAFA;
        }
        
    </style>
</head>
<body>
    <?php
        $numItems = count($orders);
        $i = 0;
    ?>
    @foreach($orders as $order)
<div class="container" style="border:3px solid #333; padding-left:5px; padding-right:5px">
        <div class="row">
            <div class="col-md-5">
                <p><strong>To:</strong><br>
                <strong>{{ $order->consignee }}</strong><br>
                {{ $order->consignee_address }}, {{ $order->destination_city }},
                {{ $order->state }} - {{ $order->pincode }}<br>
                MOBILE NO: {{ substr(trim($order->mobile), 0, 10) }}</p>
          </div>
        </div>
        <hr style="border:3px solid #333"/>
        <div class="row">
            <div class="col-md-12">
                <table width="100%">
                    <tr>
                        <td style="text-align: center"><p>Order Date: <strong>{{ Carbon\Carbon::parse($order->created_at)->format('d-m-Y') }}</strong><br>
                            Invoice No: {{ $order->awb }}</p></td>
                        <td style="text-align: center"><img src="data:image/png;base64,{{DNS1D::getBarcodePNG($order->awb, 'C128', 2, 50)}}" alt="barcode" /><br>
                            <strong>{{ $order->awb }}</strong></td>
                    </tr>
                </table>
            </div>
        </div>
        <hr style="border:3px solid #333"/>
        <div class="row">
            <div class="col-md-12">
                <table width="100%">
                    <tr>
                        <td style="text-align: center">
                            @if(strtolower(trim($order->payment_mode)) == 'prepaid')
                            <h1>PREPAID</h1>
                            @else
                            <h1>COD</h1>
                            @endif
                            <h4>WEIGHT: {{ $order->weight }} KG</h4>
                        </td>
                        <td style="text-align: center"><strong>{{ strtoupper($order->delivery_partner) }}</strong><br>
                            <img src="data:image/png;base64,{{DNS1D::getBarcodePNG($order->delivery_partner_awb, 'C128', 3, 80)}}" alt="barcode" /><br>
                            <strong>{{ $order->delivery_partner_awb }}</strong><br>
                        Dimensions (cm) {{ $order->length }} X {{ $order->width }} X {{ $order->height }}</td>
                    </tr>
                </table>
            </div>
        </div>
        <hr style="border:3px solid #333"/>
        <div class="row">
            <div class="col-md-12">
                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="border: 1px solid #333">
                    <tr>
                        <th style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333"><p>SKU</p></th>
                        <th style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333"><p>Item Name</p></th>
                        <th style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333"><p>Qty.</p></th>
                        <th style="text-align: center; border-bottom:1px solid #333"><p>Amount</p></th>
                    </tr>
                    <tr>
                        <td style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333"><p>N/A</p></td>
                        <td style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333"><p>{{ $order->item_description }}</p></td>
                        <td style="text-align: center; border-bottom:1px solid #333; border-right:1px solid #333"><p>{{ $order->pcs }}</p></td>
                        <td style="text-align: center; border-bottom:1px solid #333"><p>Rs. {{ $order->collectable_value }}</p></td>
                    </tr>
                    <tr>
                        <td style="text-align: center; border-right:1px solid #333"><p></p></td>
                        <td style="text-align: center; border-right:1px solid #333"><p>Order Total</p></td>
                        <td style="text-align: center; border-right:1px solid #333"><p></p></td>
                        <td style="text-align: center"><p>Rs. {{ $order->collectable_value }}</p></td>
                    </tr>
                </table>
            </div>
        </div>
        <hr style="border:3px solid #333"/>
        <div class="row">
            <div class="col-md-12">
                <p><strong>Pickup and Return Address:</strong><br>
                <strong>Delhi Jangoes</strong></p>
                <p>{{ $order->warehouse_name }}, {{ $order->warehouse_address }} {{ $order->warehouse_city }}, {{ $order->warehouse_state }} - {{ $order->warehouse_pincode }}</p>
                <p>Mobile No.: {{ $order->warehouse_contact }}</p>    
            </div>
        </div>
        <hr style="border:3px solid #333"/>
        <div class="row">
            <div class="col-md-12">
                <p>This is computer generated document,hence does not required signature.<br>
                    <strong>Note:</strong> All disputes are subject to Delhi jurisdiction.Goods once sold will only be taken back or exchanged as
                    per the store's exchange/return policy</p>    
            </div>
        </div>
    </div>
    <?php if(++$i !== $numItems) { ?>
        <div class="page-break"></div>
    <?php } ?>

    <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->
    <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>    
    <!-- Latest compiled and minified JavaScript -->
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js" integrity="sha384-Tc5IQib027qvyjSMfHjOMaLkfuWVxZxUPnCJA7l2mCWNIpG9mGCD8wGNIcPD7Txa" crossorigin="anonymous"></script>
@endforeach
</body>
</html>

