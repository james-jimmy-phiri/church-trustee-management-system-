<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request, ReportService $reports): Response
    {
        abort_unless($request->user()?->can('reports.view'), 403);

        $user = $request->user();
        $reportType = $request->string('type', 'fund_statement')->toString();
        $from = $request->string('from', now()->startOfMonth()->toDateString())->toString();
        $until = $request->string('until', now()->toDateString())->toString();

        $availableTypes = [
            ['value' => 'fund_statement', 'label' => 'Monthly Fund Statement'],
            ['value' => 'offerings', 'label' => 'Weekly Offering Summary'],
            ['value' => 'pledges', 'label' => 'Pledge Progress & Overdue'],
            ['value' => 'expenses', 'label' => 'Expense Register'],
            ['value' => 'assets', 'label' => 'Asset Register & Stock-Take'],
        ];

        if ($user->can('reports.tithing')) {
            $availableTypes[] = ['value' => 'tithing', 'label' => 'Tithing Report (Pastor Only)'];
        }

        if ($reportType === 'tithing') {
            abort_unless($user->can('reports.tithing'), 403);
        }

        $data = $this->resolveData($reports, $reportType, $from, $until, $user);

        return Inertia::render('Reports/Index', [
            'reportType' => $reportType,
            'from' => $from,
            'until' => $until,
            'availableTypes' => $availableTypes,
            'reportData' => $data,
        ]);
    }

    public function pdf(Request $request, ReportService $reports)
    {
        abort_unless($request->user()?->can('reports.export'), 403);

        $user = $request->user();
        $reportType = $request->string('type', 'fund_statement')->toString();
        $from = $request->string('from', now()->startOfMonth()->toDateString())->toString();
        $until = $request->string('until', now()->toDateString())->toString();

        if ($reportType === 'tithing') {
            abort_unless($user->can('reports.tithing'), 403);
        }

        $data = $this->resolveData($reports, $reportType, $from, $until, $user);
        $titles = [
            'fund_statement' => 'Monthly Fund Statement',
            'offerings' => 'Weekly Offering Summary',
            'pledges' => 'Pledge Progress & Overdue',
            'expenses' => 'Expense Register',
            'assets' => 'Asset Register & Stock-Take',
            'tithing' => 'Tithing Report (Pastor Only)',
        ];

        activity()->causedBy($user)->withProperties([
            'report' => $reportType,
            'format' => 'pdf',
            'from' => $from,
            'until' => $until,
        ])->log('report_exported');

        $pdf = Pdf::loadView('reports.pdf-report', [
            'church' => config('church.name', 'Eagles Nest'),
            'reportType' => $reportType,
            'title' => $titles[$reportType] ?? 'Financial Report',
            'from' => $from,
            'until' => $until,
            'data' => $data,
        ])->setPaper('a4', in_array($reportType, ['fund_statement', 'expenses', 'assets'], true) ? 'landscape' : 'portrait');

        return $pdf->download("eagles-nest-{$reportType}-".now()->format('Ymd').'.pdf');
    }

    public function csv(Request $request, ReportService $reports): StreamedResponse
    {
        abort_unless($request->user()?->can('reports.export'), 403);

        $user = $request->user();
        $type = $request->string('type', 'fund_statement')->toString();
        $from = $request->string('from', now()->startOfMonth()->toDateString())->toString();
        $until = $request->string('until', now()->toDateString())->toString();

        if ($type === 'tithing') {
            abort_unless($user->can('reports.tithing'), 403);
        }

        $data = $this->resolveData($reports, $type, $from, $until, $user);

        activity()->causedBy($user)->withProperties([
            'report' => $type,
            'format' => 'csv',
            'from' => $from,
            'until' => $until,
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
                fputcsv($out, ['Date', 'Day', 'Category/Service', 'Total', 'Description']);
                foreach ($data['entries'] as $entry) {
                    $label = $entry->sunday_school_class?->label() ?? $entry->churchService?->name ?? 'General';
                    fputcsv($out, [$entry->service_date->toDateString(), $entry->day_of_week, $label, $entry->amount, $entry->description ?? '']);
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
        }, "eagles-nest-{$type}-".now()->format('Ymd').'.csv');
    }

    private function resolveData(ReportService $reports, string $type, string $from, string $until, $user): array
    {
        $fromDate = Carbon::parse($from);
        $untilDate = Carbon::parse($until);
        $includeDonorDetails = ! $user->hasRole('deacon') || $user->can('pledges.create');

        return match ($type) {
            'offerings' => $reports->offeringSummary($fromDate, $untilDate),
            'pledges' => $reports->pledgeProgress($includeDonorDetails),
            'expenses' => $reports->expenseRegister($fromDate, $untilDate),
            'assets' => $reports->assetRegister(),
            'tithing' => $reports->tithingReport($fromDate, $untilDate),
            default => $reports->fundStatement($fromDate, $untilDate),
        };
    }
}
