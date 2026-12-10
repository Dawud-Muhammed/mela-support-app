@props(['title' => null, 'noindex' => false, 'showStatus' => true])

@php
    $settings = $siteSettings ?? \App\Models\SiteSetting::allSettings();
    [$primary, $accent, $highlight] = \App\Models\SiteSetting::portalPalette($settings);
    $pageTitle = $title ? "{$title} · {$settings['site_name']}" : "{$settings['site_name']} · {$settings['campus_name']}";
    $isIndependent = request()->routeIs('report.independent') || (request()->routeIs('report.create') && request()->query('pathway') === 'independent');
    $navigation = [
        ['landing', 'Home', 'home', request()->routeIs('landing')],
        ['report.create', $settings['primary_cta_label'], 'plus', ! $isIndependent && request()->routeIs('report.create', 'report.receipt')],
        ['track.form', $settings['secondary_cta_label'], 'search', request()->routeIs('track.*')],
        ['report.independent', 'Independent oversight', 'shield', $isIndependent],
    ];
@endphp
<!doctype html>
<html
    lang="en"
    data-theme-preset="{{ $settings['theme_preset'] }}"
    data-surface-mode="{{ $settings['surface_mode'] }}"
    data-glass-intensity="{{ $settings['glass_intensity'] }}"
    data-motion-preset="{{ $settings['motion_preset'] }}"
    data-ambient-light="{{ $settings['enable_webgl_glass'] }}"
    style="--bit-primary: {{ $primary }}; --bit-accent: {{ $accent }}; --bit-highlight: {{ $highlight }};"
>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($noindex || request()->is('union*', 'profile*'))
        <meta name="robots" content="noindex, nofollow, noarchive">
    @endif
    <title>{{ $pageTitle }}</title>
    <link rel="icon" href="{{ asset('mela-logo.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col antialiased">
    <a href="#main-content" class="button-primary sr-only z-50 focus:not-sr-only focus:fixed focus:left-4 focus:top-4">
        Skip to main content
    </a>

    <header
        class="portal-header no-print"
        x-data="{ open: false }"
        @keydown.escape="if (open) { open = false; $refs.menuToggle.focus() }"
        @click.outside="open = false"
    >
        <div class="portal-container portal-header-row">
            <a href="{{ route('landing') }}" class="portal-brand">
                <x-brand-logo class="h-10 w-10 shrink-0" />
                <span class="min-w-0">
                    <span class="block truncate text-base font-bold tracking-tight">{{ $settings['site_name'] }}</span>
                    <span class="text-muted block truncate text-xs">{{ $settings['portal_subtitle'] }}</span>
                </span>
            </a>

            <nav class="portal-desktop-nav" aria-label="Primary navigation">
                @foreach ($navigation as [$route, $label, $icon, $active])
                    <a href="{{ route($route) }}" class="portal-nav-link" @if ($active) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="portal-header-actions">
                <a href="{{ route('urgent-help') }}" class="button-urgent portal-urgent-link" @if (request()->routeIs('urgent-help')) aria-current="page" @endif>
                    <x-icon name="phone" class="h-4 w-4 shrink-0" />
                    <span>{{ $settings['urgent_cta_label'] }}</span>
                </a>
                @auth
                    <a href="{{ route('union.cases.index') }}" class="button-secondary portal-workspace-link" aria-label="Open workspace">
                        <x-icon name="inbox" class="h-4 w-4 shrink-0" />
                        Workspace
                    </a>
                @endauth
                <button
                    type="button"
                    class="button-secondary portal-menu-toggle"
                    aria-controls="portal-mobile-nav"
                    aria-expanded="false"
                    :aria-expanded="open.toString()"
                    aria-label="Toggle navigation"
                    x-ref="menuToggle"
                    @click="open = !open"
                >
                    <x-icon name="menu" class="h-5 w-5" x-show="!open" />
                    <x-icon name="x" class="h-5 w-5" x-show="open" x-cloak />
                </button>
            </div>
        </div>

        <nav id="portal-mobile-nav" class="portal-mobile-nav portal-container" aria-label="Mobile navigation" x-cloak x-show="open">
            @foreach ($navigation as [$route, $label, $icon, $active])
                <a href="{{ route($route) }}" class="portal-nav-link" @if ($active) aria-current="page" @endif>
                    <x-icon :name="$icon" class="h-4 w-4 shrink-0" />
                    {{ $label }}
                </a>
            @endforeach
            <a href="{{ route('urgent-help') }}" class="portal-nav-link portal-nav-danger" @if (request()->routeIs('urgent-help')) aria-current="page" @endif>
                <x-icon name="phone" class="h-4 w-4 shrink-0" />
                {{ $settings['urgent_cta_label'] }}
            </a>
            @auth
                <div class="portal-mobile-account">
                    <a href="{{ route('union.cases.index') }}" class="portal-nav-link">
                        <x-icon name="inbox" class="h-4 w-4 shrink-0" />
                        {{ auth()->user()->isIndependentOversight() ? 'Oversight workspace' : 'Union workspace' }}
                    </a>
                    @if (auth()->user()->isUnionLead())
                        <a href="{{ route('union.cms.edit') }}" class="portal-nav-link">
                            <x-icon name="sliders" class="h-4 w-4 shrink-0" />
                            Portal settings
                        </a>
                        <a href="{{ route('union.team.index') }}" class="portal-nav-link">
                            <x-icon name="users" class="h-4 w-4 shrink-0" />
                            Team &amp; invites
                        </a>
                    @endif
                    <a href="{{ route('profile.edit') }}" class="portal-nav-link">
                        <x-icon name="id-card" class="h-4 w-4 shrink-0" />
                        Profile
                    </a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="portal-nav-link portal-nav-danger w-full text-left">Sign out</button>
                    </form>
                </div>
            @endauth
        </nav>
    </header>

    <main id="main-content" class="portal-container portal-main flex-1" tabindex="-1">
        @if (session('success'))
            <div class="notice notice-success mb-6" role="status">
                <x-icon name="check" class="h-5 w-5 shrink-0" />
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if (session('error'))
            <div class="notice notice-error mb-6" role="alert">
                <x-icon name="shield-alert" class="h-5 w-5 shrink-0" />
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if ($showStatus && session('status'))
            <div class="notice mb-6" role="status">{{ session('status') }}</div>
        @endif

        {{ $slot }}
    </main>

    <footer class="portal-footer no-print">
        <div class="portal-container flex flex-col gap-5 py-7 md:flex-row md:items-center md:justify-between">
            <div class="flex min-w-0 items-start gap-3">
                <x-brand-logo class="h-9 w-9 shrink-0" />
                <div>
                    <p class="text-sm font-bold">{{ $settings['site_name'] }}</p>
                    <p class="text-muted mt-0.5 text-xs leading-relaxed">{{ $settings['footer_note'] }}</p>
                </div>
            </div>
            <nav class="flex flex-wrap gap-x-5 gap-y-1" aria-label="Footer navigation">
                <a href="{{ route('report.create') }}" class="footer-link">{{ $settings['primary_cta_label'] }}</a>
                <a href="{{ route('track.form') }}" class="footer-link">{{ $settings['secondary_cta_label'] }}</a>
                <a href="{{ route('urgent-help') }}" class="footer-link">{{ $settings['urgent_cta_label'] }}</a>
                <a href="{{ route('report.independent') }}" class="footer-link">Independent oversight</a>
            </nav>
        </div>
    </footer>
</body>
</html>
