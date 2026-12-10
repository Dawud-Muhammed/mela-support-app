@php
    $user = auth()->user();
    $isOversight = $user->isIndependentOversight();
    $hasFilters = $search !== '' || $statusFilter !== 'all' || ($categoryFilter && $categoryFilter !== 'all') || $scopeFilter !== 'all';
    $metrics = [
        'all' => ['All cases', 'bg-slate-400'],
        'new' => ['New', 'bg-sky-500'],
        'under_review' => ['Under review', 'bg-violet-500'],
        'sent_to_office' => ['Sent to office', 'bg-amber-500'],
        'waiting_for_info' => ['Waiting for info', 'bg-rose-500'],
        'resolved' => ['Resolved', 'bg-emerald-500'],
    ];
@endphp
<x-union-layout :title="$isOversight ? 'Oversight Case Inbox' : 'Students’ Union Inbox'">
    <header class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">{{ $isOversight ? 'Oversight Case Inbox' : 'Students’ Union Inbox' }}</h1>
            <p class="mt-2 text-sm text-muted">Review campus reports, assign reviewers, and schedule follow-ups.</p>
        </div>
        @if($user->isUnionStaff() && !$user->canViewSensitiveCases())
            <p class="inline-flex items-center gap-2 text-sm text-muted"><x-icon name="lock" class="h-4 w-4 shrink-0" /> Sensitive access restricted</p>
        @endif
    </header>

    <nav class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 sm:gap-3 xl:grid-cols-6" aria-label="Filter cases by status">
        @foreach ($metrics as $status => [$label, $dot])
            @php($selected = $statusFilter === $status)
            <a href="{{ route('union.cases.index', array_merge(request()->except('page'), ['status' => $status])) }}"
                @if($selected) aria-current="true" @endif
                class="rounded-xl border px-3.5 py-3 transition-colors sm:px-4 {{ $selected ? 'border-[var(--accent)] bg-[var(--accent-soft)] text-[var(--accent-ink)]' : 'border-[var(--line)] bg-[var(--surface)] hover:border-[var(--accent)] hover:bg-[var(--surface-subtle)]' }}">
                <span class="flex items-center gap-2 text-xs font-semibold {{ $selected ? '' : 'text-muted' }}">
                    <span class="size-2 shrink-0 rounded-full {{ $dot }}" aria-hidden="true"></span>
                    {{ $label }}
                </span>
                <span class="mt-1 block text-2xl font-bold tabular-nums">{{ $counts[$status] }}</span>
            </a>
        @endforeach
    </nav>

    @if($counts['follow_up_due'] > 0 || $counts['telegram_failed'] > 0)
        <div class="flex flex-wrap gap-2">
            @if($counts['follow_up_due'] > 0)
                <a href="{{ route('union.cases.index', ['scope' => 'follow_up_due']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 text-sm font-semibold text-amber-900 transition-colors hover:bg-amber-100">
                    <x-icon name="clock" class="h-4 w-4 shrink-0" />
                    {{ $counts['follow_up_due'] }} {{ Str::plural('case', $counts['follow_up_due']) }} with follow-up due
                </a>
            @endif
            @if($counts['telegram_failed'] > 0)
                <a href="{{ route('union.cases.index', ['scope' => 'telegram_failed']) }}" class="inline-flex min-h-11 items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 text-sm font-semibold text-rose-900 transition-colors hover:bg-rose-100">
                    <x-icon name="shield-alert" class="h-4 w-4 shrink-0" />
                    {{ $counts['telegram_failed'] }} Telegram {{ Str::plural('alert', $counts['telegram_failed']) }} to retry
                </a>
            @endif
        </div>
    @endif

    <section class="panel p-4 sm:p-5" aria-labelledby="case-filters-heading">
        <h2 id="case-filters-heading" class="sr-only">Search and filter cases</h2>
        <form method="GET" action="{{ route('union.cases.index') }}" class="grid items-end gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(15rem,1.5fr)_minmax(9rem,1fr)_minmax(10rem,1fr)_auto]">
            <input type="hidden" name="status" value="{{ $statusFilter }}">
            <div class="min-w-0 sm:col-span-2 xl:col-span-1">
                <label for="case-search" class="field-label mb-1.5">Search cases</label>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" />
                    <input id="case-search" type="search" name="q" value="{{ $search }}" placeholder="Reference, subject, name, or office" class="field-control !pl-10">
                </div>
            </div>
            <div class="min-w-0">
                <label for="case-category" class="field-label mb-1.5">Category</label>
                <select id="case-category" name="category" class="field-control">
                    <option value="all">All categories</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) $categoryFilter === (string) $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-0">
                <label for="case-scope" class="field-label mb-1.5">Scope</label>
                <select id="case-scope" name="scope" class="field-control">
                    <option value="all" @selected($scopeFilter === 'all')>All assignees</option>
                    <option value="mine" @selected($scopeFilter === 'mine')>Assigned to me</option>
                    <option value="unassigned" @selected($scopeFilter === 'unassigned')>Unassigned</option>
                    <option value="follow_up_due" @selected($scopeFilter === 'follow_up_due')>Follow-up due (24h / overdue)</option>
                    @if($user->canViewSensitiveCases())
                        <option value="sensitive" @selected($scopeFilter === 'sensitive')>Sensitive only</option>
                    @endif
                    <option value="telegram_failed" @selected($scopeFilter === 'telegram_failed')>Telegram failed</option>
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-2 xl:col-span-1">
                <button type="submit" class="button-primary flex-1 sm:flex-none">Apply filters</button>
                @if($hasFilters)
                    <a href="{{ route('union.cases.index') }}" class="button-secondary flex-1 sm:flex-none">Reset</a>
                @endif
            </div>
        </form>
    </section>

    <section class="panel" aria-labelledby="case-list-heading">
        <div class="flex flex-wrap items-center justify-between gap-2 px-4 py-4 sm:px-5">
            <h2 id="case-list-heading" class="text-lg font-bold tracking-tight">Case queue</h2>
            <p class="text-xs font-semibold text-muted">{{ $cases->total() }} {{ Str::plural('case', $cases->total()) }}</p>
        </div>
        @if($cases->isEmpty())
            <div class="border-t border-[var(--line)] px-4 py-10 text-center sm:py-14">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                    <x-icon name="inbox" class="h-6 w-6" />
                </div>
                <h3 class="mt-4 text-base font-bold">{{ $hasFilters ? 'No cases match these filters' : 'No reports yet' }}</h3>
                <p class="mx-auto mt-1 max-w-sm text-sm text-muted">{{ $hasFilters ? 'Try a different search or reset the filters.' : 'New campus reports will appear here for review.' }}</p>
                @if($hasFilters)
                    <a href="{{ route('union.cases.index') }}" class="button-secondary mt-4">Reset filters</a>
                @endif
            </div>
        @else
            <ul>
                @foreach ($cases as $case)
                    <li class="border-t border-[var(--line)]">
                        <a href="{{ route('union.cases.show', ['case' => $case->reference]) }}" aria-labelledby="case-subject-{{ $case->id }} case-reference-{{ $case->id }}" class="group grid min-w-0 grid-cols-[minmax(0,1fr)_auto] items-center gap-x-4 gap-y-2 px-4 py-4 transition-colors hover:bg-[var(--surface-subtle)] focus-visible:-outline-offset-2 sm:px-5 xl:grid-cols-[minmax(0,1.25fr)_minmax(0,0.8fr)_auto]">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                    <span id="case-reference-{{ $case->id }}" class="break-all font-mono text-xs font-semibold text-[var(--accent-ink)]">{{ $case->reference }}</span>
                                    <x-status-badge :status="$case->status" />
                                </div>
                                <h3 id="case-subject-{{ $case->id }}" class="mt-1.5 break-words text-base font-bold group-hover:text-[var(--accent-ink)]">{{ $case->subject }}</h3>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs text-muted">
                                    <span>{{ $case->category?->name ?? 'General' }}</span>
                                    @if($case->is_sensitive)
                                        <span class="rounded-md bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-800">Sensitive</span>
                                    @endif
                                    @if($case->is_anonymous)
                                        <span>Anonymous</span>
                                    @endif
                                    @if($case->telegram_status === \App\Models\CampusCase::TELEGRAM_FAILED)
                                        <span class="rounded-md bg-rose-50 px-1.5 py-0.5 font-semibold text-rose-800">Telegram alert failed</span>
                                    @endif
                                </div>
                            </div>

                            <dl class="col-start-1 row-start-2 flex min-w-0 flex-wrap gap-x-4 gap-y-1 text-xs xl:col-start-2 xl:row-start-1 xl:flex-col">
                                <div class="flex min-w-0 flex-wrap gap-x-1">
                                    <dt class="text-muted">Handler</dt>
                                    <dd class="break-words font-semibold">{{ $case->assignedUser?->name ?? 'Unassigned' }}</dd>
                                </div>
                                @if($case->referred_office)
                                    <div class="flex min-w-0 flex-wrap gap-x-1">
                                        <dt class="text-muted">Referred to</dt>
                                        <dd class="break-words font-semibold">{{ $case->referred_office }}</dd>
                                    </div>
                                @endif
                                <div class="flex flex-wrap gap-x-1">
                                    <dt class="text-muted">Follow-up</dt>
                                    <dd>
                                        @if($case->next_follow_up_at)
                                            <time datetime="{{ $case->next_follow_up_at->toIso8601String() }}" class="rounded-sm {{ $case->isFollowUpOverdue() ? 'bg-rose-50 px-1 font-semibold text-rose-800' : ($case->isFollowUpDueSoon() ? 'bg-amber-50 px-1 font-semibold text-amber-900' : 'font-semibold') }}">
                                                {{ $case->next_follow_up_at->format('M j, Y · g:i A') }}@if($case->isFollowUpOverdue()) (Overdue)@endif
                                            </time>
                                        @else
                                            <span class="text-muted">Not scheduled</span>
                                        @endif
                                    </dd>
                                </div>
                                <div class="text-muted">
                                    <dt class="sr-only">Submitted</dt>
                                    <dd><time datetime="{{ $case->created_at->toIso8601String() }}">Submitted {{ $case->created_at->diffForHumans() }}</time></dd>
                                </div>
                            </dl>

                            <span class="col-start-2 row-start-1 row-span-2 grid h-9 w-9 place-items-center rounded-lg border border-[var(--line)] text-muted transition-colors group-hover:border-[var(--accent)] group-hover:bg-[var(--accent-soft)] group-hover:text-[var(--accent-ink)] xl:col-start-3 xl:row-span-1" aria-hidden="true">
                                <x-icon name="arrow-right" class="h-4 w-4" />
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
            @if($cases->hasPages())
                <div class="border-t border-[var(--line)] px-4 py-4 sm:px-5">
                    {{ $cases->onEachSide(1)->links('union.pagination') }}
                </div>
            @endif
        @endif
    </section>
</x-union-layout>
