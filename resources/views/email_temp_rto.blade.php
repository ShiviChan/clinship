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
    
      <table class="myOtherTable">
        <tr>
            <th>Ageing</th>
            <th>Count Of AWB</th>
        </tr>

        @foreach ($rtoDatewise as $key => $item)
        <tr>
            <td>{{$key}}</td>
            <td>{{$item}}</td>
        </tr>
        @endforeach

    </table>
    <br>
    
    <table class="myOtherTable">
        <tr>
            <th>Client Name</th>
            <th>Branch</th>
            <th>RTO Initiated<br>Date</th>
            <th>AWB</th>
            <th>Status</th>
            <th>Ageing</th>
            
            
        </tr>

        @foreach ($finalRtoAgg as $item)
        <tr>
            <td>{{$item['client_name']}}</td>
            <td>{{$item['branch']}}</td>
            <td>{{$item['rto_date']->toDateString()}}</td>
            <td>{{$item['awb']}}</td>
            <td>{{$item['current_status']}}</td>
            <td>{{$item['ageing']}}</td>
            
            
        </tr>
        @endforeach



    </table>
    <p>{{ $body }}</p>
    <p>Thank you</p>
</body>

</html>