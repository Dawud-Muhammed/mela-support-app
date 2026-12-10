@php
    $user = auth()->user();
    $isOversight = $user->isIndependentOversight();
@endphp
<x-portal-layout :title="$isOversight ? 'Independent Oversight Inbox' : 'Students’ Union Inbox'">
    <div class="space-y-6">
        <!-- Workspace Header -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-adaptive-muted">
                        {{ $isOversight ? 'Independent BiT Oversight' : 'BiT Students’ Union Casework' }}
                    </p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">
                        {{ $isOversight ? 'Oversight Case Inbox' : 'Students’ Union Inbox' }}
                    </h1>
                    <p class="mt-1 text-sm text-adaptive-muted">
                        Signed in as <strong>{{ $user->name }}</strong> ({{ $user->roleLabel() }})
                        @if($user->isUnionStaff() && !$user->canViewSensitiveCases())
                            · <span class="text-amber-700 font-semibold">Sensitive cases restricted to Union Leads</span>
                        @endif
                    </p>
                </div>

                @if($user->isUnionLead())
                    <div class="flex flex-wrap gap-2.5">
                        <a href="{{ route('union.cms.edit') }}" data-glass-lens class="glass-btn glass-btn-tinted px-4 py-2.5 text-xs sm:text-sm">
                            <x-icon name="sliders" class="h-4 w-4" />
                            <span>CMS &amp; UI/UX</span>
                        </a>
                        <a href="{{ route('union.team.index') }}" data-glass-lens class="glass-btn glass-btn-primary px-4 py-2.5 text-xs sm:text-sm">
                            <x-icon name="users" class="h-4 w-4" />
                            <span>Team &amp; Invites</span>
                        </a>
                    </div>
                @endif
            </div>

            <!-- Casework Metrics Strip -->
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ([
                    ['All Cases', $counts['all'], 'all', 'bg-white/80 text-slate-900'],
                    ['New', $counts['new'], 'new', 'bg-sky-50/90 text-sky-900'],
                    ['Under review', $counts['under_review'], 'under_review', 'bg-indigo-50/90 text-indigo-900'],
                    ['Sent to office', $counts['sent_to_office'], 'sent_to_office', 'bg-amber-50/90 text-amber-900'],
                    ['Waiting info', $counts['waiting_for_info'], 'waiting_for_info', 'bg-rose-50/90 text-rose-900'],
                    ['Resolved', $counts['resolved'], 'resolved', 'bg-emerald-50/90 text-emerald-900'],
                ] as [$label, $num, $statusVal, $cardCls])
                    <a href="{{ route('union.cases.index', array_merge(request()->except('page'), ['status' => $statusVal])) }}"
                       class="rounded-2xl border border-white/70 p-3.5 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md {{ $cardCls }} {{ $statusFilter === $statusVal ? 'ring-2 ring-sky-500' : '' }}">
                        <p class="text-[11px] font-bold uppercase tracking-wider opacity-70">{{ $label }}</p>
                        <p class="mt-1 text-2xl font-extrabold">{{ $num }}</p>
                    </a>
                @endforeach
            </div>

            @if($counts['follow_up_due'] > 0 || $counts['telegram_failed'] > 0)
                <div class="mt-4 flex flex-wrap gap-2.5">
                    @if($counts['follow_up_due'] > 0)
                        <a href="{{ route('union.cases.index', ['scope' => 'follow_up_due']) }}" class="inline-flex items-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-3.5 py-1.5 text-xs font-bold text-amber-900 hover:bg-amber-100">
                            <x-icon name="clock" class="h-3.5 w-3.5" />
                            <span>{{ $counts['follow_up_due'] }} {{ Str::plural('case', $counts['follow_up_due']) }} with follow-up due</span>
                        </a>
                    @endif
                    @if($counts['telegram_failed'] > 0)
                        <a href="{{ route('union.cases.index', ['scope' => 'telegram_failed']) }}" class="inline-flex items-center gap-2 rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-1.5 text-xs font-bold text-rose-900 hover:bg-rose-100">
                            <x-icon name="shield-alert" class="h-3.5 w-3.5" />
                            <span>{{ $counts['telegram_failed'] }} Telegram {{ Str::plural('alert', $counts['telegram_failed']) }} need retry</span>
                        </a>
                    @endif
                </div>
            @endif
        </div>

        <!-- Search & Filters -->
        <div class="glass-card rounded-[2rem] p-5 sm:p-6 space-y-4">
            <!-- Liquid Glass Status Tabs -->
            <div class="overflow-x-auto pb-1">
                <div class="glass-tabs" data-glass-tabs role="navigation" aria-label="Filter cases by status">
                    <div class="glass-tab-indicator" aria-hidden="true"></div>
                    @foreach (['all' => 'All'] + \App\Models\CampusCase::STATUSES as $key => $label)
                        <a
                            href="{{ route('union.cases.index', array_merge(request()->except('page'), ['status' => $key])) }}"
                            class="glass-tab whitespace-nowrap"
                            data-active="{{ $statusFilter === $key ? 'true' : 'false' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>

            <form method="GET" action="{{ route('union.cases.index') }}" class="grid gap-3 md:grid-cols-[1.5fr_1fr_1fr_auto]">
                <input type="hidden" name="status" value="{{ $statusFilter }}">

                <div class="relative">
                    <input
                        type="search"
                        name="q"
                        value="{{ $search }}"
                        placeholder="Search reference, subject, office contacted, reporter name or ID..."
                        class="w-full rounded-xl border-slate-300 bg-white/90 px-4 py-2.5 text-sm text-slate-900 shadow-sm focus:border-sky-500 focus:ring-sky-500"
                    >
                </div>

                <select name="category" class="rounded-xl border-slate-300 bg-white/90 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm">
                    <option value="all">All categories</option>
                    @foreach ($categories as $cat)
                        <option value="{{ $cat->id }}" @selected((string) $categoryFilter === (string) $cat->id)>{{ $cat->name }}</option>
                    @endforeach
                </select>

                <select name="scope" class="rounded-xl border-slate-300 bg-white/90 px-3.5 py-2.5 text-sm text-slate-900 shadow-sm">
                    <option value="all" @selected($scopeFilter === 'all')>All assignees</option>
                    <option value="mine" @selected($scopeFilter === 'mine')>Assigned to me</option>
                    <option value="unassigned" @selected($scopeFilter === 'unassigned')>Unassigned</option>
                    <option value="follow_up_due" @selected($scopeFilter === 'follow_up_due')>Follow-up due (24h / overdue)</option>
                    @if($user->canViewSensitiveCases())
                        <option value="sensitive" @selected($scopeFilter === 'sensitive')>Sensitive only</option>
                    @endif
                    <option value="telegram_failed" @selected($scopeFilter === 'telegram_failed')>Telegram failed</option>
                </select>

                <div class="flex gap-2">
                    <button type="submit" data-glass-lens class="glass-btn glass-btn-primary px-5 py-2.5 text-sm">Filter</button>
                    @if($search !== '' || $statusFilter !== 'all' || ($categoryFilter && $categoryFilter !== 'all') || $scopeFilter !== 'all')
                        <a href="{{ route('union.cases.index') }}" class="glass-btn glass-btn-tinted px-4 py-2.5 text-sm">Reset</a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Cases Table / Cards -->
        <div class="glass-card rounded-[2rem] p-4 sm:p-6">
            @if($cases->isEmpty())
                <div class="surface-readable rounded-2xl p-10 text-center text-slate-700">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500">
                        <x-icon name="inbox" class="h-6 w-6" />
                    </div>
                    <h2 class="mt-4 text-lg font-bold text-slate-900">No cases match these filters</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        When a student or staff member submits a concern, it will appear here immediately for Union review.
                    </p>
                </div>
            @else
                <div class="space-y-3">
                    @foreach ($cases as $case)
                        <article class="surface-readable rounded-2xl p-4 sm:p-5 text-slate-900 transition hover:border-sky-300 hover:shadow-md">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
                                <div class="min-w-0 space-y-1.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-lg bg-slate-900 px-2.5 py-0.5 font-mono text-xs font-bold text-white">{{ $case->reference }}</span>
                                        <x-status-badge :status="$case->status" />
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">
                                            {{ $case->category?->name ?? 'General' }}
                                        </span>
                                        @if($case->is_sensitive)
                                            <span class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">Sensitive</span>
                                        @endif
                                        @if($case->is_anonymous)
                                            <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-500">Anonymous</span>
                                        @endif
                                        @if($case->telegram_status === \App\Models\CampusCase::TELEGRAM_FAILED)
                                            <span class="rounded-full bg-rose-100 px-2.5 py-0.5 text-[11px] font-bold text-rose-700">Telegram alert failed</span>
                                        @endif
                                    </div>

                                    <h2 class="text-base font-bold text-slate-900">
                                        <a href="{{ route('union.cases.show', ['case' => $case->reference]) }}" class="hover:text-sky-700 transition">
                                            {{ $case->subject }}
                                        </a>
                                    </h2>

                                    <div class="flex flex-wrap gap-x-5 gap-y-1 text-xs text-slate-600">
                                        <span>
                                            <strong>Handler:</strong>
                                            {{ $case->assignedUser?->name ?? 'Unassigned' }}
                                        </span>
                                        @if($case->referred_office)
                                            <span><strong>Referred to:</strong> {{ $case->referred_office }}</span>
                                        @endif
                                        <span>
                                            <strong>Follow-up:</strong>
                                            @if($case->next_follow_up_at)
                                                <span class="{{ $case->isFollowUpOverdue() ? 'font-bold text-rose-700' : ($case->isFollowUpDueSoon() ? 'font-bold text-amber-700' : '') }}">
                                                    {{ $case->next_follow_up_at->format('M j, Y · g:i A') }}
                                                    @if($case->isFollowUpOverdue()) (Overdue) @endif
                                                </span>
                                            @else
                                                <span class="text-slate-400">Not scheduled</span>
                                            @endif
                                        </span>
                                        <span class="text-slate-400">Submitted {{ $case->created_at->diffForHumans() }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 shrink-0">
                                    <a href="{{ route('union.cases.show', ['case' => $case->reference]) }}" data-glass-lens class="glass-btn glass-btn-primary px-4 py-2.5 text-xs sm:text-sm">
                                        <span>Open Case</span>
                                        <x-icon name="arrow-right" class="h-4 w-4" />
                                    </a>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                <div class="mt-5">
                    {{ $cases->links() }}
                </div>
            @endif
        </div>
    </div>
</x-portal-layout>
