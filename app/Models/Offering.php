<?php

namespace App\Models;

use App\Enums\OfferingType;
use App\Enums\SundaySchoolClass;
use App\Models\Concerns\Voidable;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Offering extends Model
{
    use HasUlids, LogsActivity, SoftDeletes, Voidable;

    protected $fillable = [
        'type',
        'service_date',
        'day_of_week',
        'church_service_id',
        'sunday_school_class',
        'amount',
        'cash_amount',
        'mobile_money_amount',
        'description',
        'fund_id',
        'counted_by',
        'confirmed_by',
        'confirmed_at',
        'unconfirmed_reminder_sent_at',
        'duplicate_confirmed',
        'created_by',
        'voided_at',
        'voided_by',
        'void_reason',
    ];

    protected function casts(): array
    {
        return [
            'type' => OfferingType::class,
            'service_date' => 'date',
            'sunday_school_class' => SundaySchoolClass::class,
            'amount' => 'decimal:2',
            'cash_amount' => 'decimal:2',
            'mobile_money_amount' => 'decimal:2',
            'confirmed_at' => 'datetime',
            'unconfirmed_reminder_sent_at' => 'datetime',
            'duplicate_confirmed' => 'boolean',
            'voided_at' => 'datetime',
        ];
    }

    public function fund(): BelongsTo
    {
        return $this->belongsTo(Fund::class);
    }

    public function churchService(): BelongsTo
    {
        return $this->belongsTo(ChurchService::class);
    }

    public function countedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'counted_by');
    }

    public function confirmedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ledgerEntries(): MorphMany
    {
        return $this->morphMany(FundTransaction::class, 'source');
    }

    public function needsConfirmation(): bool
    {
        return ! $this->isVoided() && $this->confirmed_at === null;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
