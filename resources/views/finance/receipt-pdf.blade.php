<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1c2735; }
        .head { text-align: center; border-bottom: 2px solid #102a4c; padding-bottom: 8px; margin-bottom: 12px; }
        .head h2 { margin: 0; color: #102a4c; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 8px; text-align: left; }
        th { background: #f1f5f9; width: 38%; }
        .void { color: #b91c1c; border: 2px solid #b91c1c; padding: 4px; text-align: center; font-weight: bold; margin-bottom: 10px; }
    </style>
</head>
<body>
@php $cur = $school->currency_code ?? 'GHS'; $pay = $receipt->payment; @endphp
@if($receipt->is_void)
    <div class="void">VOIDED RECEIPT — {{ $receipt->void_reason }}</div>
@endif
<div class="head">
    <h2>{{ $school->name ?? 'School Management System' }}</h2>
    <div>{{ $school->address ?? '' }} &middot; {{ $school->phone ?? '' }}</div>
    <h4 style="margin:6px 0 0;">OFFICIAL FEE PAYMENT RECEIPT</h4>
</div>
<table>
    <tr><th>Receipt No</th><td><strong>{{ $receipt->receipt_no }}</strong></td></tr>
    <tr><th>Transaction Ref</th><td>{{ $pay->transaction_ref }}</td></tr>
    <tr><th>Student</th><td>{{ $pay->student->full_name }} ({{ $pay->student->student_id_number }})</td></tr>
    <tr><th>Class</th><td>{{ $pay->student->currentClass->name }}</td></tr>
    <tr><th>Invoice No</th><td>{{ $pay->invoice->invoice_no }}</td></tr>
    <tr><th>Payment Date</th><td>{{ $pay->payment_date->format('d M Y') }}</td></tr>
    <tr><th>Method</th><td>{{ $pay->paymentMethod->name }} {{ $pay->external_reference ? "({$pay->external_reference})" : '' }}</td></tr>
    <tr><th>Amount Paid</th><td><strong>{{ $cur }} {{ number_format((float)$pay->amount, 2) }}</strong></td></tr>
    <tr><th>Remaining Balance</th><td>{{ $cur }} {{ number_format((float)$pay->invoice->balance, 2) }}</td></tr>
</table>
<p style="font-size:10px;">Received By: {{ $receipt->issuer->full_name }} &middot; Issued: {{ $receipt->issued_at->format('d M Y H:i') }}</p>
</body>
</html>
