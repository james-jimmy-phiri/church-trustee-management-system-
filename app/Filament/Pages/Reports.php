<?php

namespace App\Filament\Pages;

use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\StreamedResponse;

class Reports extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?string $navigationLabel = 'Reports';

    protected string $view = 'filament.pages.reports';

    public string $reportType = 'fund_statement';

    public ?string $from = null;

    public ?string $until = null;

    public static function canAccess(): bool
    {
        return auth()->user()?->can('reports.view') ?? false;
    }

    public function mount(): void
    {
        $this->from = now()->startOfMonth()->toDateString();
        $this->until = now()->toDateString();
    }

    public function availableReportTypes(): array
    {
        $types = [
            'fund_statement' => 'Monthly Fund Statement',
            'offerings' => 'Weekly Offering Summary',
            'pledges' => 'Pledge Progress & Overdue',
            'expenses' => 'Expense Register',
            'assets' => 'Asset Register & Stock-Take',
        ];

        if (auth()->user()?->can('reports.tithing')) {
            $types['tithing'] = 'Tithing Report (Pastor Only)';
        }

        return $types;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label('Download PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->visible(fn () => auth()->user()?->can('reports.export'))
                ->action(fn () => $this->downloadPdf()),
            Action::make('csv')
                ->label('Download Excel/CSV')
                ->icon('heroicon-o-table-cells')
                ->visible(fn () => auth()->user()?->can('reports.export'))
                ->action(fn () => $this->downloadCsv()),
        ];
    }

    public function getReportData(): array
    {
        $service = app(ReportService::class);
        $from = Carbon::parse($this->from ?: now()->startOfMonth()->toDateString());
        $until = Carbon::parse($this->until ?: now()->toDateString());
        $user = auth()->user();

        if ($this->reportType === 'tithing') {
            abort_unless($user?->can('reports.tithing'), 403);
        }

        $includeDonorDetails = $user ? (! $user->hasRole('deacon') || $user->can('pledges.create')) : false;

        return match ($this->reportType) {
            'offerings' => $service->offeringSummary($from, $until),
            'pledges' => $service->pledgeProgress($includeDonorDetails),
            'expenses' => $service->expenseRegister($from, $until),
            'assets' => $service->assetRegister(),
            'tithing' => $service->tithingReport($from, $until),
            default => $service->fundStatement($from, $until),
        };
    }

    public function downloadPdf()
    {
        abort_unless(auth()->user()?->can('reports.export'), 403);

        $data = $this->getReportData();
        $title = $this->availableReportTypes()[$this->reportType] ?? 'Financial Report';

        activity()->causedBy(auth()->user())->withProperties([
            'report' => $this->reportType,
            'format' => 'pdf',
            'from' => $this->from,
            'until' => $this->until,
        ])->log('report_exported');

        $pdf = Pdf::loadView('reports.pdf-report', [
            'church' => config('church.name', 'Eagles Nest'),
            'reportType' => $this->reportType,
            'title' => $title,
            'from' => $this->from,
            'until' => $this->until,
            'data' => $data,
        ])->setPaper('a4', in_array($this->reportType, ['fund_statement', 'expenses', 'assets'], true) ? 'landscape' : 'portrait');

        return $pdf->download("eagles-nest-{$this->reportType}-".now()->format('Ymd').'.pdf');
    }

    public function downloadCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('reports.export'), 403);

        $data = $this->getReportData();
        $type = $this->reportType;
        $filename = "eagles-nest-{$type}-".now()->format('Ymd').'.csv';

        activity()->causedBy(auth()->user())->withProperties([
            'report' => $type,
            'format' => 'csv',
            'from' => $this->from,
            'until' => $this->until,
        ])->log('report_exported');

        return response()->streamDownload(function () use ($data, $type): void {
            $out = fopen('php://output', 'w');

            if ($type === 'fund_statement') {
                fputcsv($out, ['Fund', 'Type', 'Opening Balance', 'Income', 'Expenses', 'Net Transfers', 'Closing Balance']);
                foreach ($data['rows'] as $row) {
                    fputcsv($out, [$row['fund'], $row['type'], $row['opening'], $row['income'], $row['expenses'], $row['net_transfers'], $row['closing']]);
                }
                fputcsv($out, ['TOTALS', '', $data['totals']['opening'], $data['totals']['income'], $data['totals']['expenses'], $data['totals']['net_transfers'], $data['totals']['closing']]);
            } elseif ($type === 'offerings') {
                fputcsv($out, ['Date', 'Day', 'Category/Service', 'Cash', 'Mobile Money', 'Total', 'Confirmed']);
                foreach ($data['entries'] as $entry) {
                    $label = $entry->sunday_school_class?->label() ?? $entry->churchService?->name ?? 'General';
                    fputcsv($out, [$entry->service_date->toDateString(), $entry->day_of_week, $label, $entry->cash_amount, $entry->mobile_money_amount, $entry->amount, $entry->confirmed_at ? 'Yes' : 'Pending']);
                }
            } elseif ($type === 'pledges') {
                fputcsv($out, ['Campaign', 'Category', 'Due Date', 'Status', 'Target', 'Pledged', 'Collected', 'Fund Balance', 'Progress %']);
                foreach ($data['campaigns'] as $row) {
                    fputcsv($out, [$row['name'], $row['category'], $row['due_on'], $row['status'], $row['target'], $row['pledged'], $row['collected'], $row['fund_balance'], $row['pct'].'%']);
                }
                if ($data['overdue_commitments']->isNotEmpty()) {
                    fputcsv($out, []);
                    fputcsv($out, ['OVERDUE MEMBER COMMITMENTS']);
                    fputcsv($out, ['Member', 'Phone', 'Campaign', 'Due Date', 'Pledged', 'Paid', 'Outstanding']);
                    foreach ($data['overdue_commitments'] as $row) {
                        fputcsv($out, [$row['member'], $row['phone'], $row['campaign'], $row['due_on'], $row['pledged'], $row['paid'], $row['outstanding']]);
                    }
                }
            } elseif ($type === 'expenses') {
                fputcsv($out, ['Date', 'Description', 'Category', 'Fund', 'Supplier', 'Qty', 'Unit Cost', 'Total', 'Approver']);
                foreach ($data['entries'] as $entry) {
                    fputcsv($out, [$entry->expense_date->toDateString(), $entry->description, $entry->category?->name ?? '', $entry->fund?->name ?? '', $entry->supplier ?? '', $entry->quantity ?? '', $entry->unit_cost ?? '', $entry->amount, $entry->approvedByUser?->name ?? '']);
                }
            } elseif ($type === 'assets') {
                fputcsv($out, ['Tag', 'Name', 'Category', 'Qty', 'Condition', 'Location', 'Custodian', 'Purchase Cost', 'Open Repairs']);
                foreach ($data['items'] as $item) {
                    fputcsv($out, [$item->tag, $item->name, $item->category?->name ?? '', $item->quantity, $item->condition->label(), $item->location ?? '', $item->custodian?->name ?? '', $item->purchase_cost ?? '', $item->open_repairs_count]);
                }
            } elseif ($type === 'tithing') {
                fputcsv($out, ['Opening Balance', $data['opening_balance'], 'Total Income', $data['total_income'], 'Total Expenses', $data['total_expenses'], 'Closing Balance', $data['closing_balance']]);
                fputcsv($out, []);
                fputcsv($out, ['Record Type', 'Date', 'Details', 'Method / Supplier', 'Amount']);
                foreach ($data['tithes'] as $tithe) {
                    fputcsv($out, ['Tithe Income', $tithe->received_on->toDateString(), $tithe->member?->name ?? 'Anonymous', $tithe->paymentMethod?->name ?? '', $tithe->amount]);
                }
                foreach ($data['expenses'] as $expense) {
                    fputcsv($out, ['Tithe Expense', $expense->expense_date->toDateString(), $expense->description, $expense->supplier ?? '', -$expense->amount]);
                }
            }

            fclose($out);
        }, $filename);
    }
}
