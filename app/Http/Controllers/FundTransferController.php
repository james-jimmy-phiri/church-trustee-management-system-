<?php

namespace App\Http\Controllers;

use App\Models\Fund;
use App\Models\FundTransfer;
use App\Services\LedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class FundTransferController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('funds.view'), 403);

        $transfers = FundTransfer::query()
            ->with(['fromFund', 'toFund', 'requestedBy', 'approvedByUser'])
            ->orderByDesc('transferred_on')
            ->orderByDesc('created_at')
            ->get()
            ->map(fn (FundTransfer $t) => [
                'id' => $t->id,
                'transferred_on' => $t->transferred_on->toDateString(),
                'from_fund' => $t->fromFund?->name,
                'to_fund' => $t->toFund?->name,
                'amount' => (float) $t->amount,
                'reason' => $t->reason,
                'status' => $t->status,
                'requested_by' => $t->requestedBy?->name,
                'approved_by' => $t->approvedByUser?->name,
            ]);

        $fundsCollection = Fund::query()->where('is_active', true)->orderBy('id')->get();
        $balances = Fund::balanceMap($fundsCollection->modelKeys());

        $funds = $fundsCollection->map(fn (Fund $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'balance' => $balances[$f->id] ?? 0.0,
        ]);

        return Inertia::render('Funds/Transfers', [
            'transfers' => $transfers,
            'funds' => $funds,
        ]);
    }

    public function store(Request $request, LedgerService $ledger): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.create'), 403);

        $data = $request->validate([
            'from_fund_id' => ['required', 'exists:funds,id', 'different:to_fund_id'],
            'to_fund_id' => ['required', 'exists:funds,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'transferred_on' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $transfer = FundTransfer::query()->create($data + [
            'requested_by' => Auth::id(),
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        $ledger->transfer($transfer, true);

        return back()->with('success', 'Fund transfer posted to both funds.');
    }

    public function approve(Request $request, FundTransfer $transfer, LedgerService $ledger): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.approve'), 403);

        if ($transfer->status !== 'pending') {
            return back()->with('warning', 'This transfer has already been processed.');
        }

        $transfer->update([
            'status' => 'approved',
            'approved_by' => Auth::id(),
            'approved_at' => now(),
        ]);

        $ledger->transfer($transfer, true);

        return back()->with('success', 'Fund transfer approved and posted to both funds.');
    }
}
