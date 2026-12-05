<?php

namespace App\Http\Controllers;

use App\Models\Tithe;
use App\Models\TitheExpense;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('audit.view'), 403);

        $activities = $this->scopedQuery($request->user())
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where('description', 'like', $term)->orWhere('subject_type', 'like', $term);
            })
            ->limit(200)
            ->get()
            ->map(fn (Activity $a) => [
                'id' => $a->id,
                'created_at' => $a->created_at?->format('Y-m-d H:i:s'),
                'user' => $a->causer?->name ?? 'System',
                'description' => $a->description,
                'subject_type' => $a->subject_type,
                'subject_id' => $a->subject_id,
                'event' => $a->event,
                'properties' => $a->properties?->toArray() ?? [],
            ]);

        return Inertia::render('System/AuditLog', [
            'activities' => $activities,
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function pdf(Request $request)
    {
        abort_unless($request->user()?->can('audit.view'), 403);

        $activities = $this->scopedQuery($request->user())->limit(500)->get();
        activity()->causedBy($request->user())->withProperties(['format' => 'pdf', 'count' => $activities->count()])->log('audit_exported');

        $pdf = Pdf::loadView('reports.audit-trail', [
            'church' => config('church.name', 'Eagles Nest'),
            'activities' => $activities,
        ])->setPaper('a4', 'landscape');

        return $pdf->download('eagles-nest-audit-trail-'.now()->format('Ymd').'.pdf');
    }

    public function csv(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->can('audit.view'), 403);

        $activities = $this->scopedQuery($request->user())->limit(2000)->get();
        activity()->causedBy($request->user())->withProperties(['format' => 'csv', 'count' => $activities->count()])->log('audit_exported');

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

    private function scopedQuery($user)
    {
        return Activity::query()
            ->with('causer')
            ->when(! $user?->can('tithes.view'), function ($query) {
                $query->where(function ($inner) {
                    $inner->whereNull('subject_type')
                        ->orWhereNotIn('subject_type', ['tithe', 'tithe_expense', Tithe::class, TitheExpense::class]);
                });
            })
            ->latest('created_at');
    }
}
