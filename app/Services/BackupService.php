<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Spatie\Backup\BackupDestination\Backup;
use Spatie\Backup\BackupDestination\BackupDestination;
use ZipArchive;

class BackupService
{
    public function backupName(): string
    {
        return (string) config('backup.backup.name', config('app.name', 'Eagles Nest Trustees'));
    }

    /**
     * @return array<int, string>
     */
    public function configuredDisks(): array
    {
        return array_values(array_filter((array) config('backup.backup.destination.disks', ['backups'])));
    }

    /**
     * Trigger spatie/laravel-backup and return the newest created backup info.
     *
     * @return array{filename: string, path: string, disk: string, size: int, created_at: string}
     */
    public function createEncryptedBackup(bool $disableNotifications = false): array
    {
        $options = $disableNotifications ? ['--disable-notifications' => true] : [];
        $exitCode = Artisan::call('backup:run', $options);

        if ($exitCode !== 0) {
            throw new RuntimeException('Spatie backup:run failed: '.Artisan::output());
        }

        $latest = $this->listBackups()->first();

        activity()->withProperties([
            'filename' => $latest['filename'] ?? null,
            'disk' => $latest['disk'] ?? null,
            'size' => $latest['size'] ?? null,
        ])->log('backup_completed');

        return [
            'filename' => $latest['filename'] ?? 'backup.zip',
            'path' => $latest['path'] ?? '',
            'disk' => $latest['disk'] ?? ($this->configuredDisks()[0] ?? 'backups'),
            'size' => (int) ($latest['size'] ?? 0),
            'created_at' => now()->toDateTimeString(),
        ];
    }

    public function cleanOldBackups(): int
    {
        return Artisan::call('backup:clean');
    }

    public function verifyBackup(string $diskName, string $path): bool
    {
        $disk = Storage::disk($diskName);
        if (! $disk->exists($path)) {
            return false;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'spbak');
        if ($tmpFile === false) {
            return false;
        }

        try {
            $stream = $disk->readStream($path);
            if (! is_resource($stream)) {
                return false;
            }
            file_put_contents($tmpFile, stream_get_contents($stream));
            fclose($stream);

            $zip = new ZipArchive;
            if ($zip->open($tmpFile, ZipArchive::CHECKCONS) !== true) {
                return false;
            }

            try {
                if ($zip->numFiles === 0) {
                    return false;
                }

                $password = config('backup.backup.password');
                if (filled($password)) {
                    $zip->setPassword((string) $password);
                }

                // Attempt to read the first non-directory entry to verify decryption & CRC
                for ($i = 0; $i < $zip->numFiles; $i++) {
                    $stat = $zip->statIndex($i);
                    if ($stat && ! str_ends_with($stat['name'], '/')) {
                        $content = $zip->getFromIndex($i);

                        return $content !== false;
                    }
                }

                return false;
            } finally {
                $zip->close();
            }
        } catch (\Throwable) {
            return false;
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * @return Collection<int, array{disk: string, filename: string, path: string, size: int, modified_at: Carbon}>
     */
    public function listBackups(): Collection
    {
        $name = $this->backupName();

        return collect($this->configuredDisks())
            ->flatMap(function (string $diskName) use ($name) {
                $destination = BackupDestination::create($diskName, $name);
                if ($destination->connectionError !== null) {
                    return [];
                }

                return $destination->backups()->map(fn (Backup $backup) => [
                    'disk' => $diskName,
                    'filename' => basename($backup->path()),
                    'path' => $backup->path(),
                    'size' => (int) $backup->sizeInBytes(),
                    'modified_at' => Carbon::instance($backup->date()),
                ])->all();
            })
            ->sortByDesc(fn (array $item) => $item['modified_at']->timestamp)
            ->values();
    }
}
