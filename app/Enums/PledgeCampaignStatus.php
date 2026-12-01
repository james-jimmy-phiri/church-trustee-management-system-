<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PledgeCampaignStatus: string implements HasLabel
{
    case Open = 'open';
    case Closed = 'closed';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::Closed => 'Closed',
            self::Completed => 'Completed',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
