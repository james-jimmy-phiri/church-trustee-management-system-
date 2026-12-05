<?php

namespace App\Services;

use App\Enums\ExpenseStatus;
use App\Exceptions\InsufficientFundBalanceException;
use App\Models\Expense;
use App\Models\ExpenseApproval;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class ExpenseWorkflowService
{
    public function __construct(private LedgerService $ledger) {}

    public function submit(Expense $expense): Expense
    {
        $expense->requires_override = (float) $expense->amount > (float) $expense->fund->balance();
        $expense->save();

        return $this->approve($expense, Auth::user(), 'Auto-approved on recording', allowSelf: true);
    }

    public function approve(Expense $expense, ?User $approver, ?string $comment = null, bool $allowSelf = false): Expense
    {
        $approver ??= Auth::user();

        if (! $allowSelf && $approver && $expense->created_by === $approver->id) {
            throw ValidationException::withMessages([
                'approved_by' => 'You cannot approve an expense you recorded.',
            ]);
        }

        if ($expense->status === ExpenseStatus::Approved) {
            return $expense;
        }

        try {
            $this->ledger->debit(
                $expense->fund,
                (string) $expense->amount,
                $expense->expense_date,
                $expense,
                $expense->description,
                (bool) $expense->requires_override,
            );
        } catch (InsufficientFundBalanceException $e) {
            $this->ledger->debit(
                $expense->fund,
                (string) $expense->amount,
                $expense->expense_date,
                $expense,
                $expense->description.' (over-balance entry)',
                true,
            );
        }

        $expense->update([
            'status' => ExpenseStatus::Approved,
            'approved_by' => $approver?->id,
            'approved_at' => now(),
            'approval_comment' => $comment,
        ]);

        ExpenseApproval::query()->create([
            'expense_id' => $expense->id,
            'approver_id' => $approver?->id,
            'status' => 'approved',
            'comment' => $comment,
            'decided_at' => now(),
        ]);

        return $expense;
    }

    public function reject(Expense $expense, User $approver, string $comment): Expense
    {
        if ($expense->created_by === $approver->id) {
            throw ValidationException::withMessages([
                'approved_by' => 'You cannot reject an expense you recorded.',
            ]);
        }

        $expense->update([
            'status' => ExpenseStatus::Rejected,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'approval_comment' => $comment,
        ]);

        ExpenseApproval::query()->create([
            'expense_id' => $expense->id,
            'approver_id' => $approver->id,
            'status' => 'rejected',
            'comment' => $comment,
            'decided_at' => now(),
        ]);

        return $expense;
    }
}
