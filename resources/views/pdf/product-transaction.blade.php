<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <title>Product Transaction</title>

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 13px;
            color: #333;
            background: #065f46;
        }

        .container {
            width: 100%;
            max-width: 900px;
            margin: 0 auto;
        }

        h2 {
            margin-bottom: 5px;
        }

        .badge {
            padding: 4px 10px;
            font-size: 12px;
            border-radius: 20px;
            display: inline-block;
        }

        .paid {
            background: #e6fffa;
            color: #065f46;
        }

        .unpaid {
            background: #fee2e2;
            color: #991b1b;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .info-table td {
            padding: 6px 8px;
            vertical-align: top;
        }

        .info-table td.label {
            width: 180px;
            font-weight: bold;
            color: #555;
        }

        .border-box {
            border: 1px solid #ddd;
            padding: 12px;
            margin-top: 15px;
        }

        .total {
            font-size: 15px;
            font-weight: bold;
        }

        .proof img {
            max-width: 220px;
            border: 1px solid #ccc;
            margin-top: 8px;
        }
    </style>
</head>

<body>

    <div class="container">

        <!-- HEADER -->
        <h2>Product Transaction</h2>

        <p>
            Booking ID: <strong>{{ $trx->booking_trx_id }}</strong><br>

            Status:
            @if ($trx->is_paid)
                <span class="badge paid">PAID</span>
            @else
                <span class="badge unpaid">UNPAID</span>
            @endif
        </p>

        <!-- CUSTOMER INFO -->
        <div class="border-box">
            <h3>Customer Information</h3>

            <table class="info-table">
                <tr>
                    <td class="label">Name</td>
                    <td>{{ $trx->name }}</td>
                </tr>
                <tr>
                    <td class="label">Email</td>
                    <td>{{ $trx->email }}</td>
                </tr>
                <tr>
                    <td class="label">Phone</td>
                    <td>{{ $trx->phone }}</td>
                </tr>
                <tr>
                    <td class="label">Address</td>
                    <td>{{ $trx->address }}</td>
                </tr>
                <tr>
                    <td class="label">City</td>
                    <td>{{ $trx->city }}</td>
                </tr>
                <tr>
                    <td class="label">Post Code</td>
                    <td>{{ $trx->post_code }}</td>
                </tr>
            </table>
        </div>

        <!-- PRODUCT INFO -->
        <div class="border-box">
            <h3>Product Detail</h3>

            <table class="info-table">
                <tr>
                    <td class="label">Product ID</td>
                    <td>{{ $trx->product_id }}</td>
                </tr>
                <tr>
                    <td class="label">Size</td>
                    <td>{{ $trx->product_size }}</td>
                </tr>
                <tr>
                    <td class="label">Quantity</td>
                    <td>{{ $trx->quantity }}</td>
                </tr>
                <tr>
                    <td class="label">Sub Total</td>
                    <td>Rp {{ number_format($trx->sub_total_amount) }}</td>
                </tr>
                <tr>
                    <td class="label total">Grand Total</td>
                    <td class="total">Rp {{ number_format($trx->grand_total_amount) }}</td>
                </tr>
            </table>
        </div>

        <!-- PAYMENT PROOF -->
        <div class="border-box proof">
            <h3>Payment Proof</h3>

            @if ($trx->proof)
                <img src="{{ public_path('storage/' . $trx->proof) }}" alt="Payment Proof">

            @else
                <p>No payment proof uploaded.</p>
            @endif
        </div>

        <!-- FOOTER -->
        <p style="margin-top:20px;font-size:11px;color:#777;">
            Created at: {{ $trx->created_at }}<br>
            Last updated: {{ $trx->updated_at }}
        </p>

    </div>

</body>

</html>
