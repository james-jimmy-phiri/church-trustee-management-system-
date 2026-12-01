<?php

namespace App\Filament\Pages;

use App\Models\Expense;
use App\Models\Fund;
use App\Models\InventoryItem;
use App\Models\Offering;
use App\Models\PledgeCampaign;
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

    protected function getHeaderActions(): array
    {
        return [
            Action::make('pdf')
                ->label('Download PDF')
                ->visible(fn () => auth()->user()?->can('reports.export'))
                ->action(fn () => $this->downloadPdf()),
            Action::make('csv')
                ->label('Download Excel/CSV')
                ->visible(fn () => auth()->user()?->can('reports.export'))
                ->action(fn () => $this->downloadCsv()),
        ];
    }

    public function getSummary(): array
    {
        $from = Carbon::parse($this->from);
        $until = Carbon::parse($this->until);

        return [
            'offerings' => Offering::query()->whereNull('voided_at')->whereBetween('service_date', [$from, $until])->sum('amount'),
            'expenses' => Expense::query()->where('status', 'approved')->whereBetween('expense_date', [$from, $until])->sum('amount'),
            'funds' => Fund::query()->where('is_active', true)->get()->map(fn (Fund $fund) => [
                'name' => $fund->name,
                'balance' => $fund->balance(),
            ]),
            'campaigns' => PledgeCampaign::query()->whereNull('voided_at')->get(),
            'assets' => InventoryItem::query()->count(),
        ];
    }

    public function downloadPdf()
    {
        $pdf = Pdf::loadView('reports.financial', [
            'church' => config('church.name'),
            'from' => $this->from,
            'until' => $this->until,
            'summary' => $this->getSummary(),
        ]);

        return $pdf->download('eagles-nest-report.pdf');
    }

    public function downloadCsv(): StreamedResponse
    {
        $summary = $this->getSummary();

        return response()->streamDownload(function () use ($summary) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Fund', 'Balance']);
            foreach ($summary['funds'] as $fund) {
                fputcsv($out, [$fund['name'], $fund['balance']]);
            }
            fclose($out);
        }, 'eagles-nest-funds.csv');
    }
}
