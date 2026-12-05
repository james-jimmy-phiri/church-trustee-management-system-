<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum FundType: string implements HasLabel
{
    case General = 'general';
    case SundaySchool = 'sunday_school';
    case Pledge = 'pledge';
    case Tithe = 'tithe';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::General => 'Church offerings',
            self::SundaySchool => 'Sunday school',
            self::Pledge => 'Pledge campaign',
            self::Tithe => 'Tithing (pastor only)',
            self::Other => 'Other / restricted',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
