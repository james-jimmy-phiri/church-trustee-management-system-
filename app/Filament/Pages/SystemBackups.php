<?php

namespace App\Filament\Pages;

use App\Services\BackupService;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class SystemBackups extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedShieldCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'System';

    protected static ?string $navigationLabel = 'Encrypted Backups';

    protected string $view = 'filament.pages.system-backups';

    public static function canAccess(): bool
    {
        return auth()->user()?->can('system.config') ?? false;
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function backups(): Collection
    {
        return app(BackupService::class)->listBackups();
    }

    /**
     * @return array<int, string>
     */
    public function configuredDisks(): array
    {
        return app(BackupService::class)->configuredDisks();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createBackup')
                ->label('Run Encrypted Backup Now')
                ->icon('heroicon-o-arrow-down-tray')
                ->requiresConfirmation()
                ->action(function (): void {
                    $result = app(BackupService::class)->createEncryptedBackup();
                    Notification::make()
                        ->title('Encrypted backup created')
                        ->body("{$result['filename']} ({$result['disk']})")
                        ->success()
                        ->send();
                }),
            Action::make('cleanBackups')
                ->label('Clean Old Backups')
                ->color('gray')
                ->requiresConfirmation()
                ->action(function (): void {
                    app(BackupService::class)->cleanOldBackups();
                    Notification::make()
                        ->title('Backup cleanup finished')
                        ->success()
                        ->send();
                }),
        ];
    }

    public function verify(string $disk, string $path): void
    {
        $ok = app(BackupService::class)->verifyBackup($disk, $path);
        $name = basename($path);
        if ($ok) {
            Notification::make()->title('Backup verified')->body("{$name} on [{$disk}] decrypted and validated cleanly.")->success()->send();
        } else {
            Notification::make()->title('Verification failed')->body("{$name} on [{$disk}] failed integrity check.")->danger()->send();
        }
    }

    public function download(string $disk, string $path)
    {
        abort_unless(auth()->user()?->can('system.config'), 403);

        $backup = $this->backups()->first(fn (array $b) => $b['disk'] === $disk && $b['path'] === $path);
        abort_unless($backup !== null, 404);

        return Storage::disk($disk)->download($path, $backup['filename']);
    }
}
