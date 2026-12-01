<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $church }} — {{ $title }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #1f2937; }
        .header { border-bottom: 2px solid #059669; padding-bottom: 8px; margin-bottom: 14px; }
        h1 { font-size: 18px; color: #065f46; margin: 0; }
        h2 { font-size: 13px; color: #374151; margin: 4px 0 0; }
        h3 { font-size: 12px; margin: 16px 0 6px; color: #111827; border-bottom: 1px solid #e5e7eb; padding-bottom: 3px; }
        .meta { font-size: 10px; color: #6b7280; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #e5e7eb; padding: 5px 7px; text-align: left; }
        th { background-color: #f9fafb; font-size: 10px; text-transform: uppercase; color: #4b5563; }
        .text-right { text-align: right; }
        .total-row { font-weight: bold; background-color: #f0fdf4; }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $church }}</h1>
        <h2>{{ $title }}</h2>
    </div>
    <div class="meta">
        @if (! in_array($reportType, ['pledges', 'assets'], true))
            Period: {{ $from }} to {{ $until }} &bull;
        @endif
        Generated: {{ now()->format('d M Y H:i') }}
    </div>

    @if ($reportType === 'fund_statement')
        <table>
            <thead>
                <tr>
                    <th>Fund</th>
                    <th>Type</th>
                    <th class="text-right">Opening</th>
                    <th class="text-right">Income</th>
                    <th class="text-right">Expenses</th>
                    <th class="text-right">Net Transfers</th>
                    <th class="text-right">Closing</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['rows'] as $row)
                    <tr>
                        <td>{{ $row['fund'] }}</td>
                        <td>{{ $row['type'] }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['opening']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['income']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['expenses']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['net_transfers']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['closing']) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="2">Totals</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['opening']) }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['income']) }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['expenses']) }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['net_transfers']) }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['closing']) }}</td>
                </tr>
            </tbody>
        </table>
    @elseif ($reportType === 'offerings')
        <h3>Summary by Service / Class</h3>
        <table>
            <thead>
                <tr><th>Category</th><th class="text-right">Count</th><th class="text-right">Cash</th><th class="text-right">Mobile Money</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
                @foreach ($data['by_category'] as $row)
                    <tr>
                        <td>{{ $row['label'] }}</td>
                        <td class="text-right">{{ $row['count'] }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['cash']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['mobile_money']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['total']) }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td>Total</td>
                    <td class="text-right">{{ $data['totals']['count'] }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['cash']) }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['mobile_money']) }}</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['totals']['total']) }}</td>
                </tr>
            </tbody>
        </table>

        <h3>Weekly Breakdown</h3>
        <table>
            <thead>
                <tr><th>Week</th><th class="text-right">Church Services</th><th class="text-right">Sunday School</th><th class="text-right">Total</th></tr>
            </thead>
            <tbody>
                @foreach ($data['by_week'] as $row)
                    <tr>
                        <td>{{ $row['week_label'] }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['church_service']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['sunday_school']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['total']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @elseif ($reportType === 'pledges')
        <h3>Campaign Progress</h3>
        <table>
            <thead>
                <tr><th>Campaign</th><th>Due</th><th>Status</th><th class="text-right">Target</th><th class="text-right">Pledged</th><th class="text-right">Collected</th><th class="text-right">Fund Balance</th><th class="text-right">%</th></tr>
            </thead>
            <tbody>
                @foreach ($data['campaigns'] as $row)
                    <tr>
                        <td>{{ $row['name'] }}{{ $row['is_overdue'] ? ' (OVERDUE)' : '' }}</td>
                        <td>{{ $row['due_on'] }}</td>
                        <td>{{ $row['status'] }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['target']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['pledged']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['collected']) }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($row['fund_balance']) }}</td>
                        <td class="text-right">{{ $row['pct'] }}%</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($data['overdue_commitments']->isNotEmpty())
            <h3>Overdue Member Commitments</h3>
            <table>
                <thead>
                    <tr><th>Member</th><th>Phone</th><th>Campaign</th><th>Due</th><th class="text-right">Pledged</th><th class="text-right">Paid</th><th class="text-right">Outstanding</th></tr>
                </thead>
                <tbody>
                    @foreach ($data['overdue_commitments'] as $row)
                        <tr>
                            <td>{{ $row['member'] }}</td>
                            <td>{{ $row['phone'] }}</td>
                            <td>{{ $row['campaign'] }}</td>
                            <td>{{ $row['due_on'] }}</td>
                            <td class="text-right">{{ \App\Support\Money::format($row['pledged']) }}</td>
                            <td class="text-right">{{ \App\Support\Money::format($row['paid']) }}</td>
                            <td class="text-right">{{ \App\Support\Money::format($row['outstanding']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    @elseif ($reportType === 'expenses')
        <table>
            <thead>
                <tr><th>Date</th><th>Description</th><th>Category</th><th>Fund</th><th>Supplier</th><th class="text-right">Qty</th><th class="text-right">Unit Cost</th><th class="text-right">Total</th><th>Approver</th></tr>
            </thead>
            <tbody>
                @foreach ($data['entries'] as $entry)
                    <tr>
                        <td>{{ $entry->expense_date->format('d M Y') }}</td>
                        <td>{{ $entry->description }}</td>
                        <td>{{ $entry->category?->name ?? '—' }}</td>
                        <td>{{ $entry->fund?->name }}</td>
                        <td>{{ $entry->supplier ?? '—' }}</td>
                        <td class="text-right">{{ $entry->quantity ?? '—' }}</td>
                        <td class="text-right">{{ $entry->unit_cost ? \App\Support\Money::format($entry->unit_cost) : '—' }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($entry->amount) }}</td>
                        <td>{{ $entry->approvedByUser?->name ?? 'Auto' }}</td>
                    </tr>
                @endforeach
                <tr class="total-row">
                    <td colspan="7">Total Approved Expenses</td>
                    <td class="text-right">{{ \App\Support\Money::format($data['total']) }}</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
    @elseif ($reportType === 'assets')
        <table>
            <thead>
                <tr><th>Tag</th><th>Item</th><th>Category</th><th class="text-right">Qty</th><th>Condition</th><th>Location</th><th>Custodian</th><th class="text-right">Purchase Cost</th></tr>
            </thead>
            <tbody>
                @foreach ($data['items'] as $item)
                    <tr>
                        <td>{{ $item->tag }}</td>
                        <td>{{ $item->name }}</td>
                        <td>{{ $item->category?->name ?? '—' }}</td>
                        <td class="text-right">{{ $item->quantity }}</td>
                        <td>{{ $item->condition->label() }}</td>
                        <td>{{ $item->location ?? '—' }}</td>
                        <td>{{ $item->custodian?->name ?? 'Unassigned' }}</td>
                        <td class="text-right">{{ $item->purchase_cost ? \App\Support\Money::format($item->purchase_cost) : '—' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($data['latest_stocktake'])
            @php($stocktake = $data['latest_stocktake'])
            <h3>Latest Stock-Take ({{ $stocktake->taken_on->format('d M Y') }})</h3>
            <p>
                Conducted by: <strong>{{ $stocktake->takenByUser?->name ?? 'Trustee' }}</strong> &bull;
                Items checked: <strong>{{ $stocktake->lines->count() }}</strong> &bull;
                Good: <strong>{{ $stocktake->lines->where('result', 'good')->count() }}</strong> &bull;
                Needs repair: <strong>{{ $stocktake->lines->where('result', 'needs_repair')->count() }}</strong> &bull;
                Missing: <strong>{{ $stocktake->lines->where('result', 'missing')->count() }}</strong>
            </p>
        @endif
    @elseif ($reportType === 'tithing')
        <p><strong>Opening Balance:</strong> {{ \App\Support\Money::format($data['opening_balance']) }} &bull;
           <strong>Tithe Income:</strong> {{ \App\Support\Money::format($data['total_income']) }} &bull;
           <strong>Tithe Expenses:</strong> {{ \App\Support\Money::format($data['total_expenses']) }} &bull;
           <strong>Closing Balance:</strong> {{ \App\Support\Money::format($data['closing_balance']) }}</p>
        <h3>Tithe Income</h3>
        <table>
            <thead><tr><th>Date</th><th>Member</th><th>Method</th><th class="text-right">Amount</th></tr></thead>
            <tbody>
                @foreach ($data['tithes'] as $tithe)
                    <tr>
                        <td>{{ $tithe->received_on->format('d M Y') }}</td>
                        <td>{{ $tithe->member?->name ?? 'Confidential / Anonymous' }}</td>
                        <td>{{ $tithe->paymentMethod?->name ?? '—' }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($tithe->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
        <h3>Tithe Expenses</h3>
        <table>
            <thead><tr><th>Date</th><th>Description</th><th>Supplier</th><th class="text-right">Amount</th></tr></thead>
            <tbody>
                @foreach ($data['expenses'] as $expense)
                    <tr>
                        <td>{{ $expense->expense_date->format('d M Y') }}</td>
                        <td>{{ $expense->description }}</td>
                        <td>{{ $expense->supplier ?? '—' }}</td>
                        <td class="text-right">{{ \App\Support\Money::format($expense->amount) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</body>
</html>
