<x-filament-panels::page>
    <x-filament::section heading="Automated Daily Encrypted Backups (Spatie Backup)">
        <p class="mb-2 text-sm text-gray-600 dark:text-gray-400">
            Daily backups run automatically via <code>backup:run</code> at 02:00 (with cleanup at 01:00 and health monitoring at 03:00).
            Archives include the database dump and uploaded vouchers/inventory photos, encrypted with AES-256.
        </p>
        <p class="mb-4 text-xs text-gray-500">
            Configured destination disks: <strong>{{ implode(', ', $this->configuredDisks()) }}</strong>
            (set <code>BACKUP_DISKS=backups,s3</code> in <code>.env</code> for off-site cloud replication).
        </p>

        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b text-left">
                        <th class="py-2">Backup Archive</th>
                        <th>Disk</th>
                        <th>Created At</th>
                        <th class="text-right">Size</th>
                        <th class="text-right">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($this->backups() as $backup)
                        <tr class="border-b border-gray-100 dark:border-gray-800">
                            <td class="py-2 font-mono text-xs">{{ $backup['filename'] }}</td>
                            <td><span class="rounded bg-gray-100 px-2 py-0.5 text-xs font-medium dark:bg-gray-800">{{ $backup['disk'] }}</span></td>
                            <td>{{ $backup['modified_at']->format('d M Y, H:i:s') }}</td>
                            <td class="text-right">{{ number_format($backup['size'] / 1024, 1) }} KB</td>
                            <td class="text-right space-x-2">
                                <x-filament::button size="xs" color="gray" wire:click="verify('{{ $backup['disk'] }}', '{{ $backup['path'] }}')">
                                    Verify
                                </x-filament::button>
                                <x-filament::button size="xs" color="primary" wire:click="download('{{ $backup['disk'] }}', '{{ $backup['path'] }}')">
                                    Download (.zip)
                                </x-filament::button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-6 text-center text-gray-500">
                                No encrypted backups found yet. Click "Run Encrypted Backup Now" above to create one.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-panels::page>
