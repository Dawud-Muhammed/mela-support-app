<?php

namespace App\Http\Controllers;

use App\Models\CampusCase;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UnionTeamController extends Controller
{
    public function index(): View
    {
        Gate::authorize('manageTeam', CampusCase::class);

        $members = User::orderBy('role')->orderBy('name')->get();

        return view('union.team', compact('members'));
    }

    public function invite(Request $request): RedirectResponse
    {
        Gate::authorize('manageTeam', CampusCase::class);

        $email = $request->input('email');
        if (is_string($email)) {
            $request->merge(['email' => strtolower(trim($email))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160', 'unique:users,email'],
            'role' => ['required', Rule::in([
                User::ROLE_UNION_REVIEWER,
                User::ROLE_UNION_LEAD,
                User::ROLE_INDEPENDENT_OVERSIGHT,
            ])],
            'title' => ['nullable', 'string', 'max:100'],
            'can_view_sensitive' => ['nullable', 'boolean'],
        ]);

        $plainToken = Str::random(48);
        $canViewSensitive = in_array($validated['role'], [User::ROLE_UNION_LEAD, User::ROLE_INDEPENDENT_OVERSIGHT], true)
            || $request->boolean('can_view_sensitive');

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'title' => $validated['title'] ?? match ($validated['role']) {
                User::ROLE_UNION_LEAD => 'Union Lead',
                User::ROLE_INDEPENDENT_OVERSIGHT => 'Independent Oversight Officer',
                default => 'Union Reviewer',
            },
            'can_view_sensitive' => $canViewSensitive,
            'is_active' => true,
            'password' => null,
            'invite_token_hash' => hash('sha256', $plainToken),
            'invite_expires_at' => now()->addHours(48),
        ]);

        return redirect()
            ->route('union.team.index')
            ->with('invite_link', route('union.invite.show', ['token' => $plainToken]))
            ->with('success', "Invitation created for {$validated['email']}. Share the one-time setup link securely.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('manageTeam', CampusCase::class);

        if ($user->id === $request->user()->id) {
            return back()->with('error', 'You cannot deactivate your own active session.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', "{$user->name} is now ".($user->is_active ? 'active' : 'deactivated').'.');
    }

    public function toggleSensitive(User $user): RedirectResponse
    {
        Gate::authorize('manageTeam', CampusCase::class);

        if ($user->isUnionLead()) {
            return back()->with('error', 'Union Leads always retain sensitive case access.');
        }

        $user->update(['can_view_sensitive' => ! $user->can_view_sensitive]);

        return back()->with('success', "Updated sensitive case permission for {$user->name}.");
    }

    public function regenerateInvite(User $user): RedirectResponse
    {
        Gate::authorize('manageTeam', CampusCase::class);

        $plainToken = Str::random(48);

        $updated = User::whereKey($user->id)
            ->where('is_active', true)
            ->whereNull('activated_at')
            ->update([
                'invite_token_hash' => hash('sha256', $plainToken),
                'invite_expires_at' => now()->addHours(48),
            ]);

        if ($updated === 0) {
            return redirect()->route('union.team.index')->with('error', 'Only active members awaiting setup can receive a new invite.');
        }

        return redirect()
            ->route('union.team.index')
            ->with('invite_link', route('union.invite.show', ['token' => $plainToken]))
            ->with('success', "Generated fresh 48-hour onboarding link for {$user->email}.");
    }
}
