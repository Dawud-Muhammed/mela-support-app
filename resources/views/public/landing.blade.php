@php
    $settings = $siteSettings;
    $stages = [
        ['inbox', 'Report received', 'Your case enters the review queue.'],
        ['search', 'Under review', 'A reviewer works out the next steps.'],
        ['arrow-right', 'Referred to an office', 'The reviewer follows up with the relevant office.'],
        ['check', 'Resolved', 'The outcome appears in your private tracker.'],
    ];
@endphp

<x-portal-layout>
    <section class="landing-hero panel" aria-labelledby="landing-title">
        <div class="landing-hero-copy">
            <p class="hero-privacy">
                <x-icon name="lock" class="h-3.5 w-3.5 shrink-0" />
                {{ $settings['hero_badge'] }}
            </p>
            <h1 id="landing-title" class="landing-title">{{ $settings['hero_title'] }}</h1>
            <p class="text-muted mt-5 max-w-[56ch] text-base leading-relaxed">{{ $settings['hero_subtitle'] }}</p>

            <div class="mt-7 flex flex-col flex-wrap items-stretch gap-2.5 min-[480px]:flex-row min-[480px]:items-center">
                <a href="{{ route('report.create') }}" class="button-primary">
                    <x-icon name="plus" class="h-4 w-4 shrink-0" />
                    {{ $settings['primary_cta_label'] }}
                    <x-icon name="arrow-right" class="h-4 w-4 shrink-0" />
                </a>
                <a href="{{ route('track.form') }}" class="button-secondary">
                    <x-icon name="search" class="h-4 w-4 shrink-0" />
                    {{ $settings['secondary_cta_label'] }}
                </a>
                <a href="{{ route('urgent-help') }}" class="button-urgent sm:hidden">
                    <x-icon name="phone" class="h-4 w-4 shrink-0" />
                    {{ $settings['urgent_cta_label'] }}
                </a>
            </div>
        </div>

        <div class="landing-hero-visual">
            <div class="progress-preview">
                <div class="progress-preview-heading">
                    <span class="progress-preview-shield"><x-icon name="shield" class="h-5 w-5" /></span>
                    <div class="min-w-0">
                        <h2 class="font-bold text-white">How a case progresses</h2>
                        <p class="mt-0.5 text-xs text-slate-300">Updates appear in your private tracker</p>
                    </div>
                </div>
                <ol class="progress-preview-list">
                    @foreach ($stages as [$icon, $label, $description])
                        <li class="progress-preview-step">
                            <span class="progress-preview-icon"><x-icon :name="$icon" class="h-4 w-4" /></span>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-white">{{ $label }}</p>
                                <p class="mt-0.5 text-xs leading-relaxed text-slate-300">{{ $description }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    <section class="landing-section" aria-labelledby="categories-title">
        <div class="mb-5 flex flex-wrap items-end justify-between gap-3">
            <div>
                <h2 id="categories-title" class="text-2xl font-bold tracking-tight sm:text-3xl">What can we help with?</h2>
                <p class="text-muted mt-1.5 text-sm">Choose the category that best fits your concern.</p>
            </div>
            <a href="{{ route('report.create') }}" class="button-secondary">
                Start a report
                <x-icon name="arrow-right" class="h-4 w-4 shrink-0" />
            </a>
        </div>

        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($categories as $category)
                <a href="{{ route('report.create', ['category' => $category->id]) }}" class="panel category-card">
                    <span class="category-icon">
                        <x-icon :name="$category->icon ?: 'inbox'" class="h-5 w-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="category-name block font-bold">{{ $category->name }}</span>
                        <span class="text-muted mt-1 block text-sm leading-relaxed">{{ $category->description }}</span>
                        @if ($category->default_sensitive)
                            <span class="category-restricted mt-2 inline-flex items-center gap-1 text-xs font-semibold">
                                <x-icon name="lock" class="h-3 w-3 shrink-0" />
                                Restricted visibility
                            </span>
                        @endif
                    </span>
                    <x-icon name="arrow-right" class="category-arrow h-4 w-4 shrink-0" />
                </a>
            @endforeach
        </div>
    </section>

    <section class="landing-section panel p-5 sm:p-8" aria-labelledby="process-title">
        <h2 id="process-title" class="text-2xl font-bold tracking-tight sm:text-3xl">From report to follow-up</h2>
        <ol class="mt-6 grid gap-5 md:grid-cols-3 md:gap-7">
            @foreach ([
                ['plus', $settings['how_step_1_title'], $settings['how_step_1_body']],
                ['inbox', $settings['how_step_2_title'], $settings['how_step_2_body']],
                ['lock', $settings['how_step_3_title'], $settings['how_step_3_body']],
            ] as [$icon, $title, $body])
                <li class="process-step">
                    <span class="category-icon"><x-icon :name="$icon" class="h-5 w-5" /></span>
                    <div class="min-w-0">
                        <h3 class="font-bold">{{ $title }}</h3>
                        <p class="text-muted mt-1 text-sm leading-relaxed">{{ $body }}</p>
                    </div>
                </li>
            @endforeach
        </ol>
    </section>

    <div class="landing-section grid items-start gap-4 md:grid-cols-2">
        <section class="panel p-5 sm:p-7" aria-labelledby="urgent-title">
            <div class="flex items-center gap-3">
                <span class="category-icon category-icon-danger"><x-icon name="phone" class="h-5 w-5" /></span>
                <h2 id="urgent-title" class="text-xl font-bold tracking-tight">Urgent campus help</h2>
            </div>
            <p class="text-muted mt-3 text-sm leading-relaxed">If you need immediate in-person or safety assistance, contact a campus emergency desk directly.</p>
            @if ($urgentContacts->isNotEmpty())
                <ul class="landing-contact-list">
                    @foreach ($urgentContacts as $contact)
                        <li class="landing-contact">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">{{ $contact->title }}</p>
                                <p class="text-muted mt-0.5 text-xs">{{ $contact->office }} @if ($contact->hours) · {{ $contact->hours }} @endif</p>
                            </div>
                            @if ($contact->phone)
                                <a href="tel:{{ preg_replace('/\s+/', '', $contact->phone) }}" class="button-urgent">{{ $contact->phone }}</a>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('urgent-help') }}" class="button-urgent mt-4">
                {{ $settings['urgent_cta_label'] }}
                <x-icon name="arrow-right" class="h-4 w-4 shrink-0" />
            </a>
        </section>

        <section class="panel p-5 sm:p-7" aria-labelledby="oversight-title">
            <div class="flex items-center gap-3">
                <span class="category-icon"><x-icon name="shield" class="h-5 w-5" /></span>
                <h2 id="oversight-title" class="text-xl font-bold tracking-tight">{{ $settings['independent_banner_title'] }}</h2>
            </div>
            <p class="text-muted mt-3 text-sm leading-relaxed">{{ $settings['independent_banner_body'] }}</p>
            @if ($independentContacts->isNotEmpty())
                <ul class="landing-contact-list">
                    @foreach ($independentContacts->take(2) as $contact)
                        <li class="landing-contact">
                            <div class="min-w-0">
                                <p class="text-sm font-semibold">{{ $contact->title }}</p>
                                <p class="text-muted mt-0.5 text-xs">{{ $contact->location }} @if ($contact->phone) · {{ $contact->phone }} @endif</p>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            <a href="{{ route('report.independent') }}" class="button-secondary mt-4">
                {{ $settings['independent_cta_label'] }}
                <x-icon name="arrow-right" class="h-4 w-4 shrink-0" />
            </a>
        </section>
    </div>
</x-portal-layout>
