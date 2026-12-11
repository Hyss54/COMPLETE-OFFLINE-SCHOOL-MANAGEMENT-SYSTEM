<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c2735; }
        .head { text-align: center; border-bottom: 2px solid #102a4c; padding-bottom: 8px; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; text-align: left; }
        th { background: #f1f5f9; }
    </style>
</head>
<body>
@php $cur = $school->currency_code ?? 'GHS'; @endphp
<div class="head">
    <h2 style="margin:0;color:#102a4c;">{{ $school->name ?? 'School Management System' }}</h2>
    <div>STUDENT FEE STATEMENT — {{ $student->full_name }} ({{ $student->student_id_number }})</div>
</div>
<table>
    <thead><tr><th>Invoice</th><th>Period</th><th>Gross</th><th>Discount</th><th>Net</th><th>Paid</th><th>Balance</th><th>Status</th></tr></thead>
    <tbody>
    @foreach($invoices as $inv)
        <tr>
            <td>{{ $inv->invoice_no }}</td>
            <td>{{ $inv->academicYear->code }} {{ $inv->term->name }}</td>
            <td>{{ $cur }} {{ number_format((float)$inv->gross_amount, 2) }}</td>
            <td>{{ $cur }} {{ number_format((float)$inv->discount_amount, 2) }}</td>
            <td>{{ $cur }} {{ number_format((float)$inv->net_amount, 2) }}</td>
            <td>{{ $cur }} {{ number_format((float)$inv->paid_amount, 2) }}</td>
            <td><strong>{{ $cur }} {{ number_format((float)$inv->balance, 2) }}</strong></td>
            <td>{{ strtoupper($inv->status) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
</body>
</html>
