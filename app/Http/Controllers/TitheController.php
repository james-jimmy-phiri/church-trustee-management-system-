<?php

namespace App\Http\Controllers;

use App\Enums\FundType;
use App\Models\Fund;
use App\Models\Member;
use App\Models\PaymentMethod;
use App\Models\Tithe;
use App\Models\TitheExpense;
use App\Services\VoidRecordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class TitheController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('tithes.view'), 403);

        $titheFund = Fund::withoutGlobalScopes()->where('type', FundType::Tithe)->first();

        $tithes = Tithe::query()
            ->with(['member', 'paymentMethod'])
            ->orderByDesc('received_on')
            ->get()
            ->map(fn (Tithe $t) => [
                'id' => $t->id,
                'received_on' => $t->received_on->toDateString(),
                'amount' => (float) $t->amount,
                'member_name' => $t->member?->name ?? 'Confidential / Anonymous',
                'payment_method' => $t->paymentMethod?->name ?? 'Cash',
                'reference' => $t->reference,
                'notes' => $t->notes,
                'is_voided' => $t->isVoided(),
                'void_reason' => $t->void_reason,
            ]);

        $expenses = TitheExpense::query()
            ->orderByDesc('expense_date')
            ->get()
            ->map(fn (TitheExpense $e) => [
                'id' => $e->id,
                'expense_date' => $e->expense_date->toDateString(),
                'description' => $e->description,
                'supplier' => $e->supplier,
                'amount' => (float) $e->amount,
                'voucher_url' => $e->voucher_path ? '/storage/'.$e->voucher_path : null,
                'is_voided' => $e->isVoided(),
                'void_reason' => $e->void_reason,
            ]);

        return Inertia::render('Tithes/Index', [
            'summary' => [
                'balance' => $titheFund ? (float) $titheFund->balance() : 0.0,
                'total_income' => $tithes->where('is_voided', false)->sum('amount'),
                'total_expenses' => $expenses->where('is_voided', false)->sum('amount'),
            ],
            'tithes' => $tithes,
            'expenses' => $expenses,
            'members' => Member::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'paymentMethods' => PaymentMethod::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('tithes.manage'), 403);

        $data = $request->validate([
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'member_id' => ['nullable', 'exists:members,id'],
            'payment_method_id' => ['nullable', 'exists:payment_methods,id'],
            'reference' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Tithe::query()->create($data);

        return back()->with('success', 'Tithe recorded privately.');
    }

    public function voidTithe(Request $request, Tithe $tithe, VoidRecordService $voids): RedirectResponse
    {
        abort_unless($request->user()?->can('tithes.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $voids->void($tithe, $data['reason']);

        return back()->with('success', 'Tithe voided and reversed.');
    }

    public function storeExpense(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('tithes.manage'), 403);

        $data = $request->validate([
            'expense_date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'supplier' => ['nullable', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:1500'],
            'voucher' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ]);

        $voucherPath = $request->hasFile('voucher')
            ? $request->file('voucher')->store('tithe-vouchers', 'public')
            : null;

        TitheExpense::query()->create([
            'expense_date' => $data['expense_date'],
            'amount' => $data['amount'],
            'supplier' => $data['supplier'] ?: null,
            'description' => $data['description'],
            'voucher_path' => $voucherPath,
        ]);

        return back()->with('success', 'Tithe expense recorded.');
    }

    public function voidExpense(Request $request, TitheExpense $titheExpense, VoidRecordService $voids): RedirectResponse
    {
        abort_unless($request->user()?->can('tithes.manage'), 403);
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:255']]);
        $voids->void($titheExpense, $data['reason']);

        return back()->with('success', 'Tithe expense voided and reversed.');
    }
}
