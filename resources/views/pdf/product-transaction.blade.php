<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Product Transaction</title>

    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 12px;
            color: #1f2937;
            background: #f3f4f6;
        }

        .container {
            width: 100%;
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            padding: 24px;
            border-radius: 8px;
        }

        h1 {
            font-size: 18px;
            margin: 0;
        }

        h2 {
            font-size: 14px;
            margin: 0 0 10px 0;
        }

        p {
            margin: 4px 0;
        }

        /* HEADER */
        .header {
            display: table;
            width: 100%;
            margin-bottom: 20px;
        }

        .header-left,
        .header-right {
            display: table-cell;
            vertical-align: top;
        }

        .header-right {
            text-align: right;
        }

        .status {
            padding: 4px 10px;
            font-size: 11px;
            border-radius: 999px;
            display: inline-block;
            font-weight: bold;
        }

        .paid {
            background: #d1fae5;
            color: #065f46;
        }

        .unpaid {
            background: #fee2e2;
            color: #991b1b;
        }

        /* BOX */
        .box {
            border: 1px solid #e5e7eb;
            border-radius: 6px;
            padding: 14px;
            margin-bottom: 16px;
        }

        /* ROW */
        .row {
            display: table;
            width: 100%;
            margin-bottom: 6px;
        }

        .label {
            display: table-cell;
            width: 160px;
            color: #6b7280;
            vertical-align: top;
        }

        .value {
            display: table-cell;
            vertical-align: top;
        }

        /* TOTAL */
        .total {
            font-weight: bold;
            font-size: 14px;
        }

        /* IMAGE */
        .proof img {
            max-width: 220px;
            border: 1px solid #e5e7eb;
            border-radius: 4px;
            margin-top: 6px;
        }

        /* FOOTER */
        .footer {
            font-size: 10px;
            color: #6b7280;
            margin-top: 20px;
        }
    </style>
</head>

<body>

    <div class="container">

        <!-- HEADER -->
        <div class="header">
            <div class="header-left">
                <h1>Product Transaction</h1>
                <p>
                    Booking ID:
                    <strong>{{ $trx->booking_trx_id }}</strong>
                </p>
            </div>

            <div class="header-right">
                @if ($trx->is_paid)
                    <span class="status paid">PAID</span>
                @else
                    <span class="status unpaid">UNPAID</span>
                @endif
            </div>
        </div>

        <!-- CUSTOMER INFO -->
        <div class="box">
            <h2>Customer Information</h2>

            <div class="row">
                <div class="label">Name</div>
                <div class="value">{{ $trx->name }}</div>
            </div>

            <div class="row">
                <div class="label">Email</div>
                <div class="value">{{ $trx->email }}</div>
            </div>

            <div class="row">
                <div class="label">Phone</div>
                <div class="value">{{ $trx->phone }}</div>
            </div>

            <div class="row">
                <div class="label">Address</div>
                <div class="value">{{ $trx->address }}</div>
            </div>

            <div class="row">
                <div class="label">City</div>
                <div class="value">{{ $trx->city }}</div>
            </div>

            <div class="row">
                <div class="label">Post Code</div>
                <div class="value">{{ $trx->post_code }}</div>
            </div>
        </div>

        <!-- PRODUCT INFO -->
        <div class="box">
            <h2>Product Detail</h2>

            <div class="row">
                <div class="label">Product ID</div>
                <div class="value">{{ $trx->product_id }}</div>
            </div>

            <div class="row">
                <div class="label">Size</div>
                <div class="value">{{ $trx->product_size }}</div>
            </div>

            <div class="row">
                <div class="label">Quantity</div>
                <div class="value">{{ $trx->quantity }}</div>
            </div>

            <div class="row">
                <div class="label">Sub Total</div>
                <div class="value">
                    Rp {{ number_format($trx->sub_total_amount) }}
                </div>
            </div>

            <div class="row total">
                <div class="label">Grand Total</div>
                <div class="value">
                    Rp {{ number_format($trx->grand_total_amount) }}
                </div>
            </div>
        </div>

        <!-- PAYMENT PROOF -->
        <div class="box proof">
            <h2>Payment Proof</h2>

            @if ($trx->proof)
                <img
                    src="{{ public_path('storage/' . $trx->proof) }}"
                    alt="Payment Proof"
                >
            @else
                <p>No payment proof uploaded.</p>
            @endif
        </div>

        <!-- FOOTER -->
        <div class="footer">
            <p>Created at: {{ $trx->created_at }}</p>
            <p>Last updated: {{ $trx->updated_at }}</p>
        </div>

    </div>

</body>
</html>
