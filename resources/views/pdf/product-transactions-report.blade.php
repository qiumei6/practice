<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Product Transaction Report</title>

    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #111;
        }

        /* ===== HEADER ===== */
        .header {
            margin-bottom: 16px;
        }

        .header h3 {
            margin: 0;
            font-size: 16px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .header p {
            margin: 4px 0 0;
            font-size: 10px;
            color: #555;
        }

        /* ===== TABLE ===== */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background-color: #f3f4f6;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }

        th, td {
            border: 1px solid #000;
            padding: 6px;
            text-align: center;
            vertical-align: middle;
        }

        td {
            font-size: 11px;
        }

        /* ===== IMAGE ===== */
        img {
            max-width: 70px;
            max-height: 70px;
            border-radius: 4px;
            object-fit: cover;
        }

        /* ===== STATUS BADGE ===== */
        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 10px;
            font-weight: bold;
            color: #fff;
            letter-spacing: 0.3px;
        }

        .paid {
            background-color: #16a34a;
        }

        .pending {
            background-color: #dc2626;
        }

        /* ===== FOOTER ===== */
        .footer {
            margin-top: 12px;
            font-size: 9px;
            color: #555;
            text-align: right;
        }
    </style>
</head>

<body>

    <div class="header">
        <h3>Product Transaction Report</h3>
        <p>
            From: {{ $from->format('d M Y') }} <br>
            Until: {{ $until->format('d M Y') }}
        </p>
    </div>

    <table>
        <thead>
            <tr>
                <th>TRX ID</th>
                <th>Product</th>
                <th>Email</th>
                <th>Proof</th>
                <th>Total</th>
                <th>Status</th>
                <th>Date</th>
            </tr>
        </thead>

        <tbody>
            @foreach ($transactions as $trx)
                <tr>
                    <td>{{ $trx->booking_trx_id }}</td>

                    <td>
                        {{ $trx->products->name ?? '-' }}
                    </td>

                    <td>{{ $trx->email }}</td>

                    {{-- PROOF IMAGE --}}
                    <td>
                        @php
                            $proofPath = $trx->proof
                                ? storage_path('app/public/' . $trx->proof)
                                : null;
                        @endphp

                        @if ($proofPath && file_exists($proofPath))
                            <img src="{{ $proofPath }}">
                        @else
                            -
                        @endif
                    </td>

                    <td>
                        Rp {{ number_format($trx->grand_total_amount, 0, ',', '.') }}
                    </td>

                    <td>
                        <span class="badge {{ $trx->is_paid ? 'paid' : 'pending' }}">
                            {{ $trx->is_paid ? 'PAID' : 'PENDING' }}
                        </span>
                    </td>

                    <td>{{ $trx->created_at->format('d-m-Y') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Generated at {{ now()->format('d M Y H:i') }}
    </div>

</body>
</html>
