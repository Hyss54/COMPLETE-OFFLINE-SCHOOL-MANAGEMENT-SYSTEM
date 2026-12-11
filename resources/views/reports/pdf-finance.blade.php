<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; }
        h2, h4 { margin: 0; color: #102a4c; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 4px 6px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
    @php $cur = $school->currency_code ?? 'GHS'; @endphp
    <h2>{{ $school->name ?? 'School Management System' }}</h2>
    <h4>INSTITUTIONAL FEE BILLING &amp; BALANCES SUMMARY ({{ $cur }})</h4>
    <table>
        <thead><tr><th>Invoice</th><th>Student</th><th>Class</th><th>Net</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
        <tbody>
        @foreach($invoices as $inv)
            <tr>
                <td>{{ $inv->invoice_no }}</td><td>{{ $inv->student->full_name }}</td><td>{{ $inv->student->currentClass->name }}</td>
                <td>{{ number_format((float)$inv->net_amount, 2) }}</td><td>{{ number_format((float)$inv->paid_amount, 2) }}</td>
                <td><strong>{{ number_format((float)$inv->balance, 2) }}</strong></td><td>{{ strtoupper($inv->status) }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
