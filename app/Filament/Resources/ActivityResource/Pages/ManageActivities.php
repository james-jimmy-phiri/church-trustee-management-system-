<?php

namespace App\Filament\Resources\ActivityResource\Pages;

use App\Filament\Resources\ActivityResource;
use App\Models\Tithe;
use App\Models\TitheExpense;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Resources\Pages\ManageRecords;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ManageActivities extends ManageRecords
{
    protected static string $resource = ActivityResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('exportPdf')
                ->label('Export Audit PDF')
                ->icon('heroicon-o-document-arrow-down')
                ->visible(fn () => auth()->user()?->can('audit.view'))
                ->action(fn () => $this->downloadPdf()),
            Action::make('exportCsv')
                ->label('Export Audit CSV')
                ->icon('heroicon-o-table-cells')
                ->visible(fn () => auth()->user()?->can('audit.view'))
                ->action(fn () => $this->downloadCsv()),
        ];
    }

    protected function scopedActivitiesQuery()
    {
        return Activity::query()
            ->with('causer')
            ->when(! auth()->user()?->can('tithes.view'), function ($query) {
                $query->where(function ($inner) {
                    $inner->whereNull('subject_type')
                        ->orWhereNotIn('subject_type', ['tithe', 'tithe_expense', Tithe::class, TitheExpense::class]);
                });
            })
            ->latest('created_at');
    }

    public function downloadPdf()
    {
        abort_unless(auth()->user()?->can('audit.view'), 403);

        $activities = $this->scopedActivitiesQuery()->limit(500)->get();
        activity()->causedBy(auth()->user())->withProperties(['format' => 'pdf', 'count' => $activities->count()])->log('audit_exported');

        $pdf = Pdf::loadView('reports.audit-trail', [
            'church' => config('church.name', 'Eagles Nest'),
            'activities' => $activities,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('eagles-nest-audit-trail-'.now()->format('Ymd').'.pdf');
    }

    public function downloadCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('audit.view'), 403);

        $activities = $this->scopedActivitiesQuery()->limit(2000)->get();
        activity()->causedBy(auth()->user())->withProperties(['format' => 'csv', 'count' => $activities->count()])->log('audit_exported');

        return response()->streamDownload(function () use ($activities): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Timestamp', 'User', 'Description', 'Record Type', 'Record ID', 'Event']);
            foreach ($activities as $item) {
                fputcsv($out, [
                    $item->created_at?->toDateTimeString(),
                    $item->causer?->name ?? 'System',
                    $item->description,
                    $item->subject_type ?? '',
                    $item->subject_id ?? '',
                    $item->event ?? '',
                ]);
            }
            fclose($out);
        }, 'eagles-nest-audit-trail-'.now()->format('Ymd').'.csv');
    }
}
