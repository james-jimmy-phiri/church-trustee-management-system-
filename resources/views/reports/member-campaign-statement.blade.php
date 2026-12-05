<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pledge Statement — {{ $pledge->member?->name }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; background-color: #f1f5f9; }

        .header-table { width: 100%; background-color: #1e3a8a; }
        .header-table td { vertical-align: middle; }
        .logo-cell { padding: 16px 20px; width: 70px; }
        .logo-cell img { height: 54px; width: 54px; }
        .church-cell { padding: 16px 10px; }
        .church-name { font-size: 18px; font-weight: bold; color: #ffffff; }
        .church-tag { font-size: 9px; color: #bfdbfe; margin-top: 2px; letter-spacing: 1.2px; text-transform: uppercase; }
        .doc-meta { padding: 16px 20px 16px 0; text-align: right; }
        .doc-label { font-size: 9px; color: #93c5fd; letter-spacing: 2px; text-transform: uppercase; }
        .doc-title { font-size: 13px; font-weight: bold; color: #ffffff; margin-top: 2px; }
        .doc-date { font-size: 9.5px; color: #bfdbfe; margin-top: 2px; }

        .card {
            width: 94%;
            margin: 20px auto 0 auto;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid #2563eb;
            padding: 22px 26px 26px 26px;
        }

        .info-table { width: 100%; margin-bottom: 16px; }
        .info-table td { padding: 4px 0; vertical-align: top; width: 50%; }
        .info-label { font-size: 9px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.8px; }
        .info-value { font-size: 12px; font-weight: bold; color: #0f172a; }
        .info-sub { font-size: 10px; color: #475569; }

        table.grid { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .grid th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 8px 10px;
            text-align: left;
        }
        .grid th.r, .grid td.r { text-align: right; }
        .grid td { border: 1px solid #e2e8f0; padding: 7px 10px; font-size: 10.5px; color: #0f172a; }
        .grid tr.voided td { color: #94a3b8; text-decoration: line-through; }
        .void-badge { color: #dc2626; font-weight: bold; text-decoration: none; font-size: 9px; }

        .totals-table { width: 100%; border-collapse: collapse; }
        .totals-table td { padding: 6px 10px; font-size: 10.5px; }
        .totals-table .t-label { color: #64748b; text-transform: uppercase; font-size: 9px; letter-spacing: 0.8px; }
        .totals-table .t-value { text-align: right; font-weight: bold; color: #0f172a; }
        .totals-table .grand td { border-top: 2px solid #1e3a8a; font-size: 13px; font-weight: bold; color: #1e3a8a; }

        .footer-note {
            margin-top: 20px;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
    </style>
</head>
<body>
@php
    $member = $pledge->member;
    $campaign = $pledge->campaign;
@endphp

<table class="header-table">
    <tr>
        <td class="logo-cell">
            @if ($logo)<img src="{{ $logo }}" alt="Logo">@endif
        </td>
        <td class="church-cell">
            <div class="church-name">{{ config('church.name', 'Eagles Nest') }}</div>
            <div class="church-tag">Trustees Accounting &amp; Stewardship System</div>
        </td>
        <td class="doc-meta">
            <div class="doc-label">Pledge Payment Statement</div>
            <div class="doc-title">{{ $member?->name ?? 'Member' }}</div>
            <div class="doc-date">Generated {{ now()->format('d M Y') }}</div>
        </td>
    </tr>
</table>

<div class="card">
    <table class="info-table">
        <tr>
            <td>
                <div class="info-label">Member</div>
                <div class="info-value">{{ $member?->name ?? '—' }}</div>
                @if ($member?->phone)<div class="info-sub">{{ $member->phone }}</div>@endif
            </td>
            <td>
                <div class="info-label">Pledge Campaign</div>
                <div class="info-value">{{ $campaign?->name ?? '—' }}</div>
                <div class="info-sub">
                    {{ $campaign?->category ?? 'General' }}@if ($campaign?->due_on) · Due {{ $campaign->due_on->format('d M Y') }}@endif
                </div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <thead>
            <tr>
                <th>Date</th>
                <th>Receipt #</th>
                <th>Method</th>
                <th>Reference</th>
                <th class="r">Amount</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($payments as $p)
                <tr class="{{ $p->isVoided() ? 'voided' : '' }}">
                    <td>{{ $p->paid_on->format('d M Y') }}</td>
                    <td>{{ $p->receipt_number }}</td>
                    <td>{{ $p->paymentMethod?->name ?? '—' }}</td>
                    <td>{{ $p->reference ?? '—' }}</td>
                    <td class="r">{{ \App\Support\Money::format($p->amount) }}</td>
                    <td>
                        @if ($p->isVoided())
                            <span class="void-badge">VOID</span>
                        @else
                            Paid
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" style="text-align:center; color:#94a3b8;">No payments recorded for this commitment.</td></tr>
            @endforelse
        </tbody>
    </table>

    <table class="totals-table">
        <tr>
            <td class="t-label">Amount Pledged</td>
            <td class="t-value">{{ \App\Support\Money::format($totalPledged) }}</td>
        </tr>
        <tr>
            <td class="t-label">Total Paid</td>
            <td class="t-value">{{ \App\Support\Money::format($totalPaid) }}</td>
        </tr>
        <tr class="grand">
            <td class="t-label">Outstanding Balance</td>
            <td class="t-value">{{ \App\Support\Money::format($outstanding) }}</td>
        </tr>
    </table>

    <div class="footer-note">
        {{ config('church.name', 'Eagles Nest') }} Trustees &bull; Computer-generated statement &bull; {{ now()->format('d M Y \a\t H:i') }}
    </div>
</div>
</body>
</html>
