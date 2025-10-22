<!DOCTYPE html>
<html>

<head>
    <title>Jangoes - Savana MIS Report</title>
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

        .info-section {
            background-color: #f9f9f9;
            padding: 10px;
            border-left: 4px solid #BDB76B;
            margin: 15px 0;
        }
    </style>
</head>

<body>
    <p>Dear Savana Team,</p>
    <p>Please find attached the {{ $report_type }} MIS report for {{ $date }}.</p>

    <div class="info-section">
        <p><strong>Report Details:</strong></p>
        <ul>
            <li><strong>Report Type:</strong> {{ $report_type }}</li>
            <li><strong>Date:</strong> {{ $date }}</li>
            <li><strong>Data Range:</strong> {{ $time_range }}</li>
        </ul>
    </div>

    <p>This report contains all order information within the specified time range for your reference.</p>

    <p><strong>Thank you</strong>
        <br>
        <strong>Team Amaze</strong>
    </p>
</body>

</html>