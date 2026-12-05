<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseStatus;
use App\Enums\FundType;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\Fund;
use App\Services\ExpenseWorkflowService;
use App\Services\VoidRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ExpenseController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('expenses.view'), 403);

        $expenses = Expense::query()
            ->with(['fund.pledgeCampaign', 'category', 'createdBy', 'approvedByUser'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->string('status')->toString()))
            ->when($request->filled('fund_id'), fn ($q) => $q->where('fund_id', $request->integer('fund_id')))
            ->orderByDesc('expense_date')
            ->orderByDesc('created_at')
            ->limit(150)
            ->get()
            ->map(fn (Expense $e) => [
                'id' => $e->id,
                'expense_date' => $e->expense_date->toDateString(),
                'description' => $e->description,
                'quantity' => $e->quantity !== null ? (float) $e->quantity : null,
                'unit_cost' => $e->unit_cost !== null ? (float) $e->unit_cost : null,
                'amount' => (float) $e->amount,
                'fund_id' => $e->fund_id,
                'fund_name' => $e->fund?->name,
                'category_name' => $e->category?->name,
                'supplier' => $e->supplier,
                'source_specification' => $e->source_specification,
                'voucher_url' => $e->voucher_path ? '/storage/'.$e->voucher_path : null,
                'status' => $e->status->value,
                'status_label' => $e->status->label(),
                'requires_override' => (bool) $e->requires_override,
                'created_by' => $e->created_by,
                'created_by_name' => $e->createdBy?->name,
                'approved_by_name' => $e->approvedByUser?->name,
                'approval_comment' => $e->approval_comment,
                'is_pending' => $e->isPending(),
                'is_voided' => $e->isVoided(),
                'void_reason' => $e->void_reason,
            ]);

        $fundsCollection = Fund::query()
            ->with('pledgeCampaign')
            ->where('is_active', true)
            ->orderBy('id')
            ->get();
        $balances = Fund::balanceMap($fundsCollection->modelKeys());

        $funds = $fundsCollection->map(fn (Fund $f) => [
            'id' => $f->id,
            'name' => $f->name,
            'type' => $f->type->value,
            'type_label' => $f->type->label(),
            'campaign_name' => $f->pledgeCampaign?->name,
            'balance' => $balances[$f->id] ?? 0.0,
        ]);

        return Inertia::render('Expenses/Index', [
            'expenses' => $expenses,
            'funds' => $funds,
            'categories' => ExpenseCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'statuses' => collect(ExpenseStatus::cases())->map(fn ($s) => [
                'value' => $s->value,
                'label' => $s->label(),
            ]),
            'filters' => $request->only(['status', 'fund_id']),
        ]);
    }

    public function store(Request $request, ExpenseWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.create'), 403);

        $data = $request->validate([
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'fund_id' => ['required', 'exists:funds,id'],
            'expense_category_id' => ['nullable', 'exists:expense_categories,id'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'quantity' => ['nullable', 'numeric', 'min:0.01'],
            'unit_cost' => ['nullable', 'numeric', 'min:0.01'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'source_specification' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1500'],
            'voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $fund = Fund::findOrFail($data['fund_id']);
        if ($fund->type === FundType::Other && blank($data['source_specification'] ?? null)) {
            throw ValidationException::withMessages([
                'source_specification' => 'Please specify the source or purpose of this expense.',
            ]);
        }

        $voucherPath = null;
        if ($request->hasFile('voucher')) {
            $voucherPath = $request->file('voucher')->store('vouchers', 'public');
        }

        $expense = Expense::query()->create([
            'expense_date' => $data['expense_date'],
            'fund_id' => $data['fund_id'],
            'expense_category_id' => $data['expense_category_id'] ?: null,
            'supplier' => $data['supplier'] ?: null,
            'quantity' => $data['quantity'] ?: null,
            'unit_cost' => $data['unit_cost'] ?: null,
            'amount' => $data['amount'],
            'source_specification' => $data['source_specification'] ?: null,
            'description' => $data['description'],
            'voucher_path' => $voucherPath,
            'created_by' => Auth::id(),
        ]);

        $workflow->submit($expense);

        return back()->with('success', 'Expense recorded and posted to the fund ledger.');
    }

    public function approve(Request $request, Expense $expense, ExpenseWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.approve'), 403);

        $data = $request->validate([
            'comment' => ['nullable', 'string', 'max:500'],
        ]);

        $workflow->approve($expense, $request->user(), $data['comment'] ?? null);

        return back()->with('success', 'Expense approved and debited from fund.');
    }

    public function reject(Request $request, Expense $expense, ExpenseWorkflowService $workflow): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.approve'), 403);

        $data = $request->validate([
            'comment' => ['required', 'string', 'min:3', 'max:500'],
        ]);

        $workflow->reject($expense, $request->user(), $data['comment']);

        return back()->with('warning', 'Expense rejected.');
    }

    public function void(Request $request, Expense $expense, VoidRecordService $voids): RedirectResponse
    {
        abort_unless($request->user()?->can('expenses.void'), 403);

        $data = $request->validate([
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ]);

        $voids->void($expense, $data['reason']);

        return back()->with('success', 'Expense voided and reversed in the ledger.');
    }
}
