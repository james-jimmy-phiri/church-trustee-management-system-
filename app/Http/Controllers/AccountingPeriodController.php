<?php

namespace App\Http\Controllers;

use App\Models\AccountingPeriod;
use App\Services\PeriodService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingPeriodController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user && ($user->can('periods.close') || $user->can('periods.unlock') || $user->can('funds.view')), 403);

        $periods = AccountingPeriod::query()
            ->with(['closedByUser', 'unlockedByUser'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get()
            ->map(fn (AccountingPeriod $p) => [
                'id' => $p->id,
                'label' => $p->label(),
                'year' => $p->year,
                'month' => $p->month,
                'status' => $p->status->value,
                'status_label' => $p->status->label(),
                'closed_by' => $p->closedByUser?->name,
                'closed_at' => $p->closed_at?->format('d M Y H:i'),
                'unlocked_by' => $p->unlockedByUser?->name,
                'unlock_reason' => $p->unlock_reason,
            ]);

        return Inertia::render('Admin/Periods', [
            'periods' => $periods,
        ]);
    }

    public function close(Request $request, AccountingPeriod $period, PeriodService $periods): RedirectResponse
    {
        abort_unless($request->user()?->can('periods.close'), 403);
        $periods->close($period);

        return back()->with('success', "Accounting period {$period->label()} closed.");
    }

    public function unlock(Request $request, AccountingPeriod $period, PeriodService $periods): RedirectResponse
    {
        abort_unless($request->user()?->can('periods.unlock'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $periods->unlock($period, $data['reason']);

        return back()->with('warning', "Accounting period {$period->label()} unlocked.");
    }
}
