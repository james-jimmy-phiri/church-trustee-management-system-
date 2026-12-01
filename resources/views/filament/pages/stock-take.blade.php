<x-filament-panels::page>
    <div class="space-y-3">
        @foreach ($this->items() as $item)
            <div class="flex flex-col gap-2 rounded-xl border border-gray-200 p-3 dark:border-gray-700 md:flex-row md:items-center md:justify-between">
                <div>
                    <div class="font-medium">{{ $item->tag }} — {{ $item->name }}</div>
                    <div class="text-sm text-gray-500">{{ $item->location }} · {{ $item->custodian?->name }}</div>
                </div>
                <select wire:model="results.{{ $item->id }}" class="rounded-lg border-gray-300 text-sm">
                    <option value="excellent">Found — excellent</option>
                    <option value="good">Found — good</option>
                    <option value="fair">Found — fair</option>
                    <option value="poor">Found — poor</option>
                    <option value="damaged">Damaged</option>
                    <option value="missing">Missing</option>
                </select>
            </div>
        @endforeach
    </div>
</x-filament-panels::page>
