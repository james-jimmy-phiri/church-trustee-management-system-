<x-filament-widgets::widget>
    <x-filament::section heading="Alerts">
        <ul class="space-y-2 text-sm">
            <li>Unconfirmed offerings older than 24 hours: <strong>{{ $unconfirmedOfferings }}</strong></li>
            <li>Overdue pledge campaigns: <strong>{{ $overdueCampaigns }}</strong></li>
            <li>Open inventory repairs: <strong>{{ $openRepairs }}</strong></li>
        </ul>
    </x-filament::section>
</x-filament-widgets::widget>
