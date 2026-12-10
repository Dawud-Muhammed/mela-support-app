@props(['title' => null, 'noindex' => false])
@php
    $settings = $siteSettings ?? \App\Models\SiteSetting::allSettings();
    $preset = $settings['theme_preset'] ?? 'sapphire_gold';
    $palette = match ($preset) {
        'tana_emerald' => ['#064e3b', '#10b981', '#f59e0b'],
        'crimson_obsidian' => ['#881337', '#f43f5e', '#fbbf24'],
        'sapphire_gold' => ['#0f296b', '#0ea5e9', '#f59e0b'],
        default => [
            $settings['primary_color'] ?? '#0f296b',
            $settings['accent_color'] ?? '#0ea5e9',
            $settings['highlight_color'] ?? '#f59e0b',
        ],
    };
    $surfaceMode = $settings['surface_mode'] ?? 'light_glass';
    $glassIntensity = $settings['glass_intensity'] ?? 'balanced';
    $motionPreset = $settings['motion_preset'] ?? 'full';
    $webglEnabled = ($settings['enable_webgl_glass'] ?? '1') === '1' ? '1' : '0';
    $pageTitle = $title ? "{$title} · {$settings['site_name']}" : "{$settings['site_name']} · {$settings['campus_name']}";
    $shouldNoIndex = $noindex || request()->is('union*', 'profile*');
@endphp
<!doctype html>
<html
    lang="en"
    data-surface-mode="{{ $surfaceMode }}"
    data-glass-intensity="{{ $glassIntensity }}"
    data-motion-preset="{{ $motionPreset }}"
    data-webgl-enabled="{{ $webglEnabled }}"
    data-glass-mode="fallback"
    style="--bit-primary: {{ $palette[0] }}; --bit-accent: {{ $palette[1] }}; --bit-highlight: {{ $palette[2] }};"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if($shouldNoIndex)
        <meta name="robots" content="noindex, nofollow, noarchive">
    @endif
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen antialiased selection:bg-sky-500/20" x-data="{ mobileNav: false }">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-slate-900 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Skip to main content
    </a>

    <!-- Adaptive Liquid Glass Backdrop -->
    <div class="portal-backdrop-fallback fixed inset-0 -z-20 pointer-events-none" aria-hidden="true">
        <div class="aurora-orb absolute -left-24 -top-24 h-96 w-96 rounded-full opacity-35 blur-3xl" style="background: var(--bit-accent);"></div>
        <div class="aurora-orb-delayed absolute right-0 top-1/4 h-[28rem] w-[28rem] rounded-full opacity-25 blur-3xl" style="background: var(--bit-highlight);"></div>
    </div>
    <canvas id="liquid-glass-canvas" aria-hidden="true"></canvas>

    <!-- Floating Liquid Glass Navbar -->
    <header class="sticky top-0 z-40 px-4 pt-3 sm:px-6 lg:px-8 no-print">
        <div class="mx-auto max-w-7xl">
            <nav class="glass-nav flex items-center justify-between gap-4 rounded-2xl px-4 py-2.5 sm:px-6" aria-label="Primary navigation">
                <a href="{{ route('landing') }}" class="flex items-center gap-3 min-w-0">
                    <x-brand-logo class="h-10 w-10 shrink-0" />
                    <div class="min-w-0">
                        <p class="truncate text-sm font-bold tracking-tight sm:text-base">{{ $settings['site_name'] }}</p>
                        <p class="truncate text-[11px] font-medium text-adaptive-muted">{{ $settings['portal_subtitle'] }}</p>
                    </div>
                </a>

                <div class="hidden lg:flex items-center gap-1">
                    <a href="{{ route('landing') }}" class="whitespace-nowrap rounded-xl px-3 py-2 text-xs xl:text-sm font-semibold transition hover:bg-white/50 {{ request()->routeIs('landing') ? 'bg-white/80 text-slate-950 shadow-sm' : '' }}">
                        Home
                    </a>
                    <a href="{{ route('report.create') }}" class="whitespace-nowrap rounded-xl px-3 py-2 text-xs xl:text-sm font-semibold transition hover:bg-white/50 {{ request()->routeIs('report.create') ? 'bg-white/80 text-slate-950 shadow-sm' : '' }}">
                        {{ $settings['primary_cta_label'] }}
                    </a>
                    <a href="{{ route('track.form') }}" class="whitespace-nowrap rounded-xl px-3 py-2 text-xs xl:text-sm font-semibold transition hover:bg-white/50 {{ request()->routeIs('track.*') ? 'bg-white/80 text-slate-950 shadow-sm' : '' }}">
                        {{ $settings['secondary_cta_label'] }}
                    </a>
                    <a href="{{ route('urgent-help') }}" class="whitespace-nowrap rounded-xl px-3 py-2 text-xs xl:text-sm font-semibold text-rose-600 transition hover:bg-rose-500/10 {{ request()->routeIs('urgent-help') ? 'bg-rose-500/15' : '' }}">
                        {{ $settings['urgent_cta_label'] }}
                    </a>
                    <a href="{{ route('report.independent') }}" class="whitespace-nowrap rounded-xl px-3 py-2 text-xs xl:text-sm font-semibold text-amber-700 transition hover:bg-amber-500/10 {{ request()->routeIs('report.independent') ? 'bg-amber-500/15' : '' }}">
                        Independent Path
                    </a>
                </div>

                @auth
                <div class="hidden lg:flex items-center gap-2 shrink-0">
                    <a href="{{ route('union.cases.index') }}" data-glass-lens class="glass-btn glass-btn-primary whitespace-nowrap px-3.5 py-2 text-xs xl:text-sm">
                        <x-icon name="inbox" class="h-4 w-4 shrink-0" />
                        <span>{{ auth()->user()->isIndependentOversight() ? 'Oversight Inbox' : 'Union Inbox' }}</span>
                    </a>
                    @if(auth()->user()->isUnionLead())
                        <a href="{{ route('union.cms.edit') }}" class="whitespace-nowrap rounded-xl border border-slate-300/60 bg-white/70 px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-white transition" title="Portal CMS & UI/UX">
                            CMS
                        </a>
                        <a href="{{ route('union.team.index') }}" class="whitespace-nowrap rounded-xl border border-slate-300/60 bg-white/70 px-3 py-2 text-xs font-semibold text-slate-800 hover:bg-white transition" title="Team & Invites">
                            Team
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="whitespace-nowrap rounded-xl px-2.5 py-2 text-xs font-semibold text-adaptive-muted hover:bg-white/40 transition">
                        Profile
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="whitespace-nowrap rounded-xl px-2.5 py-2 text-xs font-semibold text-rose-600 hover:bg-rose-500/10 transition">
                            Sign out
                        </button>
                    </form>
                </div>
                @endauth

                <button
                    type="button"
                    @click="mobileNav = !mobileNav"
                    :aria-expanded="mobileNav.toString()"
                    aria-label="Toggle navigation menu"
                    class="lg:hidden glass-btn glass-btn-tinted p-2.5 rounded-xl"
                >
                    <x-icon name="menu" class="h-5 w-5" x-show="!mobileNav" />
                    <x-icon name="x" class="h-5 w-5" x-show="mobileNav" x-cloak />
                </button>
            </nav>

            <!-- Mobile Drawer -->
            <div
                x-show="mobileNav"
                x-transition
                @keydown.escape.window="mobileNav = false"
                x-cloak
                class="mt-2 glass-card rounded-2xl p-4 lg:hidden space-y-2"
            >
                <a href="{{ route('landing') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-white/60">Home</a>
                <a href="{{ route('report.create') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-white/60">{{ $settings['primary_cta_label'] }}</a>
                <a href="{{ route('track.form') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-white/60">{{ $settings['secondary_cta_label'] }}</a>
                <a href="{{ route('urgent-help') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-500/10">{{ $settings['urgent_cta_label'] }}</a>
                <a href="{{ route('report.independent') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold text-amber-700 hover:bg-amber-500/10">Independent Path (Union Complaints)</a>
                @auth
                <div class="border-t border-slate-200/60 pt-2 mt-2 space-y-1.5">
                    <a href="{{ route('union.cases.index') }}" class="block rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Union Inbox</a>
                    @if(auth()->user()->isUnionLead())
                        <a href="{{ route('union.cms.edit') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-white/60">UI/UX &amp; CMS Settings</a>
                        <a href="{{ route('union.team.index') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-white/60">Team &amp; Invites</a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="block rounded-xl px-4 py-2.5 text-sm font-semibold hover:bg-white/60">Profile</a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="w-full text-left rounded-xl px-4 py-2.5 text-sm font-semibold text-rose-600 hover:bg-rose-500/10">Sign out</button>
                    </form>
                </div>
                @endauth
            </div>
        </div>
    </header>

    <!-- Main Content -->
    <main id="main-content" class="relative z-10 px-4 pb-16 pt-6 sm:px-6 lg:px-8">
        <div class="mx-auto max-w-7xl">
            @if (session('success'))
                <div class="mb-6 rounded-2xl border border-emerald-300/80 bg-emerald-50/95 px-5 py-3.5 text-sm font-medium text-emerald-900 shadow-sm flex items-center gap-3" role="status">
                    <x-icon name="check" class="h-5 w-5 text-emerald-600 shrink-0" />
                    <span>{{ session('success') }}</span>
                </div>
            @endif
            @if (session('error'))
                <div class="mb-6 rounded-2xl border border-rose-300/80 bg-rose-50/95 px-5 py-3.5 text-sm font-medium text-rose-900 shadow-sm flex items-center gap-3" role="alert">
                    <x-icon name="shield-alert" class="h-5 w-5 text-rose-600 shrink-0" />
                    <span>{{ session('error') }}</span>
                </div>
            @endif
            @if (session('status'))
                <div class="mb-6 rounded-2xl border border-sky-300/80 bg-sky-50/95 px-5 py-3.5 text-sm font-medium text-sky-900 shadow-sm" role="status">
                    {{ session('status') }}
                </div>
            @endif

            {{ $slot }}
        </div>
    </main>

    <!-- Footer -->
    <footer class="relative z-10 px-4 pb-8 sm:px-6 lg:px-8 no-print">
        <div class="mx-auto max-w-7xl glass-card rounded-3xl px-6 py-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div class="flex items-center gap-3">
                    <x-brand-logo class="h-9 w-9" />
                    <div>
                        <p class="text-sm font-bold">{{ $settings['site_name'] }} · {{ $settings['campus_name'] }}</p>
                        <p class="text-xs text-adaptive-muted">{{ $settings['footer_note'] }}</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-adaptive-muted">
                    <a href="{{ route('report.create') }}" class="hover:underline">Report a concern</a>
                    <a href="{{ route('track.form') }}" class="hover:underline">Track a report</a>
                    <a href="{{ route('urgent-help') }}" class="text-rose-600 hover:underline">Get urgent help</a>
                    <a href="{{ route('report.independent') }}" class="text-amber-700 hover:underline">Independent BiT Path</a>
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
