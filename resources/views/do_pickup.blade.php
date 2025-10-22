<!DOCTYPE html>
<html>

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <style>
        table {
            border-collapse: collapse;
            border-spacing: 0;
            width: 100%;
            border: 1px solid #ddd;
        }

        th,
        td {
            text-align: left;
            padding: 8px;
        }

        tr:nth-child(even) {
            background-color: #f2f2f2
        }
    </style>
</head>

<body>



    <h2>Below Shipment are ready to be picked up</h2>

    <table cellspacing="0" cellpadding="0" border="1">
        <tr>
            <th>AWB</th>
            <th>Client Name</th>
            <th>Pickup Instructed At</th>
        </tr>
        @foreach ($data as $value)
            <tr>
                <td>{{ $value->awb }}</td>
                <td>{{ $value->client }}</td>
                <td>{{ $value->created_at }}</td>
            </tr>
        @endforeach
    </table>


</body>

</html>
