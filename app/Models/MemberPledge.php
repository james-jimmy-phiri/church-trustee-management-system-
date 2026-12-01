<?php

namespace App\Models;

use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class MemberPledge extends Model
{
    use HasUlids, LogsActivity, SoftDeletes, Voidable;

    protected $fillable = [
        'pledge_campaign_id',
        'member_id',
        'pledged_amount',
        'notes',
        'created_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'pledged_amount' => 'decimal:2',
            'voided_at' => 'datetime',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(PledgeCampaign::class, 'pledge_campaign_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(PledgePayment::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function totalPaid(): string
    {
        return (string) $this->payments()->whereNull('voided_at')->sum('amount');
    }

    public function outstanding(): string
    {
        return number_format((float) $this->pledged_amount - (float) $this->totalPaid(), 2, '.', '');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
