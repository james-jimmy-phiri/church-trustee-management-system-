<?php

namespace App\Http\Controllers;

use App\Enums\FundTransactionDirection;
use App\Enums\FundType;
use App\Models\Fund;
use App\Models\FundTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class FundController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('funds.view'), 403);

        $fundsCollection = Fund::query()->orderBy('id')->get();
        $balances = Fund::balanceMap($fundsCollection->modelKeys());
        $txnCounts = Fund::transactionCounts($fundsCollection->modelKeys());

        $funds = $fundsCollection->map(fn (Fund $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'type' => $f->type->value,
            'type_label' => $f->type->label(),
            'is_restricted' => $f->is_restricted,
            'is_active' => $f->is_active,
            'description' => $f->description,
            'balance' => $balances[$f->id] ?? 0.0,
            'txn_count' => $txnCounts[$f->id] ?? 0,
        ]);

        return Inertia::render('Funds/Index', [
            'funds' => $funds,
            'stats' => [
                'total_balance' => round(array_sum($balances), 2),
                'fund_count' => $fundsCollection->count(),
                'active_count' => $fundsCollection->where('is_active', true)->count(),
            ],
            'fundTypes' => collect(FundType::cases())
                ->filter(fn (FundType $t) => $t !== FundType::Tithe || $request->user()?->can('tithes.manage'))
                ->map(fn (FundType $t) => ['value' => $t->value, 'label' => $t->label()])
                ->values(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('funds.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'type' => ['required', Rule::enum(FundType::class)],
            'is_restricted' => ['boolean'],
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['type'] === FundType::Tithe->value && ! $request->user()->can('tithes.manage')) {
            abort(403);
        }

        Fund::query()->create($data + ['is_active' => true]);

        return back()->with('success', 'Fund created.');
    }

    public function show(Request $request, Fund $fund): Response
    {
        abort_unless($request->user()?->can('funds.view'), 403);

        if ($fund->isTithe() && ! $request->user()->can('tithes.view')) {
            abort(403);
        }

        $txns = FundTransaction::query()
            ->with('createdBy')
            ->where('fund_id', $fund->id)
            ->orderBy('txn_date')
            ->orderBy('created_at')
            ->get();

        $running = 0.0;
        $ledger = $txns->map(function (FundTransaction $t) use (&$running): array {
            $amt = (float) $t->amount;
            $running += $t->direction === FundTransactionDirection::Credit ? $amt : -$amt;

            return [
                'id' => $t->id,
                'txn_date' => $t->txn_date->toDateString(),
                'direction' => $t->direction->value,
                'amount' => $amt,
                'running_balance' => round($running, 2),
                'source_type' => $t->source_type,
                'reason' => $t->reason,
                'is_reversal' => $t->reverses_id !== null,
                'by' => $t->createdBy?->name ?? 'System',
            ];
        })->reverse()->values();

        return Inertia::render('Funds/Show', [
            'fund' => [
                'id' => $fund->id,
                'name' => $fund->name,
                'type_label' => $fund->type->label(),
                'is_restricted' => $fund->is_restricted,
                'description' => $fund->description,
                'balance' => (float) $fund->balance(),
            ],
            'ledger' => $ledger,
        ]);
    }
}
