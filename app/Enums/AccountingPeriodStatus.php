<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AccountingPeriodStatus: string implements HasLabel
{
    case Open = 'open';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
