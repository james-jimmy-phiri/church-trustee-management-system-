<?php

namespace App\Http\Controllers;

use App\Enums\InventoryCondition;
use App\Enums\MaintenanceStatus;
use App\Models\Expense;
use App\Models\InventoryCategory;
use App\Models\InventoryItem;
use App\Models\InventoryMaintenanceLog;
use App\Models\InventoryStocktake;
use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('inventory.view'), 403);

        $items = InventoryItem::query()
            ->with(['category', 'custodian'])
            ->withCount(['maintenanceLogs as open_repairs_count' => fn ($q) => $q->where('status', '!=', MaintenanceStatus::Resolved)])
            ->when($request->filled('condition'), fn ($q) => $q->where('condition', $request->string('condition')->toString()))
            ->when($request->filled('category_id'), fn ($q) => $q->where('inventory_category_id', $request->integer('category_id')))
            ->orderBy('tag')
            ->get()
            ->map(fn (InventoryItem $i) => [
                'id' => $i->id,
                'tag' => $i->tag,
                'name' => $i->name,
                'category_id' => $i->inventory_category_id,
                'category_name' => $i->category?->name,
                'quantity' => $i->quantity,
                'serial_number' => $i->serial_number,
                'purchased_on' => $i->purchased_on?->toDateString(),
                'purchase_cost' => $i->purchase_cost !== null ? (float) $i->purchase_cost : null,
                'condition' => $i->condition->value,
                'condition_label' => $i->condition->label(),
                'location' => $i->location,
                'custodian_id' => $i->custodian_id,
                'custodian_name' => $i->custodian?->name,
                'photo_url' => $i->photo_path ? '/storage/'.$i->photo_path : null,
                'open_repairs_count' => $i->open_repairs_count,
                'is_active' => (bool) $i->is_active,
            ]);

        return Inertia::render('Inventory/Index', [
            'items' => $items,
            'categories' => InventoryCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'members' => Member::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'conditions' => collect(InventoryCondition::cases())->map(fn ($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
            'filters' => $request->only(['condition', 'category_id']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.create'), 403);

        $data = $request->validate([
            'tag' => ['required', 'string', 'max:60', 'unique:inventory_items,tag'],
            'name' => ['required', 'string', 'max:255'],
            'inventory_category_id' => ['nullable', 'exists:inventory_categories,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'purchased_on' => ['nullable', 'date'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['required', Rule::enum(InventoryCondition::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'custodian_id' => ['nullable', 'exists:members,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ]);

        $photoPath = $request->hasFile('photo') ? $request->file('photo')->store('inventory', 'public') : null;

        InventoryItem::query()->create(collect($data)->except('photo')->all() + [
            'photo_path' => $photoPath,
            'is_active' => true,
        ]);

        return back()->with('success', 'Asset registered.');
    }

    public function show(Request $request, InventoryItem $item): Response
    {
        abort_unless($request->user()?->can('inventory.view'), 403);

        $item->load([
            'category',
            'custodian',
            'custodyLogs.fromMember',
            'custodyLogs.toMember',
            'custodyLogs.recordedBy',
            'maintenanceLogs.expense',
            'maintenanceLogs.reportedBy',
        ]);

        return Inertia::render('Inventory/Show', [
            'item' => [
                'id' => $item->id,
                'tag' => $item->tag,
                'name' => $item->name,
                'inventory_category_id' => $item->inventory_category_id,
                'category_name' => $item->category?->name,
                'quantity' => $item->quantity,
                'serial_number' => $item->serial_number,
                'purchased_on' => $item->purchased_on?->toDateString(),
                'purchase_cost' => $item->purchase_cost !== null ? (float) $item->purchase_cost : null,
                'condition' => $item->condition->value,
                'condition_label' => $item->condition->label(),
                'location' => $item->location,
                'custodian_id' => $item->custodian_id,
                'custodian_name' => $item->custodian?->name,
                'photo_url' => $item->photo_path ? '/storage/'.$item->photo_path : null,
                'notes' => $item->notes,
            ],
            'custodyLogs' => $item->custodyLogs->sortByDesc('handed_over_on')->values()->map(fn ($l) => [
                'id' => $l->id,
                'handed_over_on' => $l->handed_over_on->toDateString(),
                'from_member' => $l->fromMember?->name ?? 'Unassigned',
                'to_member' => $l->toMember?->name ?? 'Unassigned',
                'notes' => $l->notes,
                'recorded_by' => $l->recordedBy?->name ?? 'System',
            ]),
            'maintenanceLogs' => $item->maintenanceLogs->sortByDesc('reported_on')->values()->map(fn ($m) => [
                'id' => $m->id,
                'reported_on' => $m->reported_on->toDateString(),
                'issue' => $m->issue,
                'status' => $m->status->value,
                'status_label' => $m->status->label(),
                'cost' => $m->cost !== null ? (float) $m->cost : null,
                'expense_id' => $m->expense_id,
                'expense_description' => $m->expense?->description,
                'resolution_notes' => $m->resolution_notes,
                'reported_by' => $m->reportedBy?->name ?? 'System',
            ]),
            'categories' => InventoryCategory::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'members' => Member::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'conditions' => collect(InventoryCondition::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()]),
            'maintenanceStatuses' => collect(MaintenanceStatus::cases())->map(fn ($s) => ['value' => $s->value, 'label' => $s->label()]),
            'expenses' => Expense::query()->whereNull('voided_at')->orderByDesc('expense_date')->limit(100)->get(['id', 'expense_date', 'description', 'amount'])->map(fn ($e) => [
                'id' => $e->id,
                'label' => $e->expense_date->format('d M Y')." — {$e->description} (MWK ".number_format((float) $e->amount, 2).')',
            ]),
        ]);
    }

    public function update(Request $request, InventoryItem $item): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'inventory_category_id' => ['nullable', 'exists:inventory_categories,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'serial_number' => ['nullable', 'string', 'max:150'],
            'condition' => ['required', Rule::enum(InventoryCondition::class)],
            'location' => ['nullable', 'string', 'max:255'],
            'custodian_id' => ['nullable', 'exists:members,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $item->update($data);

        return back()->with('success', 'Asset updated. Any custodian change was logged in custody history.');
    }

    public function storeMaintenance(Request $request, InventoryItem $item): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.manage'), 403);

        $data = $request->validate([
            'issue' => ['required', 'string', 'max:255'],
            'reported_on' => ['required', 'date'],
            'status' => ['required', Rule::enum(MaintenanceStatus::class)],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'expense_id' => ['nullable', 'exists:expenses,id'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $item->maintenanceLogs()->create($data + ['reported_by' => Auth::id()]);

        return back()->with('success', 'Maintenance log recorded.');
    }

    public function updateMaintenance(Request $request, InventoryMaintenanceLog $log): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.manage'), 403);

        $data = $request->validate([
            'status' => ['required', Rule::enum(MaintenanceStatus::class)],
            'cost' => ['nullable', 'numeric', 'min:0'],
            'expense_id' => ['nullable', 'exists:expenses,id'],
            'resolution_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $log->update($data);

        return back()->with('success', 'Maintenance log updated.');
    }

    public function stockTake(Request $request): Response
    {
        abort_unless($request->user()?->can('inventory.manage'), 403);

        $items = InventoryItem::query()
            ->with(['category', 'custodian'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get()
            ->map(fn (InventoryItem $i) => [
                'id' => $i->id,
                'tag' => $i->tag,
                'name' => $i->name,
                'category_name' => $i->category?->name,
                'custodian_name' => $i->custodian?->name ?? 'Unassigned',
                'condition' => $i->condition->value,
            ]);

        $recentStocktakes = InventoryStocktake::query()
            ->with(['takenByUser', 'lines'])
            ->latest('taken_on')
            ->limit(5)
            ->get()
            ->map(fn ($s) => [
                'id' => $s->id,
                'taken_on' => $s->taken_on->toDateString(),
                'taken_by' => $s->takenByUser?->name ?? 'Trustee',
                'total_items' => $s->lines->count(),
                'missing_count' => $s->lines->where('result', 'missing')->count(),
            ]);

        return Inertia::render('Inventory/StockTake', [
            'items' => $items,
            'conditions' => collect(InventoryCondition::cases())->map(fn ($c) => ['value' => $c->value, 'label' => $c->label()]),
            'recentStocktakes' => $recentStocktakes,
        ]);
    }

    public function storeStockTake(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('inventory.manage'), 403);

        $data = $request->validate([
            'results' => ['required', 'array'],
            'results.*' => ['required', Rule::enum(InventoryCondition::class)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $stocktake = InventoryStocktake::query()->create([
            'taken_on' => now()->toDateString(),
            'notes' => $data['notes'] ?? null,
            'taken_by' => Auth::id(),
        ]);

        foreach ($data['results'] as $itemId => $result) {
            $item = InventoryItem::find($itemId);
            if (! $item) {
                continue;
            }
            $stocktake->lines()->create([
                'inventory_item_id' => $itemId,
                'result' => $result,
            ]);
            $item->update(['condition' => $result]);
        }

        return back()->with('success', 'Yearly stock-take saved and asset conditions updated.');
    }
}
