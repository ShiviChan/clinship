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
    <p>Dear Team we have {{$remaining_sms}} sms remaining.</p>
    <p>Thank you</p>
</body>

</html>