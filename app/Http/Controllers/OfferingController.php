<?php

namespace App\Http\Controllers;

use App\Enums\OfferingType;
use App\Enums\SundaySchoolClass;
use App\Models\ChurchService;
use App\Models\Offering;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class OfferingController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('offerings.view'), 403);

        $offerings = Offering::query()
            ->with('churchService')
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->string('type')->toString()))
            ->when($request->filled('class'), fn ($q) => $q->where('sunday_school_class', $request->string('class')->toString()))
            ->when($request->filled('from'), fn ($q) => $q->whereDate('service_date', '>=', $request->string('from')->toString()))
            ->when($request->filled('until'), fn ($q) => $q->whereDate('service_date', '<=', $request->string('until')->toString()))
            ->orderByDesc('service_date')
            ->orderByDesc('created_at')
            ->limit(200)
            ->get()
            ->map(fn (Offering $o) => [
                'id' => $o->id,
                'service_date' => $o->service_date->toDateString(),
                'day_of_week' => $o->day_of_week,
                'type' => $o->type->value,
                'type_label' => $o->type->label(),
                'church_service_id' => $o->church_service_id,
                'service_name' => $o->churchService?->name,
                'sunday_school_class' => $o->sunday_school_class?->value,
                'sunday_school_label' => $o->sunday_school_class?->label(),
                'category_label' => $o->type === OfferingType::SundaySchool
                    ? 'Sunday School · '.($o->sunday_school_class?->label() ?? 'General')
                    : ($o->churchService?->name ?? 'Church Service'),
                'amount' => (float) $o->amount,
                'description' => $o->description,
            ]);

        $sundaySchoolBreakdown = collect(SundaySchoolClass::cases())->map(function (SundaySchoolClass $cls) use ($offerings) {
            $subset = $offerings->where('type', OfferingType::SundaySchool->value)
                ->where('sunday_school_class', $cls->value);

            return [
                'value' => $cls->value,
                'label' => $cls->label(),
                'count' => $subset->count(),
                'total' => round((float) $subset->sum('amount'), 2),
            ];
        })->values();

        return Inertia::render('Offerings/Index', [
            'offerings' => $offerings->values(),
            'summary' => [
                'total' => round((float) $offerings->sum('amount'), 2),
                'church_service_total' => round((float) $offerings->where('type', OfferingType::ChurchService->value)->sum('amount'), 2),
                'sunday_school_total' => round((float) $offerings->where('type', OfferingType::SundaySchool->value)->sum('amount'), 2),
                'count' => $offerings->count(),
            ],
            'sundaySchoolBreakdown' => $sundaySchoolBreakdown,
            'filters' => [
                'type' => $request->string('type')->toString(),
                'class' => $request->string('class')->toString(),
                'from' => $request->string('from')->toString(),
                'until' => $request->string('until')->toString(),
            ],
            'services' => ChurchService::query()->where('is_active', true)->orderBy('sort_order')->get(['id', 'name']),
            'sundaySchoolClasses' => collect(SundaySchoolClass::cases())->map(fn ($c) => [
                'value' => $c->value,
                'label' => $c->label(),
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('offerings.create'), 403);

        $data = $request->validate([
            'service_date' => ['required', 'date', 'before_or_equal:today'],
            'type' => ['required', Rule::enum(OfferingType::class)],
            'church_service_id' => ['nullable', 'required_if:type,church_service', 'exists:church_services,id'],
            'sunday_school_class' => ['nullable', 'required_if:type,sunday_school', Rule::enum(SundaySchoolClass::class)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string', 'max:1000'],
            'duplicate_confirmed' => ['boolean'],
        ]);

        $duplicateExists = Offering::query()
            ->whereDate('service_date', $data['service_date'])
            ->where('type', $data['type'])
            ->when($data['type'] === OfferingType::ChurchService->value, fn ($q) => $q->where('church_service_id', $data['church_service_id']))
            ->when($data['type'] === OfferingType::SundaySchool->value, fn ($q) => $q->where('sunday_school_class', $data['sunday_school_class']))
            ->exists();

        if ($duplicateExists && empty($data['duplicate_confirmed'])) {
            throw ValidationException::withMessages([
                'duplicate_confirmed' => 'An offering already exists for this date and service/class. Tick "Confirm duplicate" if this is an additional entry.',
            ]);
        }

        Offering::query()->create([
            'service_date' => $data['service_date'],
            'type' => $data['type'],
            'church_service_id' => $data['type'] === OfferingType::ChurchService->value ? $data['church_service_id'] : null,
            'sunday_school_class' => $data['type'] === OfferingType::SundaySchool->value ? $data['sunday_school_class'] : null,
            'amount' => $data['amount'],
            'description' => $data['description'] ?? null,
            'duplicate_confirmed' => (bool) ($data['duplicate_confirmed'] ?? false),
        ]);

        return back()->with('success', 'Offering recorded and credited to ledger.');
    }
}
