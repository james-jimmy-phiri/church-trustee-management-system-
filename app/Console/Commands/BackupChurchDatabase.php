<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupChurchDatabase extends Command
{
    protected $signature = 'church:backup {--verify : Verify the created backup archive immediately}';

    protected $description = 'Run an encrypted Spatie backup of the church database and uploaded vouchers/photos.';

    public function handle(BackupService $backups): int
    {
        $result = $backups->createEncryptedBackup();
        $kb = number_format($result['size'] / 1024, 1);

        $this->info("Encrypted backup created on [{$result['disk']}]: {$result['filename']} ({$kb} KB)");

        if ($this->option('verify') && $result['path'] !== '') {
            if (! $backups->verifyBackup($result['disk'], $result['path'])) {
                $this->error('Backup verification failed!');

                return self::FAILURE;
            }
            $this->info('Backup integrity and encryption verified.');
        }

        return self::SUCCESS;
    }
}
