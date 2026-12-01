<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum InventoryCondition: string implements HasLabel
{
    case Excellent = 'excellent';
    case Good = 'good';
    case Fair = 'fair';
    case Poor = 'poor';
    case Damaged = 'damaged';
    case Missing = 'missing';

    public function label(): string
    {
        return match ($this) {
            self::Excellent => 'Excellent',
            self::Good => 'Good',
            self::Fair => 'Fair',
            self::Poor => 'Poor',
            self::Damaged => 'Damaged',
            self::Missing => 'Missing',
        };
    }

    public function getLabel(): ?string
    {
        return $this->label();
    }
}
