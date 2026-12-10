@php
    $s = $siteSettings;
@endphp
<x-portal-layout>
    <!-- Bold Liquid Glass Hero -->
    <section class="relative overflow-hidden rounded-[2rem] glass-card p-6 sm:p-10 lg:p-14">
        <div class="grid items-center gap-10 lg:grid-cols-[1.2fr_0.8fr]">
            <div>
                <div class="inline-flex items-center gap-2.5 rounded-full border border-white/60 bg-white/75 px-4 py-1.5 text-xs font-bold uppercase tracking-[0.16em] text-slate-800 shadow-sm backdrop-blur-md">
                    <span class="h-2 w-2 rounded-full bg-emerald-500 animate-pulse"></span>
                    <span>{{ $s['hero_badge'] }}</span>
                </div>

                <h1 class="mt-6 text-3xl font-extrabold tracking-tight sm:text-5xl lg:text-[3.4rem] lg:leading-[1.06]">
                    {{ $s['hero_title'] }}
                </h1>

                <p class="mt-5 max-w-2xl text-base leading-relaxed text-adaptive-muted sm:text-lg">
                    {{ $s['hero_subtitle'] }}
                </p>

                <!-- Primary Liquid Glass CTAs -->
                <div class="mt-8 flex flex-wrap items-center gap-3.5">
                    <a href="{{ route('report.create') }}" data-glass-lens class="glass-btn glass-btn-primary px-6 py-3.5 text-sm sm:text-base">
                        <x-icon name="plus" class="h-5 w-5" />
                        <span>{{ $s['primary_cta_label'] }}</span>
                        <x-icon name="arrow-right" class="h-4 w-4" />
                    </a>

                    <a href="{{ route('track.form') }}" data-glass-lens class="glass-btn glass-btn-tinted px-6 py-3.5 text-sm sm:text-base">
                        <x-icon name="lock" class="h-4 w-4" />
                        <span>{{ $s['secondary_cta_label'] }}</span>
                    </a>

                    <a href="{{ route('urgent-help') }}" data-glass-lens class="glass-btn glass-btn-urgent px-5 py-3.5 text-sm sm:text-base">
                        <x-icon name="phone" class="h-4 w-4" />
                        <span>{{ $s['urgent_cta_label'] }}</span>
                    </a>
                </div>

                <!-- Trust Micro-Highlights -->
                <div class="mt-8 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-2xl border border-white/50 bg-white/55 px-4 py-3 backdrop-blur-md">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Zero Account Friction</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Anonymous or named in 60s</p>
                    </div>
                    <div class="rounded-2xl border border-white/50 bg-white/55 px-4 py-3 backdrop-blur-md">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Human Union Review</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Manual BiT office referrals</p>
                    </div>
                    <div class="rounded-2xl border border-white/50 bg-white/55 px-4 py-3 backdrop-blur-md">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Private Evidence</p>
                        <p class="mt-1 text-sm font-semibold text-slate-900">Hashed access code tracking</p>
                    </div>
                </div>
            </div>

            <!-- Interactive Live Workflow Preview Card -->
            <div class="glass-card glass-card-interactive rounded-3xl p-5 sm:p-6" data-glass-lens>
                <div class="surface-readable rounded-2xl p-5 text-slate-900">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                        <div>
                            <p class="text-[11px] font-bold uppercase tracking-[0.2em] text-slate-400">How Mela Works</p>
                            <p class="text-base font-bold text-slate-900">One Clear Case Lifecycle</p>
                        </div>
                        <span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800">Human-led</span>
                    </div>

                    <ol class="mt-4 space-y-3">
                        @foreach ([
                            ['New', 'Submitted cleanly without an account. Generic Telegram ping alerts the Union inbox.', 'bg-sky-100 text-sky-900'],
                            ['Under review', 'A Students’ Union reviewer claims the case and evaluates next steps.', 'bg-indigo-100 text-indigo-900'],
                            ['Sent to office', 'Union manually contacts the relevant BiT office outside the app and sets follow-up.', 'bg-amber-100 text-amber-900'],
                            ['Resolved', 'Outcome confirmed by the Union and shared back on your private tracker.', 'bg-emerald-100 text-emerald-900'],
                        ] as $index => [$stage, $desc, $badgeStyle])
                            <li class="group flex items-start gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 p-3 transition duration-200 hover:border-sky-200 hover:bg-white hover:shadow-sm">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-xl text-xs font-bold {{ $badgeStyle }}">
                                    {{ $index + 1 }}
                                </span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900">{{ $stage }}</p>
                                    <p class="mt-0.5 text-xs leading-relaxed text-slate-600">{{ $desc }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <!-- What Can You Report? Interactive Category Grid -->
    <section class="mt-12 reveal-on-scroll">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-adaptive-muted">Campus Concerns</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Pick what fits—or choose “I’m not sure”</h2>
            </div>
            <a href="{{ route('report.create') }}" class="glass-btn glass-btn-tinted px-4 py-2 text-sm">
                <span>Start a report</span>
                <x-icon name="arrow-right" class="h-4 w-4" />
            </a>
        </div>

        <div class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <a
                    href="{{ route('report.create', ['category' => $category->id]) }}"
                    class="glass-card glass-card-interactive group rounded-3xl p-5 flex flex-col justify-between"
                >
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-white/85 text-slate-900 shadow-sm transition-transform duration-300 group-hover:scale-110 group-hover:rotate-3">
                            <x-icon :name="$category->icon ?: 'inbox'" class="h-5 w-5" />
                        </div>
                        @if($category->default_sensitive)
                            <span class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-1 text-[11px] font-bold text-rose-700">
                                Restricted
                            </span>
                        @endif
                    </div>
                    <div class="mt-4">
                        <h3 class="text-base font-bold group-hover:text-sky-700 transition-colors">{{ $category->name }}</h3>
                        <p class="mt-1.5 text-sm leading-relaxed text-adaptive-muted">{{ $category->description }}</p>
                    </div>
                    <div class="mt-4 inline-flex items-center gap-1.5 text-xs font-bold text-sky-700">
                        <span>Report this concern</span>
                        <x-icon name="arrow-right" class="h-3.5 w-3.5 transition-transform duration-200 group-hover:translate-x-1" />
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    <!-- 3-Step System Breakdown -->
    <section class="mt-12 reveal-on-scroll">
        <div class="glass-card rounded-[2rem] p-6 sm:p-10">
            <div class="max-w-2xl">
                <p class="text-xs font-bold uppercase tracking-[0.2em] text-adaptive-muted">Simple &amp; Account-Free</p>
                <h2 class="mt-1 text-2xl font-extrabold tracking-tight sm:text-3xl">Designed for students &amp; staff across BiT</h2>
            </div>

            <div class="mt-7 grid gap-5 md:grid-cols-3">
                @foreach ([
                    ['01', $s['how_step_1_title'], $s['how_step_1_body']],
                    ['02', $s['how_step_2_title'], $s['how_step_2_body']],
                    ['03', $s['how_step_3_title'], $s['how_step_3_body']],
                ] as [$num, $stepTitle, $stepBody])
                    <div class="surface-readable rounded-2xl p-5 text-slate-900 transition duration-300 hover:-translate-y-1 hover:shadow-md">
                        <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl bg-slate-900 text-xs font-bold text-white">{{ $num }}</span>
                        <h3 class="mt-4 text-lg font-bold">{{ $stepTitle }}</h3>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $stepBody }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- Urgent Help + Independent Oversight Split -->
    <section class="mt-12 grid gap-6 lg:grid-cols-2 reveal-on-scroll">
        <!-- Urgent Help -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8 border-rose-200/70">
            <div class="flex items-center justify-between gap-3">
                <div class="inline-flex items-center gap-2 rounded-full bg-rose-100 px-3.5 py-1 text-xs font-bold text-rose-800">
                    <x-icon name="phone" class="h-3.5 w-3.5" />
                    <span>Verified BiT Urgent Help</span>
                </div>
                <a href="{{ route('urgent-help') }}" class="text-xs font-bold text-rose-700 hover:underline">View all contacts →</a>
            </div>
            <h2 class="mt-4 text-xl font-extrabold sm:text-2xl">Need immediate in-person or safety help?</h2>
            <p class="mt-2 text-sm text-adaptive-muted">Do not wait for an online review in an emergency. Contact BiT’s verified emergency desks directly:</p>

            <div class="mt-5 space-y-3">
                @foreach ($urgentContacts as $contact)
                    <div class="surface-readable rounded-2xl p-4 text-slate-900 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-bold">{{ $contact->title }}</p>
                            <p class="text-xs text-slate-500">{{ $contact->office }} · {{ $contact->hours }}</p>
                        </div>
                        @if($contact->phone)
                            <a href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" class="rounded-xl bg-rose-600 px-3.5 py-2 text-xs font-bold text-white hover:bg-rose-700 transition">
                                {{ $contact->phone }}
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Independent BiT Oversight Path -->
        <div class="glass-card rounded-[2rem] p-6 sm:p-8 border-amber-200/80">
            <div class="inline-flex items-center gap-2 rounded-full bg-amber-100 px-3.5 py-1 text-xs font-bold text-amber-900">
                <x-icon name="shield-alert" class="h-3.5 w-3.5" />
                <span>Independent Governance Path</span>
            </div>
            <h2 class="mt-4 text-xl font-extrabold sm:text-2xl">{{ $s['independent_banner_title'] }}</h2>
            <p class="mt-2 text-sm leading-relaxed text-adaptive-muted">{{ $s['independent_banner_body'] }}</p>

            <div class="mt-5 space-y-3">
                @foreach ($independentContacts->take(2) as $contact)
                    <div class="surface-readable rounded-2xl p-4 text-slate-900">
                        <p class="text-sm font-bold">{{ $contact->title }}</p>
                        <p class="text-xs text-slate-500">{{ $contact->location }} @if($contact->phone) · {{ $contact->phone }} @endif</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-6">
                <a href="{{ route('report.independent') }}" data-glass-lens class="glass-btn glass-btn-tinted px-5 py-3 text-sm font-bold">
                    <x-icon name="shield" class="h-4 w-4 text-amber-700" />
                    <span>{{ $s['independent_cta_label'] }} Submit Independently</span>
                    <x-icon name="arrow-right" class="h-4 w-4" />
                </a>
            </div>
        </div>
    </section>
</x-portal-layout>
