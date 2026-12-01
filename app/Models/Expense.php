<?php

namespace App\Models;

use App\Enums\ExpenseStatus;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Expense extends Model
{
    use HasUlids, LogsActivity, SoftDeletes, Voidable;

    protected $fillable = [
        'expense_date',
        'description',
        'quantity',
        'unit_cost',
        'amount',
        'fund_id',
        'expense_category_id',
        'supplier',
        'source_specification',
        'voucher_path',
        'status',
        'requires_override',
        'created_by',
        'approved_by',
        'approved_at',
        'approval_comment',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'quantity' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'amount' => 'decimal:2',
            'status' => ExpenseStatus::class,
            'requires_override' => 'boolean',
            'approved_at' => 'datetime',
            'voided_at' => 'datetime',
        ];
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'expense_category_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approvedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(ExpenseApproval::class);
    }

    public function ledgerEntries(): MorphMany
    {
        return $this->morphMany(FundTransaction::class, 'source');
    }

    public function isPending(): bool
    {
        return in_array($this->status, [ExpenseStatus::PendingApproval, ExpenseStatus::PendingOverride], true);
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
