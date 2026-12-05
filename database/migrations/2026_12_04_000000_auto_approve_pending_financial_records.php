<?php

use App\Enums\ExpenseStatus;
use App\Models\Expense;
use App\Models\FundTransfer;
use App\Services\ExpenseWorkflowService;
use App\Services\LedgerService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $workflow = app(ExpenseWorkflowService::class);
        $ledger = app(LedgerService::class);

        Expense::query()
            ->whereIn('status', [ExpenseStatus::PendingApproval->value, ExpenseStatus::PendingOverride->value])
            ->each(function (Expense $expense) use ($workflow): void {
                try {
                    $workflow->approve(
                        $expense,
                        $expense->createdBy,
                        'Auto-approved: approval step removed',
                        allowSelf: true,
                    );
                } catch (Throwable) {
                    // Leave untouched if the period is closed or the ledger rejects it.
                }
            });

        FundTransfer::query()
            ->where('status', 'pending')
            ->each(function (FundTransfer $transfer) use ($ledger): void {
                try {
                    DB::transaction(function () use ($transfer, $ledger): void {
                        $transfer->update([
                            'status' => 'approved',
                            'approved_by' => $transfer->requested_by,
                            'approved_at' => now(),
                        ]);
                        $ledger->transfer($transfer->fresh(), true);
                    });
                } catch (Throwable) {
                    // Leave untouched if the period is closed or the ledger rejects it.
                }
            });
    }

    public function down(): void
    {
        // Data migration — nothing to revert.
    }
};
