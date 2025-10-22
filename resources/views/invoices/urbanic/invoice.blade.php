<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tax Invoice</title>
    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            font-size: 10px; /* Reduced font size for smaller format */
            color: #333;
            margin: 0;
            padding: 10px;
            background-color: #f9f9f9;
        }
        .invoice-container {
            /* On-screen view will have a 4x6 aspect ratio */
            width: 100mm;
            min-height: 150mm;
            margin: auto;
            padding: 15px;
            background: #fff;
            border: 1px solid #eee;
            box-shadow: 0 0 10px rgba(0, 0, 0, 0.05);
            box-sizing: border-box;
        }
        .header {
            text-align: center;
            margin-bottom: 15px;
        }
        .header h1 {
            font-family: 'Helvetica Neue', 'Arial', sans-serif;
            font-weight: 300;
            font-size: 36px;
            margin: 0;
            letter-spacing: -1px;
            color: #000;
        }
        .header p {
            font-size: 11px;
            margin: 2px 0;
            text-transform: uppercase;
        }
        .company-details {
            text-align: center;
            margin-bottom: 15px;
            line-height: 1.4;
            font-size: 9px;
        }
        .addresses {
            display: flex;
            justify-content: space-between;
            margin-bottom: 15px;
            font-size: 10px;
        }
        .addresses div {
            width: 48%;
        }
        .addresses h3 {
            border-bottom: 1px solid #eee;
            padding-bottom: 3px;
            margin-top: 0;
            margin-bottom: 5px;
            font-size: 11px;
        }
        .order-details-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0 10px;
            margin-bottom: 15px;
        }
        .order-details-grid div {
            margin-bottom: 3px;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .items-table th, .items-table td {
            border-bottom: 1px solid #eee;
            padding: 5px 2px;
            text-align: left;
        }
        .items-table th {
            background-color: #f9f9f9;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 9px;
        }
        .items-table .text-right {
            text-align: right;
        }
        .totals {
            display: flex;
            justify-content: flex-end;
        }
        .totals-table {
            width: 50%;
            border-collapse: collapse;
        }
        .totals-table td {
            padding: 4px 2px;
        }
        .totals-table .label {
            font-weight: bold;
        }
        .totals-table .grand-total {
            border-top: 2px solid #333;
            font-weight: bold;
            font-size: 12px;
        }
        .footer-section {
            margin-top: 20px;
            line-height: 1.4;
            font-size: 9px;
        }
        .footer-section h3 {
            font-size: 11px;
            border-bottom: 1px solid #eee;
            padding-bottom: 3px;
            margin-bottom: 5px;
        }

        /* FIX: Apply these styles ONLY when printing */
        @media print {
            @page {
                size: 100mm 150mm;
                margin: 0;
            }
            body {
                padding: 0;
                background-color: #fff;
            }
            .invoice-container {
                width: 100mm;
                height: 150mm;
                box-shadow: none;
                border: none;
                margin: 0;
                padding: 5mm; /* Add some padding for the print area */
            }
        }
    </style>
</head>
<body>
    <div class="invoice-container">
        <div class="header">
            <h1>urbanic</h1>
            <p>Tax Invoice</p>
            <p>Original for Recipient</p>
        </div>

        <div class="company-details">
            <strong>Sold By</strong><br>
            ENVOGUE STYLES GLOBAL LLP<br>
            C/o APM Terminals India Pvt. Ltd., Block B & G, Horizon Industrial Park, Village & Tehsil- Farukhnagar, Gurugram, Haryana-122506, India<br>
            PAN: AALFE2586J | LLP-IN: ACH-7672<br>
            GSTIN: 06AALFE2586J1Z3
        </div>

        <div class="addresses">
            <div>
                <h3>Billing Address:</h3>
                <strong>{{ $order->consignee }}</strong><br>
                {{ $order->consignee_address }}<br>
                {{ $order->destination_city }}, {{ $order->state }}<br>
                Pincode - {{ $order->pincode }}
            </div>
            <div>
                <h3>Shipping Address:</h3>
                <strong>{{ $order->consignee }}</strong><br>
                {{ $order->consignee_address }}<br>
                {{ $order->destination_city }}, {{ $order->state }}<br>
                Pincode - {{ $order->pincode }}
            </div>
        </div>

        <div class="order-details-grid">
            <div><strong>Order Number:</strong> {{ $order->order_id }}</div>
            <div><strong>Invoice Number:</strong> {{ $invoiceNumber ?: $order->awb }}</div>
            <div><strong>Order Date:</strong> {{ \Carbon\Carbon::parse($order->created_at)->format('d.m.Y') }}</div>
            <div><strong>Invoice Date:</strong> {{ \Carbon\Carbon::parse($order->created_at)->format('d.m.Y') }}</div>
        </div>

        <table class="items-table">
            <thead>
                <tr>
                    <th>Item</th>
                    <th>Unit Price</th>
                    <th class="text-right">Qty</th>
                    <th class="text-right">Amt (Rs)</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $order->item_description }}</td>
                    <td>{{ number_format($order->price, 2) }}</td>
                    <td class="text-right">{{ $order->pcs }}</td>
                    <td class="text-right">{{ number_format($order->price * $order->pcs, 2) }}</td>
                </tr>
                @if(strtoupper($order->payment_mode) == 'COD')
                <tr>
                    <td>COD Fee</td>
                    <td colspan="2"></td>
                    <td class="text-right">0.00</td>
                </tr>
                @endif
            </tbody>
        </table>

        <div class="totals">
            <table class="totals-table">
                <tr>
                    <td class="label grand-total">Total</td>
                    <td class="text-right grand-total">{{ number_format($order->price * $order->pcs, 2) }}</td>
                </tr>
            </table>
        </div>

        <div class="footer-section">
            <h3>Declaration:</h3>
            <p>1. Whether the tax is payable on a reverse charge basis: NO</p>
            <p>2. We declare that the goods sold as a part of this shipment are intended for end-user consumption and are not for retail sales</p>
        </div>

        <div class="footer-section">
            <h3>RTO Address:</h3>
            <p>C/o:APM Terminals India Pvt. Ltd., Block B & G, Horizon Industrial Park, Village & Tehsil- Farukhnagar, Gurugram, Haryana, India-122506</p>
        </div>
    </div>
</body>
</html>
