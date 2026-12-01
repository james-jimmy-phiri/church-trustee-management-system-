<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SundaySchoolClass: string implements HasLabel
{
    case Kids = 'kids';
    case Teenagers = 'teenagers';
    case Adults = 'adults';

    public function label(): string
    {
        return match ($this) {
            self::Kids => 'Kids',
            self::Teenagers => 'Teenagers',
            self::Adults => 'Adults',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
