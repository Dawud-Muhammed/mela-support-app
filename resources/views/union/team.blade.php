<x-union-layout title="Team & Invites" subtitle="Authorized reviewers and one-time onboarding links">
    <div class="space-y-6">
        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <a href="{{ route('union.cases.index') }}" class="text-xs font-bold uppercase tracking-wider text-sky-700 hover:underline">← Back to Union Inbox</a>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight sm:text-3xl">Authorized Reviewers &amp; Invites</h1>
            <p class="mt-1 text-sm text-adaptive-muted">
                There is no public signup and no default password. Invite Union reviewers or Independent Oversight officers using one-time setup links.
            </p>
        </div>

        @if (session('invite_link'))
            <div class="glass-card rounded-3xl p-6 border-emerald-300">
                <div class="surface-readable rounded-2xl p-5 text-slate-900">
                    <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">One-Time Setup Link (Expires in 48 hours)</p>
                    <p class="mt-2 break-all rounded-xl bg-slate-100 p-3 font-mono text-xs text-slate-800">{{ session('invite_link') }}</p>
                </div>
            </div>
        @endif

        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="surface-readable rounded-2xl p-6 text-slate-900">
                <h2 class="text-lg font-bold">Invite Authorized Member</h2>
                <form action="{{ route('union.team.invite') }}" method="POST" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-bold text-slate-600">Full Name *</label>
                        <input type="text" name="name" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600">Institutional Email *</label>
                        <input type="email" name="email" required class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600">Role *</label>
                        <select name="role" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                            <option value="union_reviewer">Union Reviewer</option>
                            <option value="union_lead">Union Lead (Full Access + CMS)</option>
                            <option value="independent_oversight">Independent BiT Oversight</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-600">Title</label>
                        <input type="text" name="title" placeholder="e.g. Academic Affairs Rep" class="mt-1 w-full rounded-xl border-slate-300 text-sm">
                    </div>
                    <div class="sm:col-span-2 lg:col-span-4 flex flex-wrap items-center justify-between gap-4">
                        <label class="inline-flex items-center gap-2 text-xs font-semibold text-slate-700">
                            <input type="checkbox" name="can_view_sensitive" value="1" class="rounded border-slate-300">
                            <span>Authorize viewing sensitive/restricted Union cases</span>
                        </label>
                        <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-6 py-2.5 text-sm">Generate Invite Link</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="glass-card rounded-[2rem] p-6">
            <div class="space-y-3">
                @foreach ($members as $member)
                    <div class="surface-readable rounded-2xl p-4 sm:p-5 text-slate-900 flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <p class="text-sm font-bold">{{ $member->name }}</p>
                                <span class="rounded-full bg-slate-900 px-2.5 py-0.5 text-[11px] font-bold text-white">{{ $member->roleLabel() }}</span>
                                @if(!$member->activated_at)
                                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-bold text-amber-800">Pending Invite</span>
                                @endif
                                @if(!$member->is_active)
                                    <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">Inactive</span>
                                @endif
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ $member->email }} @if($member->title) · {{ $member->title }} @endif</p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            @if(!$member->isUnionLead() && $member->isUnionStaff())
                                <form action="{{ route('union.team.toggle-sensitive', $member) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-xl border border-slate-300 px-3 py-1.5 text-xs font-semibold {{ $member->can_view_sensitive ? 'bg-rose-50 text-rose-800 border-rose-200' : 'bg-white text-slate-700' }}">
                                        {{ $member->can_view_sensitive ? 'Sensitive: Allowed' : 'Sensitive: Restricted' }}
                                    </button>
                                </form>
                            @endif

                            @if(!$member->activated_at)
                                <form action="{{ route('union.team.regenerate-invite', $member) }}" method="POST">
                                    @csrf
                                    <button type="submit" class="rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-bold text-sky-800">Re-issue Invite</button>
                                </form>
                            @endif

                            @if($member->id !== auth()->id())
                                <form action="{{ route('union.team.toggle-active', $member) }}" method="POST">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-bold text-slate-800">
                                        {{ $member->is_active ? 'Deactivate' : 'Activate' }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</x-union-layout>
