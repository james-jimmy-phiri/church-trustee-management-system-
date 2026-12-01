<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $payment->receipt_number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 13px; }
        .void { color: #b91c1c; font-weight: bold; }
        table { width: 100%; margin-top: 16px; }
        td { padding: 4px 0; }
    </style>
</head>
<body>
    <h1>{{ config('church.name') }}</h1>
    <h2>Pledge payment receipt</h2>
    @if ($payment->isVoided())
        <p class="void">VOID — {{ $payment->void_reason }}</p>
    @endif
    <table>
        <tr><td>Receipt</td><td>{{ $payment->receipt_number }}{{ $payment->isVoided() ? ' (VOID)' : '' }}</td></tr>
        <tr><td>Date</td><td>{{ $payment->paid_on->toDateString() }}</td></tr>
        <tr><td>Member</td><td>{{ $payment->memberPledge->member->name }}</td></tr>
        <tr><td>Campaign</td><td>{{ $payment->memberPledge->campaign->name }}</td></tr>
        <tr><td>Amount</td><td>{{ \App\Support\Money::format($payment->amount) }}</td></tr>
        <tr><td>Method</td><td>{{ $payment->paymentMethod?->name }}</td></tr>
        <tr><td>Reference</td><td>{{ $payment->reference }}</td></tr>
        <tr><td>Total pledged</td><td>{{ \App\Support\Money::format($payment->memberPledge->pledged_amount) }}</td></tr>
        <tr><td>Total paid</td><td>{{ \App\Support\Money::format($payment->memberPledge->totalPaid()) }}</td></tr>
        <tr><td>Outstanding</td><td>{{ \App\Support\Money::format($payment->memberPledge->outstanding()) }}</td></tr>
    </table>
</body>
</html>
