<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseStatus;
use App\Enums\FundType;
use App\Enums\MaintenanceStatus;
use App\Enums\OfferingType;
use App\Enums\PledgeCampaignStatus;
use App\Models\Expense;
use App\Models\Fund;
use App\Models\InventoryMaintenanceLog;
use App\Models\Offering;
use App\Models\PledgeCampaign;
use App\Services\BackupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;

class DashboardController extends Controller
{
    public function __invoke(Request $request, BackupService $backups): Response
    {
        $user = $request->user();

        if (! $user->canSeeFinances()) {
            $backupList = $backups->listBackups();
            $latestBackup = $backupList->first();

            return Inertia::render('Dashboard', [
                'mode' => 'system',
                'systemStats' => [
                    'failed_jobs' => Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0,
                    'queued_jobs' => Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0,
                    'backup_count' => $backupList->count(),
                    'latest_backup' => $latestBackup ? $latestBackup['modified_at']->diffForHumans() : 'None yet',
                    'app_env' => config('app.env'),
                ],
                'recentActivities' => $user->can('audit.view')
                    ? Activity::query()->with('causer')->latest('created_at')->limit(10)->get()->map(fn (Activity $a) => [
                        'id' => $a->id,
                        'description' => $a->description,
                        'user' => $a->causer?->name ?? 'System',
                        'subject_type' => $a->subject_type,
                        'created_at' => $a->created_at?->diffForHumans(),
                    ])
                    : [],
            ]);
        }

        $fundsCollection = Fund::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        $balances = Fund::balanceMap($fundsCollection->modelKeys());

        $generalFund = $fundsCollection->firstWhere('type', FundType::General);
        $sundaySchoolFund = $fundsCollection->firstWhere('type', FundType::SundaySchool);

        $churchServiceBalance = $generalFund ? ($balances[$generalFund->id] ?? 0.0) : 0.0;
        $sundaySchoolBalance = $sundaySchoolFund ? ($balances[$sundaySchoolFund->id] ?? 0.0) : 0.0;
        $totalOfferingBalance = round($churchServiceBalance + $sundaySchoolBalance, 2);

        $activePledgesQuery = PledgeCampaign::query()
            ->whereNull('voided_at')
            ->where('status', PledgeCampaignStatus::Open);

        $activePledgesCount = (clone $activePledgesQuery)->count();
        $activePledgesTarget = (float) (clone $activePledgesQuery)->sum('target_amount');

        $monthStart = now()->startOfMonth()->toDateString();
        $monthEnd = now()->endOfMonth()->toDateString();

        $thisMonthExpenses = (float) Expense::query()
            ->whereNull('voided_at')
            ->where('status', ExpenseStatus::Approved)
            ->whereDate('expense_date', '>=', $monthStart)
            ->whereDate('expense_date', '<=', $monthEnd)
            ->sum('amount');

        $thisMonthExpensesCount = Expense::query()
            ->whereNull('voided_at')
            ->where('status', ExpenseStatus::Approved)
            ->whereDate('expense_date', '>=', $monthStart)
            ->whereDate('expense_date', '<=', $monthEnd)
            ->count();

        $funds = $fundsCollection->map(fn (Fund $fund) => [
            'id' => $fund->id,
            'name' => $fund->name,
            'type' => $fund->type->label(),
            'type_value' => $fund->type->value,
            'is_restricted' => (bool) $fund->is_restricted,
            'balance' => $balances[$fund->id] ?? 0.0,
        ])->values();

        $recentOfferings = Offering::query()
            ->with('churchService')
            ->orderByDesc('service_date')
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn (Offering $o) => [
                'id' => $o->id,
                'service_date' => $o->service_date->toDateString(),
                'day_of_week' => $o->day_of_week,
                'type' => $o->type->value,
                'category_label' => $o->type === OfferingType::SundaySchool
                    ? 'Sunday School · '.($o->sunday_school_class?->label() ?? 'General')
                    : ($o->churchService?->name ?? 'Church Service'),
                'description' => $o->description,
                'amount' => (float) $o->amount,
            ]);

        $recentExpenses = Expense::query()
            ->with(['fund', 'category'])
            ->whereNull('voided_at')
            ->orderByDesc('expense_date')
            ->orderByDesc('created_at')
            ->limit(8)
            ->get()
            ->map(fn (Expense $e) => [
                'id' => $e->id,
                'expense_date' => $e->expense_date->toDateString(),
                'description' => $e->description,
                'fund_name' => $e->fund?->name ?? 'General',
                'category_name' => $e->category?->name ?? 'Uncategorized',
                'supplier' => $e->supplier,
                'amount' => (float) $e->amount,
                'status' => $e->status->value,
                'status_label' => $e->status->label(),
            ]);

        $chartStart = now()->startOfMonth()->subMonths(5)->toDateString();
        $offeringsForCharts = Offering::query()
            ->whereDate('service_date', '>=', $chartStart)
            ->get(['service_date', 'type', 'amount']);
        $expensesForCharts = Expense::query()
            ->whereNull('voided_at')
            ->where('status', ExpenseStatus::Approved)
            ->whereDate('expense_date', '>=', $chartStart)
            ->get(['expense_date', 'amount']);

        return Inertia::render('Dashboard', [
            'mode' => 'finance',
            'kpis' => [
                'total_offering_balance' => $totalOfferingBalance,
                'church_service_balance' => $churchServiceBalance,
                'sunday_school_balance' => $sundaySchoolBalance,
                'active_pledges_count' => $activePledgesCount,
                'active_pledges_target' => $activePledgesTarget,
                'this_month_expenses' => $thisMonthExpenses,
                'this_month_expenses_count' => $thisMonthExpensesCount,
                'month_label' => now()->format('F Y'),
            ],
            'charts' => [
                'offerings' => [
                    'weekly' => $this->weeklyOfferingsSeries(8, $offeringsForCharts),
                    'monthly' => $this->monthlyOfferingsSeries(6, $offeringsForCharts),
                ],
                'expenses' => [
                    'weekly' => $this->weeklyExpensesSeries(8, $expensesForCharts),
                    'monthly' => $this->monthlyExpensesSeries(6, $expensesForCharts),
                ],
            ],
            'funds' => $funds,
            'recentOfferings' => $recentOfferings,
            'recentExpenses' => $recentExpenses,
            'alerts' => [
                'overdue_campaigns' => PledgeCampaign::query()
                    ->whereNull('voided_at')
                    ->where('status', PledgeCampaignStatus::Open)
                    ->whereNotNull('due_on')
                    ->whereDate('due_on', '<', now())
                    ->count(),
                'open_repairs' => InventoryMaintenanceLog::query()
                    ->where('status', '!=', MaintenanceStatus::Resolved)
                    ->count(),
                'pending_expenses' => $user->can('expenses.approve')
                    ? Expense::query()
                        ->whereNull('voided_at')
                        ->whereIn('status', [ExpenseStatus::PendingApproval, ExpenseStatus::PendingOverride])
                        ->count()
                    : 0,
            ],
        ]);
    }

    /**
     * @return array<int, array{label: string, church_service: float, sunday_school: float, total: float}>
     */
    private function weeklyOfferingsSeries(int $weeks, $offerings): array
    {
        $start = now()->startOfWeek()->subWeeks($weeks - 1);
        $offerings = $offerings->filter(fn (Offering $o) => $o->service_date->gte($start));

        $series = [];
        for ($i = 0; $i < $weeks; $i++) {
            $weekStart = (clone $start)->addWeeks($i);
            $weekEnd = (clone $weekStart)->endOfWeek();

            $inWeek = $offerings->filter(fn (Offering $o) => $o->service_date->between($weekStart, $weekEnd));
            $church = round((float) $inWeek->where('type', OfferingType::ChurchService)->sum('amount'), 2);
            $sunday = round((float) $inWeek->where('type', OfferingType::SundaySchool)->sum('amount'), 2);

            $series[] = [
                'label' => $weekStart->format('d M'),
                'full_label' => 'Week of '.$weekStart->format('d M Y'),
                'church_service' => $church,
                'sunday_school' => $sunday,
                'total' => round($church + $sunday, 2),
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array{label: string, church_service: float, sunday_school: float, total: float}>
     */
    private function monthlyOfferingsSeries(int $months, $offerings): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $offerings = $offerings->filter(fn (Offering $o) => $o->service_date->gte($start->startOfMonth()));

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $monthStart = (clone $start)->addMonths($i)->startOfMonth();
            $monthEnd = (clone $monthStart)->endOfMonth();

            $inMonth = $offerings->filter(fn (Offering $o) => $o->service_date->between($monthStart, $monthEnd));
            $church = round((float) $inMonth->where('type', OfferingType::ChurchService)->sum('amount'), 2);
            $sunday = round((float) $inMonth->where('type', OfferingType::SundaySchool)->sum('amount'), 2);

            $series[] = [
                'label' => $monthStart->format('M Y'),
                'full_label' => $monthStart->format('F Y'),
                'church_service' => $church,
                'sunday_school' => $sunday,
                'total' => round($church + $sunday, 2),
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array{label: string, amount: float, count: int}>
     */
    private function weeklyExpensesSeries(int $weeks, $expenses): array
    {
        $start = now()->startOfWeek()->subWeeks($weeks - 1);
        $expenses = $expenses->filter(fn (Expense $e) => $e->expense_date->gte($start));

        $series = [];
        for ($i = 0; $i < $weeks; $i++) {
            $weekStart = (clone $start)->addWeeks($i);
            $weekEnd = (clone $weekStart)->endOfWeek();

            $inWeek = $expenses->filter(fn (Expense $e) => $e->expense_date->between($weekStart, $weekEnd));

            $series[] = [
                'label' => $weekStart->format('d M'),
                'full_label' => 'Week of '.$weekStart->format('d M Y'),
                'amount' => round((float) $inWeek->sum('amount'), 2),
                'count' => $inWeek->count(),
            ];
        }

        return $series;
    }

    /**
     * @return array<int, array{label: string, amount: float, count: int}>
     */
    private function monthlyExpensesSeries(int $months, $expenses): array
    {
        $start = now()->startOfMonth()->subMonths($months - 1);
        $expenses = $expenses->filter(fn (Expense $e) => $e->expense_date->gte($start->startOfMonth()));

        $series = [];
        for ($i = 0; $i < $months; $i++) {
            $monthStart = (clone $start)->addMonths($i)->startOfMonth();
            $monthEnd = (clone $monthStart)->endOfMonth();

            $inMonth = $expenses->filter(fn (Expense $e) => $e->expense_date->between($monthStart, $monthEnd));

            $series[] = [
                'label' => $monthStart->format('M Y'),
                'full_label' => $monthStart->format('F Y'),
                'amount' => round((float) $inMonth->sum('amount'), 2),
                'count' => $inMonth->count(),
            ];
        }

        return $series;
    }
}
