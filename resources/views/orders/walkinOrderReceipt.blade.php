<!DOCTYPE html>
<html lang="en">

<head>
    <style>
        body {
            font-family: 'Open Sans', 'Arial', sans-serif;
            color: #000000;
            font-size: 12pt;
            background-color: #ffffff;
        }

        td {
            padding-top: 0;
            padding-bottom: 0;
            vertical-align: top;
            text-align: left;
        }


        p {
            font-size: 12px;
            line-height: 20px;
        }

        h1 {
            font-size: 20px;
        }

        h2 {
            font-size: 14px;
        }

        h3 {
            font-size: 12px;
        }

        strong {
            font-size: 14px;
        }

        .page-break {
            page-break-after: always;
        }

        .pickupAddress {
            font-size: 14pt;
        }
    </style>
</head>

<body>
    <div class="container" style="padding-left:5px; padding-right:5px">
        <div class="row">
            <table width="100%">
                <tr>
                    <td style="width: 20%; vertical-align: bottom">
                        <img src="{{ URL::asset('/image/logo.png') }}" width="140" height="100"
                            style="background: #fff" />
                    </td>
                    <td style="width: 80%">
                        <table width="100%">
                            <tr>
                                <td style="text-align: left; padding-left:80px; color:#A6CE39">
                                    <h1>Jangoes Private Limited</h1>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <h2 style="color:#2E65B0">www.jangoes.com</h2>
                                </td>
                            </tr>
                            <tr>
                                <td>
                                    <table width="100%">
                                        <tr>
                                            <td style="vertical-align: bottom"><strong>Phone Number: 011-42705081,
                                                    45627542</strong></td>
                                            <td
                                                style="vertical-align: bottom; text-align:right; padding-right: 15px; color:#2E65B0">
                                                <strong style="font-size: 17px">Shipment Receipt</strong>
                                            </td>
                                        </tr>
                                    </table>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
            </table>
            <hr style="border:1px solid #000" />
        </div>

        <div class="row">
            <table width="100%">
                <tr>
                    <td style="vertical-align: bottom; text-align:left; width:50%">
                        <h2>Shipment From</h2>
                        <p>{{ $order->sender_name }}<br>
                            {{ $order->sender_address }}<br>
                            {{ $order->sender_city }}<br>
                            {{ $order->sender_pincode }}<br>
                            {{ $order->sender_state }}<br>
                            Mobile: {{ $order->sender_mobile }}</p>
                    </td>
                    <td style="vertical-align: bottom; text-align:left; width:50%">
                        <h2>Shipment To</h2>
                        <p>{{ $order->consignee }}<br>
                            {{ $order->consignee_address }}<br>
                            {{ $order->destination_city }}<br>
                            {{ $order->pincode }}<br>
                            {{ $order->state }}<br>
                            Mobile: {{ $order->mobile }}</p>
                    </td>
                </tr>
            </table>
            <hr style="border:1px solid #000" />
        </div>

        <div class="row">
            <table width="100%">
                <tr>
                    <td style="vertical-align: top; text-align:left; width:50%">
                        <h2>Shipment Details</h2>
                        <p>Date: {{ $order->created_at->format('Y-m-d') }}</p>
                        <p>Tracking Number: {{ $order->awb }}<br>
                            Order Number: {{ $order->order_id }}<br>
                            Payment Type: {{ $order->payment_mode }}<br>
                            ServiceType: Domestic</p>
                    </td>
                    <td style="vertical-align: top; text-align:left; width:50%; padding-top:58px">
                        <p> Number of Pieces: {{ $order->pcs }}<br>
                            Actual Weight: {{ $order->weight }} KGs<br>
                            Chargable Weight:
                            {{ number_format((float) (($order->length * $order->width * $order->height) / 5000), 2, '.', '') }}
                            KGs<br>
                            Declared Value: Rs. {{ $order->price }}</p>
                    </td>
                </tr>
                <tr>
                    <td style="vertical-align: top; text-align:left">
                        <div style="margin-top: -20px;">
                            <p><strong>Description of Contents:</strong></p>
                        </div>
                    </td>
                    <td style="vertical-align: top; text-align:left">
                        <div style="margin-top: -20px;">
                            <p>{{ $order->item_description }}</p>
                        </div>
                    </td>
                </tr>
            </table>
            <hr style="border:1px solid #000" />
        </div>
    </div>



    <!-- jQuery (necessary for Bootstrap's JavaScript plugins) -->

    <script src="http://code.jquery.com/jquery-latest.min.js" type="text/javascript"></script>

    <!-- Latest compiled and minified JavaScript -->

    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"
        integrity="sha384-Tc5IQib027qvyjSMfHjOMaLkfuWVxZxUPnCJA7l2mCWNIpG9mGCD8wGNIcPD7Txa" crossorigin="anonymous">
    </script>

</body>

</html>
