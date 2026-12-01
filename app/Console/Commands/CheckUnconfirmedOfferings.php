<?php

namespace App\Console\Commands;

use App\Models\Offering;
use App\Models\User;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Console\Command;

class CheckUnconfirmedOfferings extends Command
{
    protected $signature = 'church:check-unconfirmed-offerings';

    protected $description = 'Notify trustees about offerings awaiting second-counter confirmation beyond the configured window.';

    public function handle(): int
    {
        $hours = (int) config('church.offering_confirm_hours', 24);
        $cutoff = now()->subHours($hours);

        $offerings = Offering::query()
            ->with(['churchService', 'countedByUser'])
            ->whereNull('voided_at')
            ->whereNull('confirmed_at')
            ->whereNull('unconfirmed_reminder_sent_at')
            ->where('created_at', '<=', $cutoff)
            ->get();

        if ($offerings->isEmpty()) {
            $this->info('No overdue unconfirmed offerings found.');

            return self::SUCCESS;
        }

        $trustees = User::query()
            ->where('is_active', true)
            ->permission('offerings.create')
            ->get();

        if ($trustees->isEmpty()) {
            $this->warn('No active trustees found to notify.');

            return self::SUCCESS;
        }

        $notifiedCount = 0;

        foreach ($offerings as $offering) {
            $recipients = $trustees->reject(fn (User $user) => $user->id === $offering->counted_by);
            if ($recipients->isEmpty()) {
                $recipients = $trustees;
            }

            $serviceLabel = $offering->sunday_school_class?->label()
                ?? $offering->churchService?->name
                ?? $offering->type->label();

            Notification::make()
                ->title('Unconfirmed offering needs second count')
                ->body(sprintf(
                    '%s offering on %s (%s) recorded by %s has not been confirmed after %d hours.',
                    $serviceLabel,
                    $offering->service_date->format('d M Y'),
                    Money::format($offering->amount),
                    $offering->countedByUser?->name ?? 'a trustee',
                    $hours,
                ))
                ->warning()
                ->actions([
                    Action::make('review')
                        ->label('Review offerings')
                        ->url('/admin/offerings'),
                ])
                ->sendToDatabase($recipients);

            $offering->update(['unconfirmed_reminder_sent_at' => now()]);
            $notifiedCount++;
        }

        $this->info("Sent reminders for {$notifiedCount} unconfirmed offering(s).");

        return self::SUCCESS;
    }
}
