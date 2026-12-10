@props(['title' => null, 'subtitle' => null])
@php
    $settings = $siteSettings ?? \App\Models\SiteSetting::allSettings();
    $user = auth()->user();
    $isOversight = $user?->isIndependentOversight();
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
    $pageTitle = $title ? "{$title} · {$settings['site_name']}" : "Workspace · {$settings['site_name']}";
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
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title>{{ $pageTitle }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body
    class="min-h-screen antialiased selection:bg-sky-500/20"
    x-data="{
        sidebarOpen: false,
        collapsed: localStorage.getItem('mela_union_sidebar_collapsed') === '1',
        toggleCollapse() {
            this.collapsed = !this.collapsed;
            localStorage.setItem('mela_union_sidebar_collapsed', this.collapsed ? '1' : '0');
        }
    }"
>
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-4 focus:top-4 focus:z-[100] focus:rounded-xl focus:bg-slate-900 focus:px-4 focus:py-2 focus:text-sm focus:font-semibold focus:text-white">
        Skip to workspace content
    </a>

    <!-- Adaptive Liquid Glass Backdrop -->
    <div class="portal-backdrop-fallback fixed inset-0 -z-20 pointer-events-none" aria-hidden="true">
        <div class="aurora-orb absolute -left-24 -top-24 h-96 w-96 rounded-full opacity-30 blur-3xl" style="background: var(--bit-accent);"></div>
        <div class="aurora-orb-delayed absolute right-0 top-1/4 h-[28rem] w-[28rem] rounded-full opacity-20 blur-3xl" style="background: var(--bit-highlight);"></div>
    </div>
    <canvas id="liquid-glass-canvas" aria-hidden="true"></canvas>

    <!-- Mobile Backdrop -->
    <div
        x-show="sidebarOpen"
        x-transition.opacity
        x-cloak
        @click="sidebarOpen = false"
        class="fixed inset-0 z-40 bg-slate-950/45 backdrop-blur-sm lg:hidden"
    ></div>

    <div class="relative z-10 flex min-h-screen">
        <!-- Sidebar Navigation -->
        <aside
            :class="[
                sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
                collapsed ? 'lg:w-20' : 'lg:w-72'
            ]"
            class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col p-3 transition-all duration-300 lg:sticky lg:top-0 lg:h-screen no-print"
            aria-label="Workspace sidebar navigation"
        >
            <div class="glass-card flex h-full flex-col rounded-[1.75rem] p-3.5 overflow-y-auto">
                <!-- Brand + Mobile Close -->
                <div class="flex items-center justify-between gap-2 px-1.5 pb-4 border-b border-slate-200/50">
                    <a href="{{ route('union.cases.index') }}" class="flex items-center gap-3 min-w-0">
                        <x-brand-logo class="h-10 w-10 shrink-0" />
                        <div class="min-w-0" x-show="!collapsed" x-transition.opacity>
                            <p class="truncate text-sm font-extrabold tracking-tight">{{ $settings['site_name'] }}</p>
                            <p class="truncate text-[11px] font-semibold text-adaptive-muted">
                                {{ $isOversight ? 'Oversight Desk' : 'Students’ Union' }}
                            </p>
                        </div>
                    </a>

                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        class="rounded-xl p-1.5 text-adaptive-muted hover:bg-white/50 lg:hidden"
                        aria-label="Close sidebar"
                    >
                        <x-icon name="x" class="h-5 w-5" />
                    </button>
                </div>

                <!-- Navigation Groups -->
                <nav class="mt-4 flex-1 space-y-6">
                    <div>
                        <p x-show="!collapsed" class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-adaptive-muted">
                            Casework
                        </p>
                        <div class="space-y-1">
                            <a
                                href="{{ route('union.cases.index') }}"
                                title="Case Inbox"
                                class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('union.cases.*') && request()->query('scope', 'all') === 'all' ? 'glass-btn-primary text-white shadow-md' : 'hover:bg-white/60' }}"
                                :class="collapsed ? 'justify-center' : ''"
                            >
                                <x-icon name="inbox" class="h-5 w-5 shrink-0" />
                                <span x-show="!collapsed" class="truncate">{{ $isOversight ? 'Oversight Inbox' : 'Case Inbox' }}</span>
                            </a>

                            <a
                                href="{{ route('union.cases.index', ['scope' => 'mine']) }}"
                                title="Assigned to me"
                                class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('union.cases.index') && request()->query('scope') === 'mine' ? 'bg-white/85 text-slate-950 shadow-sm' : 'text-adaptive-muted hover:bg-white/55' }}"
                                :class="collapsed ? 'justify-center' : ''"
                            >
                                <x-icon name="check" class="h-5 w-5 shrink-0" />
                                <span x-show="!collapsed" class="truncate">Assigned to me</span>
                            </a>

                            <a
                                href="{{ route('union.cases.index', ['scope' => 'follow_up_due']) }}"
                                title="Follow-up due"
                                class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('union.cases.index') && request()->query('scope') === 'follow_up_due' ? 'bg-amber-100 text-amber-950 shadow-sm' : 'text-adaptive-muted hover:bg-white/55' }}"
                                :class="collapsed ? 'justify-center' : ''"
                            >
                                <x-icon name="clock" class="h-5 w-5 shrink-0" />
                                <span x-show="!collapsed" class="truncate">Follow-up due</span>
                            </a>

                            <a
                                href="{{ route('union.cases.index', ['scope' => 'telegram_failed']) }}"
                                title="Failed Telegram alerts"
                                class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('union.cases.index') && request()->query('scope') === 'telegram_failed' ? 'bg-rose-100 text-rose-950 shadow-sm' : 'text-adaptive-muted hover:bg-white/55' }}"
                                :class="collapsed ? 'justify-center' : ''"
                            >
                                <x-icon name="shield-alert" class="h-5 w-5 shrink-0" />
                                <span x-show="!collapsed" class="truncate">Telegram alerts</span>
                            </a>
                        </div>
                    </div>

                    @if($user?->isUnionLead())
                        <div>
                            <p x-show="!collapsed" class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-adaptive-muted">
                                Administration
                            </p>
                            <div class="space-y-1">
                                <a
                                    href="{{ route('union.cms.edit') }}"
                                    title="CMS & UI/UX Studio"
                                    class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('union.cms.*') ? 'glass-btn-primary text-white shadow-md' : 'hover:bg-white/60' }}"
                                    :class="collapsed ? 'justify-center' : ''"
                                >
                                    <x-icon name="sliders" class="h-5 w-5 shrink-0" />
                                    <span x-show="!collapsed" class="truncate">CMS &amp; UI/UX</span>
                                </a>

                                <a
                                    href="{{ route('union.team.index') }}"
                                    title="Team & Invites"
                                    class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('union.team.*') ? 'glass-btn-primary text-white shadow-md' : 'hover:bg-white/60' }}"
                                    :class="collapsed ? 'justify-center' : ''"
                                >
                                    <x-icon name="users" class="h-5 w-5 shrink-0" />
                                    <span x-show="!collapsed" class="truncate">Team &amp; Invites</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    <div>
                        <p x-show="!collapsed" class="px-3 mb-2 text-[10px] font-bold uppercase tracking-[0.2em] text-adaptive-muted">
                            Account &amp; Portal
                        </p>
                        <div class="space-y-1">
                            <a
                                href="{{ route('profile.edit') }}"
                                title="My Profile"
                                class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold transition {{ request()->routeIs('profile.*') ? 'glass-btn-primary text-white shadow-md' : 'hover:bg-white/60' }}"
                                :class="collapsed ? 'justify-center' : ''"
                            >
                                <x-icon name="id-card" class="h-5 w-5 shrink-0" />
                                <span x-show="!collapsed" class="truncate">My Profile</span>
                            </a>

                            <a
                                href="{{ route('landing') }}"
                                target="_blank"
                                title="View Public Portal"
                                class="flex items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold text-adaptive-muted transition hover:bg-white/60"
                                :class="collapsed ? 'justify-center' : ''"
                            >
                                <x-icon name="home" class="h-5 w-5 shrink-0" />
                                <span x-show="!collapsed" class="truncate">Public Portal ↗</span>
                            </a>
                        </div>
                    </div>
                </nav>

                <!-- User Footer & Sign Out -->
                <div class="mt-4 border-t border-slate-200/50 pt-3 space-y-2">
                    <div x-show="!collapsed" class="rounded-2xl border border-white/60 bg-white/65 px-3 py-2.5 text-slate-900">
                        <p class="truncate text-xs font-extrabold">{{ $user?->name }}</p>
                        <p class="truncate text-[11px] font-medium text-slate-500">{{ $user?->roleLabel() }}</p>
                    </div>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button
                            type="submit"
                            title="Sign out"
                            class="flex w-full items-center gap-3 rounded-2xl px-3 py-2.5 text-sm font-semibold text-rose-600 transition hover:bg-rose-500/10"
                            :class="collapsed ? 'justify-center' : ''"
                        >
                            <x-icon name="lock" class="h-4 w-4 shrink-0" />
                            <span x-show="!collapsed">Sign out</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main Workspace Column -->
        <div class="flex-1 min-w-0 flex flex-col">
            <!-- Slim Workspace Top Bar -->
            <header class="sticky top-0 z-30 px-4 pt-3 sm:px-6 lg:px-8 no-print">
                <div class="glass-nav flex items-center justify-between gap-4 rounded-2xl px-4 py-2.5">
                    <div class="flex items-center gap-3 min-w-0">
                        <button
                            type="button"
                            @click="sidebarOpen = true"
                            class="rounded-xl p-2 hover:bg-white/50 lg:hidden"
                            aria-label="Open workspace navigation"
                        >
                            <x-icon name="menu" class="h-5 w-5" />
                        </button>

                        <button
                            type="button"
                            @click="toggleCollapse()"
                            class="hidden lg:inline-flex rounded-xl border border-slate-200/70 bg-white/70 p-2 text-slate-700 hover:bg-white transition"
                            :aria-label="collapsed ? 'Expand sidebar' : 'Collapse sidebar'"
                            title="Toggle sidebar width"
                        >
                            <x-icon name="menu" class="h-4 w-4" />
                        </button>

                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold tracking-tight sm:text-base">{{ $title ?? 'Workspace' }}</p>
                            @if($subtitle)
                                <p class="truncate text-xs text-adaptive-muted">{{ $subtitle }}</p>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-2 text-xs font-semibold text-adaptive-muted">
                        <span class="hidden sm:inline-flex items-center gap-1.5 rounded-full border border-white/70 bg-white/70 px-3 py-1 text-slate-700">
                            <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                            {{ $user?->roleLabel() }}
                        </span>
                    </div>
                </div>
            </header>

            <main id="main-content" class="flex-1 px-4 pb-12 pt-6 sm:px-6 lg:px-8">
                <div class="mx-auto max-w-6xl space-y-6">
                    @if (session('success'))
                        <div class="rounded-2xl border border-emerald-300/80 bg-emerald-50/95 px-5 py-3.5 text-sm font-medium text-emerald-900 shadow-sm flex items-center gap-3" role="status">
                            <x-icon name="check" class="h-5 w-5 text-emerald-600 shrink-0" />
                            <span>{{ session('success') }}</span>
                        </div>
                    @endif
                    @if (session('error'))
                        <div class="rounded-2xl border border-rose-300/80 bg-rose-50/95 px-5 py-3.5 text-sm font-medium text-rose-900 shadow-sm flex items-center gap-3" role="alert">
                            <x-icon name="shield-alert" class="h-5 w-5 text-rose-600 shrink-0" />
                            <span>{{ session('error') }}</span>
                        </div>
                    @endif
                    @if (session('status'))
                        <div class="rounded-2xl border border-sky-300/80 bg-sky-50/95 px-5 py-3.5 text-sm font-medium text-sky-900 shadow-sm" role="status">
                            {{ session('status') }}
                        </div>
                    @endif

                    {{ $slot }}
                </div>
            </main>
        </div>
    </div>
</body>
</html>
