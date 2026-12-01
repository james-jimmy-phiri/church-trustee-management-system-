<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MaintenanceStatus: string implements HasLabel
{
    case Open = 'open';
    case InProgress = 'in_progress';
    case Resolved = 'resolved';

    public function label(): string
    {
        return match ($this) {
            self::Open => 'Open',
            self::InProgress => 'In progress',
            self::Resolved => 'Resolved',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
