<?php

namespace App\Filament\Concerns;

trait AuthorizesResource
{
    public static function canViewAny(): bool
    {
        return auth()->user()?->can(static::permissionPrefix().'.view') ?? false;
    }

    public static function canCreate(): bool
    {
        $user = auth()->user();

        return (bool) ($user?->can(static::permissionPrefix().'.create') || $user?->can(static::permissionPrefix().'.manage'));
    }

    public static function canEdit($record): bool
    {
        if (method_exists($record, 'isVoided') && $record->isVoided()) {
            return false;
        }

        return static::canCreate();
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    abstract protected static function permissionPrefix(): string;
}
