<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum OfferingType: string implements HasLabel
{
    case ChurchService = 'church_service';
    case SundaySchool = 'sunday_school';

    public function label(): string
    {
        return match ($this) {
            self::ChurchService => 'Church service',
            self::SundaySchool => 'Sunday school',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
