<?php

namespace App\Filament\Pages;

use App\Enums\InventoryCondition;
use App\Models\InventoryItem;
use App\Models\InventoryStocktake;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Auth;

class StockTake extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Assets';

    protected static ?string $navigationLabel = 'Yearly stock-take';

    protected string $view = 'filament.pages.stock-take';

    /** @var array<string, string> */
    public array $results = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('inventory.manage') ?? false;
    }

    public function mount(): void
    {
        foreach (InventoryItem::query()->where('is_active', true)->get() as $item) {
            $this->results[$item->id] = $item->condition->value;
        }
    }

    public function items()
    {
        return InventoryItem::query()->where('is_active', true)->orderBy('name')->get();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save stock-take')
                ->action(function (): void {
                    $stocktake = InventoryStocktake::query()->create([
                        'taken_on' => now()->toDateString(),
                        'taken_by' => Auth::id(),
                    ]);

                    foreach ($this->results as $itemId => $result) {
                        $stocktake->lines()->create([
                            'inventory_item_id' => $itemId,
                            'result' => $result,
                        ]);

                        $item = InventoryItem::query()->find($itemId);
                        if ($item && InventoryCondition::tryFrom($result)) {
                            $item->update(['condition' => $result]);
                        }
                    }

                    Notification::make()->title('Stock-take saved')->success()->send();
                }),
        ];
    }
}
