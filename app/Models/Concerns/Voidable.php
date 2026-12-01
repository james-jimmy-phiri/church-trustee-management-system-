<?php

namespace App\Models\Concerns;

use App\Models\User;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;

trait Voidable
{
    public function isVoided(): bool
    {
        return $this->voided_at !== null;
    }

    public function voidedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }

    public function markVoided(string $reason, ?User $user = null): void
    {
        $this->forceFill([
            'voided_at' => now(),
            'voided_by' => $user?->id ?? Auth::id(),
            'void_reason' => $reason,
        ])->save();
    }
}
