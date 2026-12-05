<?php

namespace App\Models;

use App\Enums\OfferingType;
use App\Enums\SundaySchoolClass;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

class Offering extends Model
{
    use HasUlids, LogsActivity, SoftDeletes;

    protected $fillable = [
        'type',
        'service_date',
        'day_of_week',
        'church_service_id',
        'sunday_school_class',
        'amount',
        'description',
        'fund_id',
        'duplicate_confirmed',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => OfferingType::class,
            'service_date' => 'date',
            'sunday_school_class' => SundaySchoolClass::class,
            'amount' => 'decimal:2',
            'duplicate_confirmed' => 'boolean',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function ledgerEntries(): MorphMany
    {
        return $this->morphMany(FundTransaction::class, 'source');
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logFillable()->logOnlyDirty();
    }
}
