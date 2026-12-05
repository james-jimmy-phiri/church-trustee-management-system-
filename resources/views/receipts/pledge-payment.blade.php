<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Receipt {{ $payment->receipt_number }}</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1e293b; background-color: #f1f5f9; }

        /* Header */
        .header-table { width: 100%; background-color: #1e3a8a; }
        .header-table td { vertical-align: middle; }
        .logo-cell { padding: 16px 20px; width: 70px; }
        .logo-cell img { height: 54px; width: 54px; }
        .church-cell { padding: 16px 10px; }
        .church-name { font-size: 18px; font-weight: bold; color: #ffffff; }
        .church-tag { font-size: 9px; color: #bfdbfe; margin-top: 2px; letter-spacing: 1.2px; text-transform: uppercase; }
        .doc-meta { padding: 16px 20px 16px 0; text-align: right; }
        .doc-label { font-size: 9px; color: #93c5fd; letter-spacing: 2px; text-transform: uppercase; }
        .doc-number { font-size: 13px; font-weight: bold; color: #ffffff; margin-top: 2px; }
        .doc-date { font-size: 9.5px; color: #bfdbfe; margin-top: 2px; }

        /* Card */
        .card {
            width: 94%;
            margin: 20px auto 0 auto;
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            border-top: 4px solid #2563eb;
            padding: 22px 26px 26px 26px;
        }

        /* Billed / Received From block */
        .info-table { width: 100%; margin-bottom: 18px; }
        .info-table td { padding: 4px 0; vertical-align: top; width: 50%; }
        .info-label { font-size: 9px; color: #94a3b8; text-transform: uppercase; letter-spacing: 0.8px; }
        .info-value { font-size: 12px; font-weight: bold; color: #0f172a; }
        .info-sub { font-size: 10px; color: #475569; }

        /* Line items table (quote style) */
        table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .items th {
            background-color: #1e3a8a;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            padding: 8px 10px;
            text-align: left;
        }
        .items th.r, .items td.r { text-align: right; }
        .items th.c, .items td.c { text-align: center; }
        .items td { border: 1px solid #e2e8f0; padding: 8px 10px; font-size: 10.5px; color: #0f172a; }
        .items .desc-sub { font-size: 9px; color: #64748b; margin-top: 2px; }

        /* Totals */
        .totals-wrap { width: 100%; }
        .totals-table { width: 45%; margin-left: 55%; border-collapse: collapse; }
        .totals-table td { padding: 6px 10px; font-size: 10.5px; }
        .totals-table .t-label { color: #64748b; text-transform: uppercase; font-size: 9px; letter-spacing: 0.8px; text-align: right; }
        .totals-table .t-value { text-align: right; font-weight: bold; color: #0f172a; }
        .totals-table .grand td { border-top: 2px solid #1e3a8a; font-size: 14px; font-weight: bold; color: #1e3a8a; }

        /* Terms */
        .terms {
            margin-top: 18px;
            border-top: 1px solid #e2e8f0;
            padding-top: 10px;
        }
        .terms-title { font-size: 9px; font-weight: bold; color: #64748b; letter-spacing: 1.2px; text-transform: uppercase; margin-bottom: 5px; }
        .terms p { font-size: 9.5px; color: #64748b; line-height: 1.5; }

        .thanks {
            text-align: center;
            font-size: 11px;
            color: #1e3a8a;
            font-weight: bold;
            margin: 14px 0 16px 0;
        }

        /* Signatures */
        .sign-table { width: 100%; margin-top: 24px; }
        .sign-table td { width: 33%; text-align: center; vertical-align: bottom; }
        .sign-line { border-top: 1px solid #94a3b8; padding-top: 5px; font-size: 9px; color: #64748b; }

        .generated {
            text-align: center;
            font-size: 8.5px;
            color: #94a3b8;
            margin-top: 20px;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }

        .void-stamp {
            position: absolute;
            top: 120px;
            left: 50%;
            margin-left: -85px;
            width: 170px;
            border: 3px solid #dc2626;
            color: #dc2626;
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 4px;
            text-align: center;
            padding: 6px 0;
            opacity: 0.85;
        }
        .void-reason {
            background-color: #fef2f2;
            border: 1px solid #fecaca;
            color: #b91c1c;
            font-size: 10px;
            padding: 8px 12px;
            margin-bottom: 14px;
            text-align: center;
        }
    </style>
</head>
<body>
@php
    $member = $payment->memberPledge?->member;
    $campaign = $payment->memberPledge?->campaign;
    $isVoided = $payment->isVoided();
@endphp

@if ($isVoided)
    <div class="void-stamp">VOID</div>
@endif

{{-- Header --}}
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
            <div class="doc-label">Official Receipt</div>
            <div class="doc-number">{{ $payment->receipt_number }}{{ $isVoided ? ' (VOID)' : '' }}</div>
            <div class="doc-date">{{ $payment->paid_on->format('d M Y') }}</div>
        </td>
    </tr>
</table>

<div class="card">
    @if ($isVoided)
        <div class="void-reason">
            <strong>This receipt has been voided.</strong><br>
            Reason: {{ $payment->void_reason }}
        </div>
    @endif

    {{-- Received From / Billed To --}}
    <table class="info-table">
        <tr>
            <td>
                <div class="info-label">Received From</div>
                <div class="info-value">{{ $member?->name ?? 'Valued Member' }}</div>
                @if ($member?->phone)<div class="info-sub">{{ $member->phone }}</div>@endif
            </td>
            <td>
                <div class="info-label">Pledge Campaign</div>
                <div class="info-value">{{ $campaign?->name ?? 'General' }}</div>
                <div class="info-sub">
                    @if ($campaign?->category){{ $campaign->category }}@endif
                    @if ($campaign?->due_on) · Due {{ $campaign->due_on->format('d M Y') }}@endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Line items --}}
    <table class="items">
        <thead>
            <tr>
                <th style="width: 46%;">Description</th>
                <th class="c" style="width: 12%;">Qty</th>
                <th class="r" style="width: 21%;">Unit Price</th>
                <th class="r" style="width: 21%;">Amount</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    Pledge instalment payment
                    <div class="desc-sub">
                        {{ $payment->paid_on->format('d M Y') }}@if ($payment->paymentMethod?->name) · {{ $payment->paymentMethod->name }}@endif@if ($payment->reference) · Ref: {{ $payment->reference }}@endif
                    </div>
                </td>
                <td class="c">1</td>
                <td class="r">{{ \App\Support\Money::format($payment->amount) }}</td>
                <td class="r">{{ \App\Support\Money::format($payment->amount) }}</td>
            </tr>
        </tbody>
    </table>

    {{-- Totals --}}
    <div class="totals-wrap">
        <table class="totals-table">
            <tr>
                <td class="t-label">Subtotal</td>
                <td class="t-value">{{ \App\Support\Money::format($payment->amount) }}</td>
            </tr>
            <tr class="grand">
                <td class="t-label">Total Paid</td>
                <td class="t-value">{{ \App\Support\Money::format($payment->amount) }}</td>
            </tr>
        </table>
    </div>

    {{-- Terms --}}
    <div class="terms">
        <div class="terms-title">Terms &amp; Conditions</div>
        <p>
            1. This receipt confirms payment received towards the named pledge campaign and is issued for record purposes only.<br>
            2. Payments are non-refundable unless the campaign is officially cancelled by the trustees.<br>
            3. Please retain this receipt together with your pledge card for your records.
        </p>
    </div>

    <div class="thanks">Thank You For Your Faithful Stewardship!</div>

    {{-- Signatures --}}
    <table class="sign-table">
        <tr>
            <td><div class="sign-line">Received By (Member)</div></td>
            <td><div class="sign-line">Treasurer / Trustee</div></td>
            <td><div class="sign-line">Pastor / Overseer</div></td>
        </tr>
    </table>

    <div class="generated">
        Generated electronically on {{ now()->format('d M Y \a\t H:i') }} &bull;
        {{ config('church.name', 'Eagles Nest') }} Trustees &bull; This is a computer-generated receipt.
    </div>
</div>
</body>
</html>
