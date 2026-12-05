<?php

namespace App\Services;

use App\Enums\FundTransactionDirection;
use App\Enums\FundType;
use App\Enums\MaintenanceStatus;
use App\Enums\OfferingType;
use App\Enums\PledgeCampaignStatus;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\FundTransaction;
use App\Models\InventoryItem;
use App\Models\InventoryStocktake;
use App\Models\MemberPledge;
use App\Models\Offering;
use App\Models\PledgeCampaign;
use App\Models\Tithe;
use App\Models\TitheExpense;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    /**
     * Monthly / period statement by fund using the append-only ledger.
     *
     * @return array{rows: Collection<int, array<string, mixed>>, totals: array<string, float>}
     */
    public function fundStatement(CarbonInterface $from, CarbonInterface $until): array
    {
        $fromDate = $from->toDateString();
        $untilDate = $until->toDateString();

        $funds = Fund::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $rows = $funds->map(function (Fund $fund) use ($fromDate, $untilDate): array {
            $openingCredits = (float) FundTransaction::query()
                ->where('fund_id', $fund->id)
                ->whereDate('txn_date', '<', $fromDate)
                ->where('direction', FundTransactionDirection::Credit)
                ->sum('amount');

            $openingDebits = (float) FundTransaction::query()
                ->where('fund_id', $fund->id)
                ->whereDate('txn_date', '<', $fromDate)
                ->where('direction', FundTransactionDirection::Debit)
                ->sum('amount');

            $opening = round($openingCredits - $openingDebits, 2);

            $periodTxns = FundTransaction::query()
                ->where('fund_id', $fund->id)
                ->whereDate('txn_date', '>=', $fromDate)
                ->whereDate('txn_date', '<=', $untilDate)
                ->get();

            $income = 0.0;
            $expenses = 0.0;
            $netTransfers = 0.0;

            foreach ($periodTxns as $txn) {
                $amount = (float) $txn->amount;
                $isCredit = $txn->direction === FundTransactionDirection::Credit;

                if ($txn->source_type === 'fund_transfer') {
                    $netTransfers += $isCredit ? $amount : -$amount;
                } elseif ($txn->source_type === 'expense') {
                    $expenses += $isCredit ? -$amount : $amount;
                } else {
                    $income += $isCredit ? $amount : -$amount;
                }
            }

            $income = round($income, 2);
            $expenses = round($expenses, 2);
            $netTransfers = round($netTransfers, 2);
            $closing = round($opening + $income - $expenses + $netTransfers, 2);

            return [
                'fund' => $fund->name,
                'type' => $fund->type->label(),
                'opening' => $opening,
                'income' => $income,
                'expenses' => $expenses,
                'net_transfers' => $netTransfers,
                'closing' => $closing,
            ];
        });

        return [
            'rows' => $rows,
            'totals' => [
                'opening' => round($rows->sum('opening'), 2),
                'income' => round($rows->sum('income'), 2),
                'expenses' => round($rows->sum('expenses'), 2),
                'net_transfers' => round($rows->sum('net_transfers'), 2),
                'closing' => round($rows->sum('closing'), 2),
            ],
        ];
    }

    /**
     * Weekly offering summary and service/class breakdown.
     *
     * @return array<string, mixed>
     */
    public function offeringSummary(CarbonInterface $from, CarbonInterface $until): array
    {
        $offerings = Offering::query()
            ->with('churchService')
            ->whereDate('service_date', '>=', $from->toDateString())
            ->whereDate('service_date', '<=', $until->toDateString())
            ->orderBy('service_date')
            ->get();

        $byServiceOrClass = $offerings->groupBy(function (Offering $offering): string {
            if ($offering->type === OfferingType::SundaySchool) {
                return 'Sunday School — '.($offering->sunday_school_class?->label() ?? 'Unspecified');
            }

            return 'Church Service — '.($offering->churchService?->name ?? 'General');
        })->map(fn (Collection $group, string $label): array => [
            'label' => $label,
            'count' => $group->count(),
            'total' => round((float) $group->sum('amount'), 2),
        ])->values();

        $byWeek = $offerings->groupBy(fn (Offering $offering) => $offering->service_date->startOfWeek()->format('Y-m-d'))
            ->map(fn (Collection $group, string $weekStart): array => [
                'week_label' => 'Week of '.Carbon::parse($weekStart)->format('d M Y'),
                'church_service' => round((float) $group->where('type', OfferingType::ChurchService)->sum('amount'), 2),
                'sunday_school' => round((float) $group->where('type', OfferingType::SundaySchool)->sum('amount'), 2),
                'total' => round((float) $group->sum('amount'), 2),
            ])->values();

        return [
            'entries' => $offerings,
            'by_category' => $byServiceOrClass,
            'by_week' => $byWeek,
            'totals' => [
                'count' => $offerings->count(),
                'church_service' => round((float) $offerings->where('type', OfferingType::ChurchService)->sum('amount'), 2),
                'sunday_school' => round((float) $offerings->where('type', OfferingType::SundaySchool)->sum('amount'), 2),
                'total' => round((float) $offerings->sum('amount'), 2),
            ],
        ];
    }

    /**
     * Pledge campaigns progress and overdue commitments.
     *
     * @return array<string, mixed>
     */
    public function pledgeProgress(bool $includeDonorDetails = true): array
    {
        $campaigns = PledgeCampaign::query()
            ->with(['fund', 'memberPledges' => fn ($q) => $q->whereNull('voided_at')->with('member')])
            ->whereNull('voided_at')
            ->orderByDesc('opened_on')
            ->get();

        $campaignIds = $campaigns->modelKeys();
        $pledgedTotals = PledgeCampaign::pledgedTotals($campaignIds);
        $collectedTotals = PledgeCampaign::collectedTotals($campaignIds);
        $fundBalances = Fund::balanceMap(
            $campaigns->pluck('fund_id')->filter()->unique()->values()->all()
        );

        $campaignRows = $campaigns->map(function (PledgeCampaign $campaign) use ($pledgedTotals, $collectedTotals, $fundBalances): array {
            $target = (float) $campaign->target_amount;
            $pledged = $pledgedTotals[$campaign->id] ?? 0.0;
            $collected = $collectedTotals[$campaign->id] ?? 0.0;
            $balance = $fundBalances[$campaign->fund_id] ?? 0.0;
            $pct = $target > 0 ? round(($collected / $target) * 100, 1) : 0.0;
            $isOverdue = $campaign->status === PledgeCampaignStatus::Open
                && $campaign->due_on
                && $campaign->due_on->isPast()
                && $collected < $target;

            return [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'category' => $campaign->category ?? 'General',
                'due_on' => $campaign->due_on?->format('d M Y') ?? 'Ongoing',
                'status' => $campaign->status->label(),
                'target' => $target,
                'pledged' => $pledged,
                'collected' => $collected,
                'fund_balance' => $balance,
                'pct' => $pct,
                'is_overdue' => $isOverdue,
            ];
        });

        $overdueCommitments = collect();
        if ($includeDonorDetails) {
            $overdueCommitments = MemberPledge::query()
                ->with(['member', 'campaign'])
                ->whereNull('voided_at')
                ->whereHas('campaign', fn ($q) => $q->whereNull('voided_at')
                    ->where('status', PledgeCampaignStatus::Open)
                    ->whereNotNull('due_on')
                    ->whereDate('due_on', '<', now()->toDateString()))
                ->get()
                ->map(function (MemberPledge $pledge): array {
                    $paid = (float) $pledge->totalPaid();
                    $pledged = (float) $pledge->pledged_amount;
                    $outstanding = round(max(0, $pledged - $paid), 2);

                    return [
                        'member' => $pledge->member?->name ?? 'Unknown',
                        'phone' => $pledge->member?->phone ?? '—',
                        'campaign' => $pledge->campaign?->name ?? 'Unknown',
                        'due_on' => $pledge->campaign?->due_on?->format('d M Y') ?? '—',
                        'pledged' => $pledged,
                        'paid' => $paid,
                        'outstanding' => $outstanding,
                    ];
                })
                ->filter(fn (array $row) => $row['outstanding'] > 0)
                ->values();
        }

        return [
            'campaigns' => $campaignRows,
            'overdue_commitments' => $overdueCommitments,
            'totals' => [
                'target' => round((float) $campaignRows->sum('target'), 2),
                'pledged' => round((float) $campaignRows->sum('pledged'), 2),
                'collected' => round((float) $campaignRows->sum('collected'), 2),
                'fund_balance' => round((float) $campaignRows->sum('fund_balance'), 2),
            ],
        ];
    }

    /**
     * Approved expense register by category, fund, and supplier.
     *
     * @return array<string, mixed>
     */
    public function expenseRegister(CarbonInterface $from, CarbonInterface $until): array
    {
        $expenses = Expense::query()
            ->with(['fund', 'category', 'approvedByUser'])
            ->whereNull('voided_at')
            ->where('status', 'approved')
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $until->toDateString())
            ->orderByDesc('expense_date')
            ->get();

        $byFund = $expenses->groupBy(fn (Expense $e) => $e->fund?->name ?? 'Unspecified')
            ->map(fn (Collection $g, string $name) => [
                'name' => $name,
                'count' => $g->count(),
                'total' => round((float) $g->sum('amount'), 2),
            ])->values();

        $byCategory = $expenses->groupBy(fn (Expense $e) => $e->category?->name ?? 'Uncategorized')
            ->map(fn (Collection $g, string $name) => [
                'name' => $name,
                'count' => $g->count(),
                'total' => round((float) $g->sum('amount'), 2),
            ])->values();

        return [
            'entries' => $expenses,
            'by_fund' => $byFund,
            'by_category' => $byCategory,
            'total' => round((float) $expenses->sum('amount'), 2),
        ];
    }

    /**
     * Asset register & latest stock-take summary.
     *
     * @return array<string, mixed>
     */
    public function assetRegister(): array
    {
        $items = InventoryItem::query()
            ->with(['category', 'custodian'])
            ->withCount(['maintenanceLogs as open_repairs_count' => fn ($q) => $q->where('status', '!=', MaintenanceStatus::Resolved)])
            ->where('is_active', true)
            ->orderBy('tag')
            ->get();

        $latestStocktake = InventoryStocktake::query()
            ->with(['takenByUser', 'lines'])
            ->latest('taken_on')
            ->first();

        return [
            'items' => $items,
            'latest_stocktake' => $latestStocktake,
            'totals' => [
                'count' => $items->count(),
                'quantity' => (int) $items->sum('quantity'),
                'purchase_value' => round((float) $items->sum(fn (InventoryItem $i) => (float) ($i->purchase_cost ?? 0) * $i->quantity), 2),
                'open_repairs' => (int) $items->sum('open_repairs_count'),
            ],
        ];
    }

    /**
     * Pastor-only private tithing income and expenses report.
     *
     * @return array<string, mixed>
     */
    public function tithingReport(CarbonInterface $from, CarbonInterface $until): array
    {
        $fromDate = $from->toDateString();
        $untilDate = $until->toDateString();

        $titheFund = Fund::withoutGlobalScopes()->where('type', FundType::Tithe)->first();

        $opening = 0.0;
        $closing = 0.0;
        if ($titheFund) {
            $openCredits = (float) FundTransaction::query()
                ->where('fund_id', $titheFund->id)
                ->whereDate('txn_date', '<', $fromDate)
                ->where('direction', FundTransactionDirection::Credit)
                ->sum('amount');
            $openDebits = (float) FundTransaction::query()
                ->where('fund_id', $titheFund->id)
                ->whereDate('txn_date', '<', $fromDate)
                ->where('direction', FundTransactionDirection::Debit)
                ->sum('amount');
            $opening = round($openCredits - $openDebits, 2);

            $allCredits = (float) FundTransaction::query()
                ->where('fund_id', $titheFund->id)
                ->whereDate('txn_date', '<=', $untilDate)
                ->where('direction', FundTransactionDirection::Credit)
                ->sum('amount');
            $allDebits = (float) FundTransaction::query()
                ->where('fund_id', $titheFund->id)
                ->whereDate('txn_date', '<=', $untilDate)
                ->where('direction', FundTransactionDirection::Debit)
                ->sum('amount');
            $closing = round($allCredits - $allDebits, 2);
        }

        $tithes = Tithe::query()
            ->with(['member', 'paymentMethod'])
            ->whereNull('voided_at')
            ->whereDate('received_on', '>=', $fromDate)
            ->whereDate('received_on', '<=', $untilDate)
            ->orderByDesc('received_on')
            ->get();

        $expenses = TitheExpense::query()
            ->whereNull('voided_at')
            ->whereDate('expense_date', '>=', $fromDate)
            ->whereDate('expense_date', '<=', $untilDate)
            ->orderByDesc('expense_date')
            ->get();

        return [
            'tithes' => $tithes,
            'expenses' => $expenses,
            'opening_balance' => $opening,
            'total_income' => round((float) $tithes->sum('amount'), 2),
            'total_expenses' => round((float) $expenses->sum('amount'), 2),
            'closing_balance' => $closing,
            'live_balance' => $titheFund ? (float) $titheFund->balance() : 0.0,
        ];
    }
}
