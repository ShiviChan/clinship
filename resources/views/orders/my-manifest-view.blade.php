<!DOCTYPE html>

<html lang="en">

<head>
    <style>
        td {
            padding-top: 5px;
            padding-bottom: 5px;
        }

        body {
            font-family: 'Open Sans', 'Arial', sans-serif;
            color: #000000;
            font-size: 9pt;
            background-color: #FAFAFA;
        }
    </style>
</head>

<body>

    <div class="container" style="padding-left:0px; padding-right:0px">
        <div class="row">

            <div class="col-md-12" style="text-align: center">
                <h1>Jangoes Manifest <br>
                    Generated on: {{ date('d-m-Y') }}</h1>
            </div>
        </div>
        <div class="row">

            <div class="col-md-12">

                <table width="100%" border="1" cellspacing="0" cellpadding="15" style="border: 1px solid #333">

                    <tr style="line-height: 20px; min-height: 20px; height: 20px">
                        <th>S.No.</th>
                        <th>AWB</th>
                        <th>DP AWB</th>
                        <th>Courier</th>
                        <th>Date</th>
                        {{-- <th>Payment Mode</th>
                        <th>Amount</th>
                        <th>Weight</th>
                        <th>City</th> --}}
                    </tr>
                    <?php $i = 1; ?>
                    @foreach ($orders as $order)
                        <tr style="line-height: 20px; min-height: 20px; height: 20px">
                            <td><?php echo $i; ?></td>
                            <td>{{ $order->awb }}</td>
                            <td>{{ $order->delivery_partner_awb }}</td>
                            <td>{{ $order->delivery_partner }}</td>
                            <td>{{ Carbon\Carbon::parse($order->created_at)->format('d-m-Y') }}</td>

                            {{-- <td>{{ $order->payment_mode }}</td>
                            <td>{{ $order->price }}</td>
                            <td>{{ $order->weight }}</td>
                            <td>{{ $order->destination_city }}</td> --}}
                        </tr>
                        <?php $i = $i + 1;
                        ?>
                    @endforeach
                </table>
            </div>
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
