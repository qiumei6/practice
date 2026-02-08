<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <style>
        body {
            font-size: 12px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th,
        td {
            border: 1px solid #ccc;
            padding: 6px;
        }

        th {
            background-color: #f3f3f3;
        }
    </style>
</head>

<body>

    <h2> Product Transaction</h2>
    <p>Generated At {{ now()->format('d M Y H:i') }}</p>

    <table>
        <thead>
            <tr>
                <th>
                    TRX ID
                </th>
                <th>
                    Customer
                </th>
                <th>
                    Email
                </th>
                <th>
                    Total
                </th>

                <th>
                    Promo
                </th>

                <th>
                    Paid
                </th>

                <th>
                    Date
                </th>
            </tr>

        <tbody>
            @foreach($transaction as $trx)
                    <tr>
                        <td>{{ $trx->booking_trx_id }}</td>
                        <td>{{ $trx->name }}</td>
                        <td>{{ $trx->email }}</td>
                        <td>
                            Rp {{ number_format($trx->grand_total_amount, 0, ',', '.') }}
                        </td>
                        <td>
                            {{ $trx->promoCode?->discount_amount
                ? 'Rp ' . number_format($trx->promoCode->discount_amount, 0, ',', '.')
                : 'No Promo'
                            }}
                        </td>
                        <td>{{ $trx->is_paid ? 'Paid' : 'Pending' }}</td>
                        <td>{{ $trx->created_at->format('d M Y') }}</td>
                    </tr>
            @endforeach
        </tbody>
        </thead>
    </table>


</body>

</html>
