<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Pledge Statement — {{ $member->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 11px;
            color: #1f2937;
            line-height: 1.5;
        }
        .header {
            border-bottom: 2px solid #059669;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }
        .church-name {
            font-size: 20px;
            font-weight: bold;
            color: #065f46;
            margin: 0;
        }
        .doc-title {
            font-size: 14px;
            color: #374151;
            margin-top: 4px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 16px;
        }
        .meta-table td {
            vertical-align: top;
            padding: 2px 0;
        }
        .summary-box {
            background-color: #f0fdf4;
            border: 1px solid #bbf7d0;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 20px;
        }
        .summary-table {
            width: 100%;
        }
        .summary-table td {
            text-align: center;
        }
        .summary-label {
            font-size: 10px;
            color: #047857;
            text-transform: uppercase;
            font-weight: bold;
        }
        .summary-value {
            font-size: 15px;
            font-weight: bold;
            color: #065f46;
            margin-top: 2px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #111827;
            border-bottom: 1px solid #e5e7eb;
            padding-bottom: 4px;
            margin-top: 18px;
            margin-bottom: 8px;
            text-transform: uppercase;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        table.data-table th {
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
            padding: 6px 8px;
            font-size: 10px;
            text-transform: uppercase;
            text-align: left;
            color: #4b5563;
        }
        table.data-table td {
            border: 1px solid #e5e7eb;
            padding: 6px 8px;
            font-size: 10.5px;
        }
        .text-right {
            text-align: right;
        }
        .text-center {
            text-align: center;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-completed {
            background-color: #d1fae5;
            color: #065f46;
        }
        .badge-active {
            background-color: #fef3c7;
            color: #92400e;
        }
        .footer {
            margin-top: 28px;
            border-top: 1px solid #e5e7eb;
            padding-top: 10px;
            font-size: 10px;
            color: #6b7280;
            text-align: center;
        }
    </style>
</head>
<body>
    <div class="header">
        <table style="width: 100%;">
            <tr>
                <td>
                    <h1 class="church-name">{{ $churchName }}</h1>
                    <div class="doc-title">Member Pledge & Giving Statement</div>
                </td>
                <td class="text-right" style="vertical-align: bottom;">
                    <span style="color: #6b7280; font-size: 10px;">Date Generated: {{ now()->format('d M Y, H:i') }}</span>
                </td>
            </tr>
        </table>
    </div>

    <table class="meta-table">
        <tr>
            <td style="width: 50%;">
                <strong>Member Name:</strong> {{ $member->name }}<br>
                @if($member->phone)
                    <strong>Phone:</strong> {{ $member->phone }}<br>
                @endif
                @if($member->email)
                    <strong>Email:</strong> {{ $member->email }}<br>
                @endif
            </td>
            <td style="width: 50%;" class="text-right">
                <strong>Member Status:</strong> {{ $member->is_guest ? 'Guest' : 'Regular Member' }}<br>
                <strong>Currency:</strong> {{ $currency }}<br>
            </td>
        </tr>
    </table>

    <div class="summary-box">
        <table class="summary-table">
            <tr>
                <td style="width: 33%;">
                    <div class="summary-label">Total Pledged</div>
                    <div class="summary-value">{{ \App\Support\Money::format($totalPledged) }}</div>
                </td>
                <td style="width: 34%; border-left: 1px solid #bbf7d0; border-right: 1px solid #bbf7d0;">
                    <div class="summary-label">Total Paid to Date</div>
                    <div class="summary-value" style="color: #047857;">{{ \App\Support\Money::format($totalPaid) }}</div>
                </td>
                <td style="width: 33%;">
                    <div class="summary-label">Total Outstanding</div>
                    <div class="summary-value" style="color: {{ $totalOutstanding > 0 ? '#b91c1c' : '#047857' }};">
                        {{ \App\Support\Money::format($totalOutstanding) }}
                    </div>
                </td>
            </tr>
        </table>
    </div>

    <div class="section-title">Campaign Commitments Summary</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Pledge Campaign</th>
                <th>Due Date</th>
                <th class="text-right">Pledged Amount</th>
                <th class="text-right">Total Paid</th>
                <th class="text-right">Outstanding</th>
                <th class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($member->pledges->whereNull('voided_at') as $pledge)
                @php
                    $paid = (float) $pledge->totalPaid();
                    $pledged = (float) $pledge->pledged_amount;
                    $diff = max(0, $pledged - $paid);
                    $isComplete = $diff <= 0.001;
                @endphp
                <tr>
                    <td><strong>{{ $pledge->campaign->name }}</strong></td>
                    <td>{{ $pledge->campaign->due_on ? $pledge->campaign->due_on->format('d M Y') : 'Ongoing' }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($pledged) }}</td>
                    <td class="text-right" style="color: #047857;">{{ \App\Support\Money::format($paid) }}</td>
                    <td class="text-right" style="font-weight: bold; color: {{ $diff > 0 ? '#b91c1c' : '#047857' }};">
                        {{ \App\Support\Money::format($diff) }}
                    </td>
                    <td class="text-center">
                        @if ($isComplete)
                            <span class="badge badge-completed">Completed</span>
                        @else
                            <span class="badge badge-active">Active</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 12px; color: #6b7280;">No pledge commitments recorded for this member.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-title">Instalment Payment History</div>
    <table class="data-table">
        <thead>
            <tr>
                <th>Date</th>
                <th>Receipt #</th>
                <th>Campaign</th>
                <th>Method</th>
                <th>Reference</th>
                <th class="text-right">Amount Paid</th>
            </tr>
        </thead>
        <tbody>
            @php $allPayments = $member->pledges->whereNull('voided_at')->flatMap->payments->whereNull('voided_at')->sortByDesc('paid_on'); @endphp
            @forelse ($allPayments as $payment)
                <tr>
                    <td>{{ $payment->paid_on->format('d M Y') }}</td>
                    <td><strong>{{ $payment->receipt_number }}</strong></td>
                    <td>{{ $payment->memberPledge->campaign->name }}</td>
                    <td>{{ $payment->paymentMethod?->name ?? 'Cash' }}</td>
                    <td>{{ $payment->reference ?: '—' }}</td>
                    <td class="text-right" style="font-weight: bold;">{{ \App\Support\Money::format($payment->amount) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 12px; color: #6b7280;">No payments recorded yet.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        "Each of you should give what you have decided in your heart to give, not reluctantly or under compulsion, for God loves a cheerful giver." — 2 Corinthians 9:7<br>
        <strong>{{ $churchName }} Trustees Management System</strong> &bull; Official Record
    </div>
</body>
</html>
