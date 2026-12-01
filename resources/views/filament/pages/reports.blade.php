<x-filament-panels::page>
    <div class="mb-6 grid gap-4 md:grid-cols-2">
        <label class="text-sm">From
            <input type="date" wire:model.live="from" class="mt-1 block w-full rounded-lg border-gray-300">
        </label>
        <label class="text-sm">Until
            <input type="date" wire:model.live="until" class="mt-1 block w-full rounded-lg border-gray-300">
        </label>
    </div>

    @php($summary = $this->getSummary())

    <div class="grid gap-4 md:grid-cols-3">
        <x-filament::section heading="Offerings">
            {{ \App\Support\Money::format($summary['offerings']) }}
        </x-filament::section>
        <x-filament::section heading="Approved expenses">
            {{ \App\Support\Money::format($summary['expenses']) }}
        </x-filament::section>
        <x-filament::section heading="Assets on register">
            {{ $summary['assets'] }}
        </x-filament::section>
    </div>

    <x-filament::section heading="Fund balances" class="mt-4">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left">
                    <th class="py-2">Fund</th>
                    <th>Balance</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($summary['funds'] as $fund)
                    <tr>
                        <td class="py-1">{{ $fund['name'] }}</td>
                        <td>{{ \App\Support\Money::format($fund['balance']) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-panels::page>
