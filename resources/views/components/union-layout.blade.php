@props(['title' => null, 'subtitle' => null, 'scopeFilter' => 'all'])

@php
    $settings = $siteSettings ?? \App\Models\SiteSetting::allSettings();
    $user = auth()->user();
    $isOversight = $user?->isIndependentOversight();
    $pageTitle = ($title ?? 'Workspace').' · '.$settings['site_name'];
    [$primary, $accent, $highlight] = \App\Models\SiteSetting::portalPalette($settings);

    $navigation = [
        'Casework' => [
            [$isOversight ? 'Oversight Inbox' : 'Case Inbox', 'inbox', route('union.cases.index'), request()->routeIs('union.cases.show') || (request()->routeIs('union.cases.index') && in_array($scopeFilter, ['all', 'unassigned', 'sensitive'], true))],
            ['Assigned to me', 'check', route('union.cases.index', ['scope' => 'mine']), request()->routeIs('union.cases.index') && $scopeFilter === 'mine'],
            ['Follow-up due', 'clock', route('union.cases.index', ['scope' => 'follow_up_due']), request()->routeIs('union.cases.index') && $scopeFilter === 'follow_up_due'],
            ['Telegram alerts', 'shield-alert', route('union.cases.index', ['scope' => 'telegram_failed']), request()->routeIs('union.cases.index') && $scopeFilter === 'telegram_failed'],
        ],
    ];
    if ($user?->isUnionLead()) {
        $navigation['Administration'] = [
            ['Portal settings', 'sliders', route('union.cms.edit'), request()->routeIs('union.cms.*')],
            ['Team & Invites', 'users', route('union.team.index'), request()->routeIs('union.team.*')],
        ];
    }
    $navigation['Account'] = [
        ['My profile', 'id-card', route('profile.edit'), request()->routeIs('profile.*')],
        ['Public portal', 'home', route('landing'), false],
    ];
@endphp
<!doctype html>
<html lang="en" data-theme-preset="{{ $settings['theme_preset'] }}" data-surface-mode="{{ $settings['surface_mode'] }}" data-glass-intensity="{{ $settings['glass_intensity'] }}" data-motion-preset="{{ $settings['motion_preset'] }}" style="--bit-primary: {{ $primary }}; --bit-accent: {{ $accent }}; --bit-highlight: {{ $highlight }};">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $pageTitle }}</title>
    <link rel="icon" href="{{ asset('mela-logo.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen antialiased"
    x-data="{
        mobileOpen: false,
        collapsed: false,
        init() {
            try { this.collapsed = localStorage.getItem('mela_union_sidebar_collapsed') === '1' } catch {}
        },
        toggleCollapse() {
            this.collapsed = !this.collapsed
            try { localStorage.setItem('mela_union_sidebar_collapsed', this.collapsed ? '1' : '0') } catch {}
        }
    }"
>
    <a href="#main-content" class="button-primary sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-50">
        Skip to workspace content
    </a>

    <div class="flex min-h-screen">
        <aside class="no-print sticky top-0 hidden h-dvh w-60 shrink-0 overflow-y-auto border-r border-[var(--line)] bg-[var(--surface)] lg:flex lg:flex-col" :class="{ '!w-20': collapsed }">
            @include('union.navigation', ['mobile' => false])
        </aside>

        <dialog
            id="workspace-navigation"
            x-ref="navigation"
            aria-label="Workspace navigation"
            class="no-print fixed inset-y-0 left-0 right-auto m-0 h-dvh max-h-none w-[min(19rem,calc(100%_-_2rem))] max-w-full border-r border-[var(--line)] bg-[var(--surface)] text-[var(--ink)] backdrop:bg-slate-950/55 lg:hidden"
            @close="mobileOpen = false"
            @click.self="$el.close()"
            @resize.window="if (mobileOpen && window.matchMedia('(min-width: 1024px)').matches) $el.close()"
        >
            <div class="flex min-h-full flex-col">
                @include('union.navigation', ['mobile' => true])
            </div>
        </dialog>

        <div class="min-w-0 flex-1">
            <header class="no-print border-b border-[var(--line)] bg-[var(--surface)]">
                <div class="mx-auto flex min-h-16 max-w-[82rem] items-center justify-between gap-3 px-4 sm:px-6 xl:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button type="button" class="button-secondary !min-h-11 !px-2.5 lg:!hidden" aria-label="Open workspace navigation" aria-haspopup="dialog" aria-controls="workspace-navigation" :aria-expanded="mobileOpen" @click="$refs.navigation.showModal(); mobileOpen = true">
                            <x-icon name="menu" class="h-5 w-5" />
                        </button>
                        <button type="button" class="button-secondary !hidden !min-h-10 !px-2.5 lg:!inline-flex" :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" :title="collapsed ? 'Expand sidebar' : 'Collapse sidebar'" @click="toggleCollapse()">
                            <x-icon name="menu" class="h-4 w-4" />
                        </button>
                        <p class="min-w-0 truncate text-sm font-semibold">{{ $subtitle ?? ($isOversight ? 'Independent BiT Oversight' : 'Students’ Union Workspace') }}</p>
                    </div>
                    <a href="{{ route('profile.edit') }}" class="hidden items-center gap-2 rounded-lg px-2 py-1.5 text-xs font-semibold text-muted transition-colors hover:bg-[var(--surface-subtle)] hover:text-[var(--ink)] sm:inline-flex">
                        <span class="grid h-8 w-8 shrink-0 place-items-center rounded-full bg-[var(--accent-soft)] text-xs font-bold text-[var(--accent-ink)]" aria-hidden="true">{{ Str::upper(Str::substr($user?->name ?? '', 0, 1)) }}</span>
                        {{ $user?->roleLabel() }}
                    </a>
                </div>
            </header>

            <main id="main-content" class="mx-auto max-w-[82rem] space-y-6 px-4 pb-12 pt-7 sm:px-6 sm:pt-9 xl:px-8" tabindex="-1">
                @foreach (['success' => 'notice-success', 'error' => 'notice-error', 'status' => ''] as $key => $class)
                    @if (session($key))
                        <div class="notice {{ $class }}" role="{{ $key === 'error' ? 'alert' : 'status' }}">
                            <x-icon :name="$key === 'error' ? 'shield-alert' : 'check'" class="h-5 w-5 shrink-0" />
                            <span class="min-w-0 break-words">{{ session($key) }}</span>
                        </div>
                    @endif
                @endforeach

                {{ $slot }}
            </main>
        </div>
    </div>
</body>
</html>
