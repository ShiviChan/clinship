@extends('layouts.app')
@section('content')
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

    <div class="container">


        <h3>{{ $title }}</h3>
        <table class="myOtherTable">
            <tr>
                <th colspan="7" class="headingBg2" style="text-align: center; padding-right:40px">Overall Performance Summary</th>
            </tr>
            <tr>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall OFDs</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall Delivered</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall Undelivered</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall Other Status</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall Count</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall DSR</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Overall Undelivered %</th>
            </tr>
            <tr>
                <td>{{ $overall_ofds }}</td>
                <td>{{ $overall_delivered }}</td>
                <td>{{ $overall_undelivered }}</td>
                <td>{{ $overall_count - ($overall_ofds + $overall_delivered + $overall_undelivered) }}</td>
                <td>{{ $overall_count }}</td>
                <td>{{ round($overall_delivered / $overall_count * 100, 2) }}</td>
                <td>{{ round($overall_undelivered / $overall_count * 100, 2) }}</td>
            </tr>
        </table>
        <br><br>
        @foreach($branch_details as $branch)
        <table class="myOtherTable">
            <tr>
                <th colspan="3" class="headingBg2" style="text-align: center; padding-right:40px">Branch - {{ $branch['branch_name'] }}</th>
                <th colspan="2" class="headingBg2" style="text-align: center;">Total Count - {{ $branch['total_cons'] }}</th>
                <th colspan="3" class="headingBg2" style="text-align: center;">Total DRS Count - {{ $branch['total_drs'] }}</th>
            </tr>
            @php
            $totalOfd=$totalDelivered=$totalUndelivered=$totalAssigned=0;
            @endphp
            @foreach($branch['rider_details'] as $rider)

            @php
            $totalOfd=$totalOfd+$rider['ofds'];
            $totalDelivered=$totalDelivered+$rider['delivered'];
            $totalUndelivered=$totalUndelivered+$rider['undelivered'];
            $totalAssigned=$totalAssigned+$rider['ofds'] + $rider['delivered'] + $rider['undelivered']
            @endphp
            @endforeach
            <tr>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">Not Assigned <br> {{ $branch['others'] }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">Total OFD <br>{{ $totalOfd }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">Total Delivered <br>{{ $totalDelivered }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">Total Undelivered <br>{{ $totalUndelivered }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">Total Assigned <br>{{ $totalAssigned }}</td>
                @if ($totalAssigned!='0')
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">DSR <br>{{ round(($totalDelivered / ($totalAssigned)) * 100, 2) }}%</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">Undelivered % <br>{{ round(($totalUndelivered / ($totalAssigned)) * 100, 2) }}%</td>
                @endif
            </tr>

        </table>
        <br>
        @endforeach

        <br><br>
        @foreach($branch_details as $branch)
        <table class="myOtherTable">
            <tr>
                <th colspan="3" class="headingBg2" style="text-align: center; padding-right:40px">Branch - {{ $branch['branch_name'] }}</th>
                <th colspan="2" class="headingBg2" style="text-align: center;">Total Count - {{ $branch['total_cons'] }}</th>
                <th colspan="3" class="headingBg2" style="text-align: center;">Total DRS Count - {{ $branch['total_drs'] }}</th>
            </tr>
            <tr>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Rider Name</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Rider Mobile</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">OFD</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Delivered</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Undelieverd</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Total Assigned</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">DSR</th>
                <th class="headingBg1" style="border: 1px solid #fff;text-align: center;">Undelivered %</th>
            </tr>

            @php
            $totalOfd=$totalDelivered=$totalUndelivered=$totalAssigned=0;
            @endphp
            @foreach($branch['rider_details'] as $rider)

            <tr>
                <td>{{ $rider['rider_name'] }}</td>
                <td>{{ $rider['rider_mobile'] }}</td>
                <td>{{ $rider['ofds'] }}</td>
                <td>{{ $rider['delivered'] }}</td>
                <td>{{ $rider['undelivered'] }}</td>
                <td>{{ $rider['ofds'] + $rider['delivered'] + $rider['undelivered'] }}</td>
                <td>{{ round(($rider['delivered'] / ($rider['ofds'] + $rider['delivered'] + $rider['undelivered'])) * 100, 2) }}%</td>
                <td>{{ round(($rider['undelivered'] / ($rider['ofds'] + $rider['delivered'] + $rider['undelivered'])) * 100, 2) }}%</td>
            </tr>
            @php
            $totalOfd=$totalOfd+$rider['ofds'];
            $totalDelivered=$totalDelivered+$rider['delivered'];
            $totalUndelivered=$totalUndelivered+$rider['undelivered'];
            $totalAssigned=$totalAssigned+$rider['ofds'] + $rider['delivered'] + $rider['undelivered']
            @endphp
            @endforeach
            <tr>
                <td style="text-align: right; padding-right:20px; font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;" colspan="2">Total</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">{{ $totalOfd }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">{{ $totalDelivered }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">{{ $totalUndelivered }}</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">{{ $totalAssigned }}</td>
                @if ($totalAssigned != '0')
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">{{ round(($totalDelivered / ($totalAssigned)) * 100, 2) }}%</td>
                <td style="font-weight:bold; border-top:2px solid #333; border-bottom:2px solid #333;">{{ round(($totalUndelivered / ($totalAssigned)) * 100, 2) }}%</td>
                @endif

            </tr>
            <tr>
                <td>Not Assigned Shipments: </td>
                <td colspan="7" style="text-align: left;">{{ $branch['others'] }}</td>
            </tr>

        </table>
        <br><br>
        @endforeach

    </div>

    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.1.1/jquery.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

</body>

</html>

@endsection