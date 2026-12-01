<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SystemHealthWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        return auth()->user()?->can('system.jobs') ?? false;
    }

    protected function getStats(): array
    {
        $failed = Schema::hasTable('failed_jobs') ? DB::table('failed_jobs')->count() : 0;
        $pending = Schema::hasTable('jobs') ? DB::table('jobs')->count() : 0;

        return [
            Stat::make('Failed jobs', (string) $failed)->color($failed ? 'danger' : 'success'),
            Stat::make('Queued jobs', (string) $pending),
            Stat::make('App environment', config('app.env')),
        ];
    }
}
