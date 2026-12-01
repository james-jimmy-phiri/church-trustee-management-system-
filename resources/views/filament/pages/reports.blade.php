<x-filament-panels::page>
    <div class="mb-6 grid gap-4 md:grid-cols-3">
        <label class="text-sm font-medium">
            Report Type
            <select wire:model.live="reportType" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                @foreach ($this->availableReportTypes() as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>

        @if (! in_array($reportType, ['pledges', 'assets'], true))
            <label class="text-sm font-medium">
                From
                <input type="date" wire:model.live="from" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
            </label>
            <label class="text-sm font-medium">
                Until
                <input type="date" wire:model.live="until" class="mt-1 block w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
            </label>
        @endif
    </div>

    @php($data = $this->getReportData())

    @if ($reportType === 'fund_statement')
        <div class="mb-4 grid gap-4 md:grid-cols-4">
            <x-filament::section heading="Opening Total">{{ \App\Support\Money::format($data['totals']['opening']) }}</x-filament::section>
            <x-filament::section heading="Period Income">{{ \App\Support\Money::format($data['totals']['income']) }}</x-filament::section>
            <x-filament::section heading="Period Expenses">{{ \App\Support\Money::format($data['totals']['expenses']) }}</x-filament::section>
            <x-filament::section heading="Closing Total">{{ \App\Support\Money::format($data['totals']['closing']) }}</x-filament::section>
        </div>

        <x-filament::section heading="Monthly Financial Statement by Fund">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2">Fund</th>
                            <th>Type</th>
                            <th class="text-right">Opening</th>
                            <th class="text-right">Income</th>
                            <th class="text-right">Expenses</th>
                            <th class="text-right">Net Transfers</th>
                            <th class="text-right">Closing Balance</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['rows'] as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 font-medium">{{ $row['fund'] }}</td>
                                <td>{{ $row['type'] }}</td>
                                <td class="text-right">{{ \App\Support\Money::format($row['opening']) }}</td>
                                <td class="text-right text-emerald-600">{{ \App\Support\Money::format($row['income']) }}</td>
                                <td class="text-right text-rose-600">{{ \App\Support\Money::format($row['expenses']) }}</td>
                                <td class="text-right">{{ \App\Support\Money::format($row['net_transfers']) }}</td>
                                <td class="text-right font-semibold">{{ \App\Support\Money::format($row['closing']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @elseif ($reportType === 'offerings')
        <div class="mb-4 grid gap-4 md:grid-cols-4">
            <x-filament::section heading="Total Offerings">{{ \App\Support\Money::format($data['totals']['total']) }}</x-filament::section>
            <x-filament::section heading="Cash">{{ \App\Support\Money::format($data['totals']['cash']) }}</x-filament::section>
            <x-filament::section heading="Mobile Money">{{ \App\Support\Money::format($data['totals']['mobile_money']) }}</x-filament::section>
            <x-filament::section heading="Pending Confirmation">{{ $data['totals']['unconfirmed'] }} of {{ $data['totals']['count'] }}</x-filament::section>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <x-filament::section heading="By Service / Sunday School Class">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left"><th class="py-2">Category</th><th class="text-right">Count</th><th class="text-right">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($data['by_category'] as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2">{{ $row['label'] }}</td>
                                <td class="text-right">{{ $row['count'] }}</td>
                                <td class="text-right font-semibold">{{ \App\Support\Money::format($row['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-filament::section>

            <x-filament::section heading="Weekly Trend">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left"><th class="py-2">Week</th><th class="text-right">Church</th><th class="text-right">Sunday School</th><th class="text-right">Total</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($data['by_week'] as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2">{{ $row['week_label'] }}</td>
                                <td class="text-right">{{ \App\Support\Money::format($row['church_service']) }}</td>
                                <td class="text-right">{{ \App\Support\Money::format($row['sunday_school']) }}</td>
                                <td class="text-right font-semibold">{{ \App\Support\Money::format($row['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-filament::section>
        </div>
    @elseif ($reportType === 'pledges')
        <div class="mb-4 grid gap-4 md:grid-cols-4">
            <x-filament::section heading="Combined Target">{{ \App\Support\Money::format($data['totals']['target']) }}</x-filament::section>
            <x-filament::section heading="Total Pledged">{{ \App\Support\Money::format($data['totals']['pledged']) }}</x-filament::section>
            <x-filament::section heading="Total Collected">{{ \App\Support\Money::format($data['totals']['collected']) }}</x-filament::section>
            <x-filament::section heading="Available Fund Balances">{{ \App\Support\Money::format($data['totals']['fund_balance']) }}</x-filament::section>
        </div>

        <x-filament::section heading="Campaign Progress">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left">
                            <th class="py-2">Campaign</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th class="text-right">Target</th>
                            <th class="text-right">Pledged</th>
                            <th class="text-right">Collected</th>
                            <th class="text-right">Fund Balance</th>
                            <th class="text-right">% of Target</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($data['campaigns'] as $row)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 font-medium">{{ $row['name'] }} @if($row['is_overdue']) <span class="text-xs text-rose-600 font-semibold">(Overdue)</span> @endif</td>
                                <td>{{ $row['due_on'] }}</td>
                                <td>{{ $row['status'] }}</td>
                                <td class="text-right">{{ \App\Support\Money::format($row['target']) }}</td>
                                <td class="text-right">{{ \App\Support\Money::format($row['pledged']) }}</td>
                                <td class="text-right text-emerald-600">{{ \App\Support\Money::format($row['collected']) }}</td>
                                <td class="text-right font-semibold">{{ \App\Support\Money::format($row['fund_balance']) }}</td>
                                <td class="text-right">{{ $row['pct'] }}%</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>

        @if ($data['overdue_commitments']->isNotEmpty())
            <x-filament::section heading="Overdue Member Commitments" class="mt-4">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b text-left"><th class="py-2">Member</th><th>Phone</th><th>Campaign</th><th>Due</th><th class="text-right">Pledged</th><th class="text-right">Paid</th><th class="text-right">Outstanding</th></tr>
                        </thead>
                        <tbody>
                            @foreach ($data['overdue_commitments'] as $row)
                                <tr class="border-b border-gray-100 dark:border-gray-800">
                                    <td class="py-2 font-medium">{{ $row['member'] }}</td>
                                    <td>{{ $row['phone'] }}</td>
                                    <td>{{ $row['campaign'] }}</td>
                                    <td>{{ $row['due_on'] }}</td>
                                    <td class="text-right">{{ \App\Support\Money::format($row['pledged']) }}</td>
                                    <td class="text-right">{{ \App\Support\Money::format($row['paid']) }}</td>
                                    <td class="text-right font-semibold text-rose-600">{{ \App\Support\Money::format($row['outstanding']) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::section>
        @endif
    @elseif ($reportType === 'expenses')
        <div class="mb-4 grid gap-4 md:grid-cols-2">
            <x-filament::section heading="By Fund">
                <table class="w-full text-sm">
                    @foreach ($data['by_fund'] as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-1">{{ $row['name'] }} ({{ $row['count'] }})</td>
                            <td class="text-right font-semibold">{{ \App\Support\Money::format($row['total']) }}</td>
                        </tr>
                    @endforeach
                </table>
            </x-filament::section>
            <x-filament::section heading="By Category (Total: {{ \App\Support\Money::format($data['total']) }})">
                <table class="w-full text-sm">
                    @foreach ($data['by_category'] as $row)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-1">{{ $row['name'] }} ({{ $row['count'] }})</td>
                            <td class="text-right font-semibold">{{ \App\Support\Money::format($row['total']) }}</td>
                        </tr>
                    @endforeach
                </table>
            </x-filament::section>
        </div>

        <x-filament::section heading="Approved Expense Register">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left"><th class="py-2">Date</th><th>Description</th><th>Category</th><th>Fund</th><th>Supplier</th><th class="text-right">Amount</th><th>Approver</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($data['entries'] as $entry)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2">{{ $entry->expense_date->format('d M Y') }}</td>
                                <td>{{ $entry->description }}</td>
                                <td>{{ $entry->category?->name ?? '—' }}</td>
                                <td>{{ $entry->fund?->name }}</td>
                                <td>{{ $entry->supplier ?? '—' }}</td>
                                <td class="text-right font-semibold">{{ \App\Support\Money::format($entry->amount) }}</td>
                                <td>{{ $entry->approvedByUser?->name ?? 'Auto' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @elseif ($reportType === 'assets')
        <div class="mb-4 grid gap-4 md:grid-cols-4">
            <x-filament::section heading="Active Assets">{{ $data['totals']['count'] }}</x-filament::section>
            <x-filament::section heading="Total Units">{{ $data['totals']['quantity'] }}</x-filament::section>
            <x-filament::section heading="Estimated Value">{{ \App\Support\Money::format($data['totals']['purchase_value']) }}</x-filament::section>
            <x-filament::section heading="Open Repairs">{{ $data['totals']['open_repairs'] }}</x-filament::section>
        </div>

        <x-filament::section heading="Asset Register">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-left"><th class="py-2">Tag</th><th>Name</th><th>Category</th><th class="text-right">Qty</th><th>Condition</th><th>Location</th><th>Custodian</th><th class="text-right">Cost</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($data['items'] as $item)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2 font-mono">{{ $item->tag }}</td>
                                <td class="font-medium">{{ $item->name }}</td>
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
            </div>
        </x-filament::section>

        @if ($data['latest_stocktake'])
            @php($stocktake = $data['latest_stocktake'])
            <x-filament::section heading="Latest Stock-Take ({{ $stocktake->taken_on->format('d M Y') }})" class="mt-4">
                <p class="text-sm text-gray-600 dark:text-gray-400">
                    Conducted by <strong>{{ $stocktake->takenByUser?->name ?? 'Trustee' }}</strong> &bull;
                    Items checked: <strong>{{ $stocktake->lines->count() }}</strong> &bull;
                    Good: <strong>{{ $stocktake->lines->where('result', 'good')->count() }}</strong> &bull;
                    Needs repair: <strong>{{ $stocktake->lines->where('result', 'needs_repair')->count() }}</strong> &bull;
                    Missing: <strong>{{ $stocktake->lines->where('result', 'missing')->count() }}</strong>
                </p>
            </x-filament::section>
        @endif
    @elseif ($reportType === 'tithing')
        <div class="mb-4 grid gap-4 md:grid-cols-4">
            <x-filament::section heading="Opening Balance">{{ \App\Support\Money::format($data['opening_balance']) }}</x-filament::section>
            <x-filament::section heading="Tithe Income">{{ \App\Support\Money::format($data['total_income']) }}</x-filament::section>
            <x-filament::section heading="Tithe Expenses">{{ \App\Support\Money::format($data['total_expenses']) }}</x-filament::section>
            <x-filament::section heading="Closing Balance">{{ \App\Support\Money::format($data['closing_balance']) }}</x-filament::section>
        </div>

        <div class="grid gap-4 md:grid-cols-2">
            <x-filament::section heading="Tithe Income">
                <table class="w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="py-2">Date</th><th>Member</th><th>Method</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                        @foreach ($data['tithes'] as $tithe)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2">{{ $tithe->received_on->format('d M Y') }}</td>
                                <td>{{ $tithe->member?->name ?? 'Confidential / Anonymous' }}</td>
                                <td>{{ $tithe->paymentMethod?->name ?? '—' }}</td>
                                <td class="text-right font-semibold">{{ \App\Support\Money::format($tithe->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-filament::section>

            <x-filament::section heading="Tithe Expenses">
                <table class="w-full text-sm">
                    <thead><tr class="border-b text-left"><th class="py-2">Date</th><th>Description</th><th>Supplier</th><th class="text-right">Amount</th></tr></thead>
                    <tbody>
                        @foreach ($data['expenses'] as $expense)
                            <tr class="border-b border-gray-100 dark:border-gray-800">
                                <td class="py-2">{{ $expense->expense_date->format('d M Y') }}</td>
                                <td>{{ $expense->description }}</td>
                                <td>{{ $expense->supplier ?? '—' }}</td>
                                <td class="text-right font-semibold text-rose-600">{{ \App\Support\Money::format($expense->amount) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </x-filament::section>
        </div>
    @endif
</x-filament-panels::page>
