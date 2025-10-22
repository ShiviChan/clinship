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

        .headingBg2 {
            background-color: #006400;
        }

        .headingBg1 {
            background-color: #333333;
        }
    </style>
</head>

<body>

    <h2>{{ $title }}</h2>

    <table class="myOtherTable">
        <tr>
            <th class="headingBg1" style="border: 1px solid #fff;">Branch Name</th>
            <th class="headingBg1" style="border: 1px solid #fff;">DRS Count</th>
            <th class="headingBg1" style="border: 1px solid #fff;">OFD</th>
            <th class="headingBg1" style="border: 1px solid #fff;">Delivered</th>
            <th class="headingBg1" style="border: 1px solid #fff;">Undelieverd</th>
            <th class="headingBg1" style="border: 1px solid #fff;">Total Attempted</th>
            <th class="headingBg1" style="border: 1px solid #fff;">DSR</th>
            <th class="headingBg1" style="border: 1px solid #fff;">Undelivered %</th>
        </tr>

        @php
        $totalOfd=$totalDelivered=$totalUndelivered=$totalAssigned=0;
        @endphp
        @foreach($branch_details as $branch)

        <tr>
            <td>{{ $branch['branch_name'] }}</td>
            <td>{{ $branch['total_drs'] }}</td>
            <td>{{ $branch['total_ofds'] }}</td>
            <td>{{ $branch['total_delivered'] }}</td>
            <td>{{ $branch['total_undelivered'] }}</td>
            <td>{{ $branch['total_ofds'] + $branch['total_delivered'] + $branch['total_undelivered'] }}</td>
            <td>{{ round(($branch['total_delivered'] / ($branch['total_ofds'] + $branch['total_delivered'] + $branch['total_undelivered'])) * 100, 2) }}%</td>
            <td>{{ round(($branch['total_undelivered'] / ($branch['total_ofds'] + $branch['total_delivered'] + $branch['total_undelivered'])) * 100, 2) }}%</td>
        </tr>

        @endforeach


    </table>

    <p>Thank you</p>
</body>

</html>