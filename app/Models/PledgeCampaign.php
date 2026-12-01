<?php

namespace App\Models;

use App\Enums\PledgeCampaignStatus;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class PledgeCampaign extends Model
{
    use HasUlids, LogsActivity, SoftDeletes, Voidable;

    protected $fillable = [
        'name',
        'category',
        'description',
        'opened_on',
        'due_on',
        'target_amount',
        'status',
        'fund_id',
        'created_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'opened_on' => 'date',
            'due_on' => 'date',
            'target_amount' => 'decimal:2',
            'status' => PledgeCampaignStatus::class,
            'voided_at' => 'datetime',
        ];
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function memberPledges(): HasMany
    {
        return $this->hasMany(MemberPledge::class);
    }

    public function payments(): \Illuminate\Database\Eloquent\Relations\HasManyThrough
    {
        return $this->hasManyThrough(PledgePayment::class, MemberPledge::class);
    }

    public function totalPledged(): string
    {
        return (string) $this->memberPledges()->whereNull('voided_at')->sum('pledged_amount');
    }

    public function totalCollected(): string
    {
        return (string) $this->memberPledges()
            ->whereNull('voided_at')
            ->withSum(['payments as paid_sum' => fn ($q) => $q->whereNull('voided_at')], 'amount')
            ->get()
            ->sum(fn (MemberPledge $pledge) => (float) ($pledge->paid_sum ?? 0));
    }

    public function isOverdue(): bool
    {
        return $this->status === PledgeCampaignStatus::Open
            && $this->due_on
            && $this->due_on->isPast()
            && (float) $this->fund->balance() > 0 === false
            && (float) $this->totalPledged() > (float) $this->totalCollected();
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
