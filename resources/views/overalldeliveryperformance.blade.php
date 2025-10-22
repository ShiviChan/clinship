<!DOCTYPE html>
<html>

<head>
    <title>Jangoes</title>
    <style type="text/css">
        .myOtherTable {
            background-color: #FFFFE0;
            border-collapse: collapse;
            color: #000;
            font-size: 15px;
        }

        .myOtherTable th {
            background-color: #BDB76B;
            color: white;
            width: 20%;
        }

        .myOtherTable td,
        .myOtherTable th {
            padding: 3px;
            border: 0;
        }

        .myOtherTable td {
            border-bottom: 1px dotted #BDB76B;
            text-align: center;
        }

        table {
            border-collapse: collapse;
            width: 100%;
            border: 1px solid #ddd;
        }

        th,
        td {
            text-align: center;
            padding: 16px;
        }
    </style>
</head>


<body>
    <h2>{{ $title }}</h2>


    <br>
    <div><strong>Overall Todays Performance</strong></div>
    <table class="myOtherTable">
        <tr>
            <th style="background-color: green !important;">Total</th>
            <th style="background-color: green !important;">Delivered</th>
            <th style="background-color: green !important;">Undelivered</th>
            <th style="background-color: green !important;">DSR</th>
        </tr>
        <tr>
            <td>{{$dsrTotal}}</td>
            <td>{{$overallDeliveredTotal}}</td>
            <td>{{$overallUndeliveredTotal}}</td>
            <td>{{round($overallDsrTotal) .'%'}}</td>
        </tr>
    </table>



    <br>


    <div><strong>Nykaa</strong></div>
    <table class="myOtherTable">
        <tr>
            <th>Total</th>
            <th>Delivered</th>
            <th>Undelivered</th>
            <th>DSR</th>
        </tr>
        <tr>
            <td>{{$totalNyka}}</td>
            <td>{{count($deliveredNyka)}}</td>
            <td>{{count($undeliveredNyka)}}</td>
            <td>{{round($dsrNyka) .'%'}}</td>
        </tr>
    </table>
    <br>
    <div><strong>Grow Spmplee</strong></div>
    <table class="myOtherTable">
        <tr>
            <th>Total</th>
            <th>Delivered</th>
            <th>Undelivered</th>
            <th>DSR</th>
        </tr>
        <tr>
            <td>{{$totalGs}}</td>
            <td>{{count($deliveredGS)}}</td>
            <td>{{count($undeliveredGS)}}</td>
            <td>{{round($dsrGs) .'%'}}</td>
        </tr>
    </table>

    <br>
    <div><strong>Shopclues</strong></div>
    <table class="myOtherTable">
        <tr>
            <th>Total</th>
            <th>Delivered</th>
            <th>Undelivered</th>
            <th>DSR</th>
        </tr>
        <tr>
            <td>{{$totalShcs}}</td>
            <td>{{count($deliveredShcs)}}</td>
            <td>{{count($undeliverShcs)}}</td>
            <td>{{round($dsrShcs) .'%'}}</td>
        </tr>
    </table>

    <br>
    <div><strong>Nykaa-D</strong></div>
    <table class="myOtherTable">
        <tr>
            <th>Total</th>
            <th>Delivered</th>
            <th>Undelivered</th>
            <th>DSR</th>
        </tr>
        <tr>
            <td>{{$totalNykaad}}</td>
            <td>{{count($deliveredNykaad)}}</td>
            <td>{{count($undeliverNykaad)}}</td>
            <td>{{round($dsrNykaad) .'%'}}</td>
        </tr>
    </table>

    <strong>
        <p>Thank you</p>
    </strong>
</body>

</html>