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
            background-color: #333333;
            color: white;
            width: 20%;
        }

        .myOtherTable td,
        .myOtherTable th {
            padding: 3px;
            border: 0;
        }

        .myOtherTable td {
            border: 1px dotted #BDB76B;
            text-align: center;
        }
    </style>
</head>


<body>
    <h2>{{ $title }}</h2>
    <table class="myOtherTable">
        <tr>

            <th>Total Picked Up</th>
            <th>Delivered</th>
            <th>Undelivered</th>
            <th>Delivery Percentage</th>


        </tr>
        <tr>
            <td>{{$total}}</td>
            <td>{{count($delivered)}}</td>
            <td>{{$total - count($delivered)}}</td>
            <td>{{$sdd}}</td>

        </tr>

    </table>
    <p><strong>{{ $body }}</strong></p>
    
    <p><strong>{{ $mis }}</strong></p>


    <p><strong>Thank you</strong></p>
</body>

</html>