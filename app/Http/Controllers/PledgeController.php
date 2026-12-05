<?php

namespace App\Http\Controllers;

use App\Enums\PledgeCampaignStatus;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fund;
use App\Models\Member;
use App\Models\MemberPledge;
use App\Models\PaymentMethod;
use App\Models\PledgeCampaign;
use App\Models\PledgePayment;
use App\Services\VoidRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class PledgeController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('pledges.view'), 403);

        $campaignsCollection = PledgeCampaign::query()
            ->orderByDesc('opened_on')
            ->get();

        $campaignIds = $campaignsCollection->modelKeys();
        $pledgedTotals = PledgeCampaign::pledgedTotals($campaignIds);
        $collectedTotals = PledgeCampaign::collectedTotals($campaignIds);
        $fundIds = $campaignsCollection->pluck('fund_id')->filter()->unique()->values()->all();
        $fundBalances = Fund::balanceMap($fundIds);

        $campaigns = $campaignsCollection->map(function (PledgeCampaign $c) use ($pledgedTotals, $collectedTotals, $fundBalances): array {
            $target = (float) $c->target_amount;
            $pledged = $pledgedTotals[$c->id] ?? 0.0;
            $collected = $collectedTotals[$c->id] ?? 0.0;

            return [
                'id' => $c->id,
                'name' => $c->name,
                'category' => $c->category ?? 'General',
                'description' => $c->description,
                'opened_on' => $c->opened_on?->toDateString(),
                'due_on' => $c->due_on?->toDateString(),
                'status' => $c->status->value,
                'status_label' => $c->status->label(),
                'target_amount' => $target,
                'total_pledged' => $pledged,
                'total_collected' => $collected,
                'fund_balance' => $fundBalances[$c->fund_id] ?? 0.0,
                'pct' => $target > 0 ? min(100, round(($collected / $target) * 100, 1)) : 0,
                'is_overdue' => $c->status === PledgeCampaignStatus::Open
                    && $c->due_on
                    && $c->due_on->isPast()
                    && $collected < $target,
                'is_voided' => $c->isVoided(),
            ];
        });

        return Inertia::render('Pledges/Index', [
            'campaigns' => $campaigns,
            'statuses' => collect(PledgeCampaignStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
        ]);
    }

    public function storeCampaign(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'opened_on' => ['required', 'date'],
            'due_on' => ['nullable', 'date', 'after_or_equal:opened_on'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:1500'],
        ]);

        $campaign = PledgeCampaign::query()->create($data + [
            'status' => PledgeCampaignStatus::Open,
        ]);

        return redirect("/pledges/{$campaign->id}")->with('success', 'Pledge campaign and dedicated fund created.');
    }

    public function updateCampaign(Request $request, PledgeCampaign $campaign): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'due_on' => ['nullable', 'date'],
            'target_amount' => ['required', 'numeric', 'min:0.01'],
            'status' => ['required', Rule::enum(PledgeCampaignStatus::class)],
            'description' => ['nullable', 'string', 'max:1500'],
        ]);

        $campaign->update($data);
        $campaign->fund?->update(['name' => $data['name']]);

        return back()->with('success', 'Campaign updated.');
    }

    public function show(Request $request, PledgeCampaign $campaign): Response
    {
        abort_unless($request->user()?->can('pledges.view'), 403);

        $campaign->load(['fund', 'memberPledges.member', 'payments.paymentMethod', 'payments.memberPledge.member']);

        $isDeaconOnly = $request->user()->hasRole('deacon') && ! $request->user()->can('pledges.create');

        $commitments = $isDeaconOnly ? collect() : $campaign->memberPledges->map(function (MemberPledge $mp): array {
            $pledged = (float) $mp->pledged_amount;
            $paid = (float) $mp->totalPaid();

            return [
                'id' => $mp->id,
                'member_id' => $mp->member_id,
                'member_name' => $mp->member?->name,
                'member_phone' => $mp->member?->phone,
                'pledged_amount' => $pledged,
                'total_paid' => $paid,
                'outstanding' => (float) $mp->outstanding(),
                'pct' => $pledged > 0 ? min(100, round(($paid / $pledged) * 100, 1)) : 0,
                'notes' => $mp->notes,
                'is_voided' => $mp->isVoided(),
            ];
        })->values();

        $payments = $isDeaconOnly ? collect() : $campaign->payments()
            ->with(['memberPledge.member', 'paymentMethod'])
            ->orderByDesc('paid_on')
            ->get()
            ->map(fn (PledgePayment $p) => [
                'id' => $p->id,
                'paid_on' => $p->paid_on->toDateString(),
                'member_name' => $p->memberPledge?->member?->name,
                'member_phone' => $p->memberPledge?->member?->phone,
                'amount' => (float) $p->amount,
                'payment_method' => $p->paymentMethod?->name ?? 'Cash',
                'reference' => $p->reference,
                'receipt_number' => $p->receipt_number,
                'is_voided' => $p->isVoided(),
                'void_reason' => $p->void_reason,
            ]);

        $expenses = Expense::query()
            ->where('fund_id', $campaign->fund_id)
            ->whereNull('voided_at')
            ->orderByDesc('expense_date')
            ->get()
            ->map(fn (Expense $e) => [
                'id' => $e->id,
                'expense_date' => $e->expense_date->toDateString(),
                'description' => $e->description,
                'amount' => (float) $e->amount,
                'status' => $e->status->label(),
            ]);

        return Inertia::render('Pledges/Show', [
            'campaign' => [
                'id' => $campaign->id,
                'name' => $campaign->name,
                'category' => $campaign->category ?? 'General',
                'description' => $campaign->description,
                'opened_on' => $campaign->opened_on?->toDateString(),
                'due_on' => $campaign->due_on?->toDateString(),
                'status' => $campaign->status->value,
                'status_label' => $campaign->status->label(),
                'target_amount' => (float) $campaign->target_amount,
                'total_pledged' => (float) $campaign->totalPledged(),
                'total_collected' => (float) $campaign->totalCollected(),
                'total_spent' => (float) $expenses->sum('amount'),
                'fund_balance' => (float) $campaign->fund->balance(),
                'is_overdue' => $campaign->isOverdue(),
                'is_voided' => $campaign->isVoided(),
                'fund_id' => $campaign->fund_id,
                'fund_name' => $campaign->fund?->name,
            ],
            'expenseCategories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'commitments' => $commitments,
            'payments' => $payments,
            'expenses' => $expenses,
            'isDeaconOnly' => $isDeaconOnly,
            'members' => Member::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'phone']),
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'requires_reference']),
        ]);
    }

    public function storeCommitment(Request $request, PledgeCampaign $campaign): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.create'), 403);

        $data = $request->validate([
            'member_id' => [
                'required',
                'exists:members,id',
                Rule::unique('member_pledges', 'member_id')->where('pledge_campaign_id', $campaign->id),
            ],
            'pledged_amount' => ['required', 'numeric', 'min:0.01'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'member_id.unique' => 'This member already has a commitment on this campaign.',
        ]);

        $campaign->memberPledges()->create($data);

        return back()->with('success', 'Member pledge commitment added.');
    }

    public function storePayment(Request $request, MemberPledge $pledge): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.create'), 403);

        $data = $request->validate([
            'paid_on' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'payment_method_id' => ['required', 'exists:payment_methods,id'],
            'reference' => ['nullable', 'string', 'max:150'],
        ]);

        $method = PaymentMethod::find($data['payment_method_id']);
        if ($method?->requires_reference && blank($data['reference'] ?? null)) {
            return back()->withErrors(['reference' => "A transaction reference is required for {$method->name}."]);
        }

        $payment = $pledge->payments()->create($data);

        return back()
            ->with('success', "Payment recorded. Receipt {$payment->receipt_number} issued.")
            ->with('last_payment', [
                'id' => $payment->id,
                'receipt_number' => $payment->receipt_number,
                'amount' => (float) $payment->amount,
                'paid_on' => $payment->paid_on->toDateString(),
                'member_name' => $pledge->member?->name,
                'member_phone' => $pledge->member?->phone,
                'payment_method' => $method?->name ?? 'Cash',
            ]);
    }

    public function voidCampaign(Request $request, PledgeCampaign $campaign, VoidRecordService $voids): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.void'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $voids->void($campaign, $data['reason']);

        return back()->with('success', 'Campaign voided.');
    }

    public function voidCommitment(Request $request, MemberPledge $pledge, VoidRecordService $voids): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.void'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $voids->void($pledge, $data['reason']);

        return back()->with('success', 'Commitment voided.');
    }

    public function voidPayment(Request $request, PledgePayment $payment, VoidRecordService $voids): RedirectResponse
    {
        abort_unless($request->user()?->can('pledges.void'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $voids->void($payment, $data['reason']);

        return back()->with('success', 'Pledge payment voided and reversed in the ledger.');
    }
}
