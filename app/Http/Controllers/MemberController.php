<?php

namespace App\Http\Controllers;

use App\Models\Member;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MemberController extends Controller
{
    public function index(Request $request): Response
    {
        abort_unless($request->user()?->can('members.view'), 403);

        $members = Member::query()
            ->withCount(['pledges as active_pledges_count' => fn ($q) => $q->whereNull('voided_at')])
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->string('search').'%';
                $q->where('name', 'like', $term)->orWhere('phone', 'like', $term);
            })
            ->orderBy('name')
            ->get()
            ->map(fn (Member $m) => [
                'id' => $m->id,
                'name' => $m->name,
                'phone' => $m->phone,
                'email' => $m->email,
                'is_guest' => (bool) $m->is_guest,
                'is_active' => (bool) $m->is_active,
                'notes' => $m->notes,
                'active_pledges_count' => $m->active_pledges_count,
            ]);

        return Inertia::render('Members/Index', [
            'members' => $members,
            'search' => $request->string('search')->toString(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()?->can('members.create') || $request->user()?->can('pledges.create'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_guest' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        Member::query()->create($data + ['is_active' => true]);

        return back()->with('success', 'Member added to directory.');
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        abort_unless($request->user()?->can('members.manage'), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'is_guest' => ['boolean'],
            'is_active' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $member->update($data);

        return back()->with('success', 'Member record updated.');
    }
}
