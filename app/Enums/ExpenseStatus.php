<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ExpenseStatus: string implements HasLabel
{
    case Draft = 'draft';
    case PendingApproval = 'pending_approval';
    case PendingOverride = 'pending_override';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Voided = 'voided';

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingApproval => 'Pending approval',
            self::PendingOverride => 'Needs pastor override',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Voided => 'Voided',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
