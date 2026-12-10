<div class="flex min-h-16 items-center justify-between gap-2 border-b border-[var(--line)] px-4">
    <a href="{{ route('union.cases.index') }}" class="flex min-w-0 items-center gap-2.5 rounded-lg" aria-label="{{ $settings['site_name'] }} workspace home" @unless($mobile) :class="{ 'mx-auto': collapsed }" @endunless>
        <x-brand-logo class="h-9 w-9 shrink-0" />
        <span class="truncate text-sm font-extrabold tracking-tight" @unless($mobile) x-show="!collapsed" @endunless>{{ $settings['site_name'] }}</span>
    </a>
    @if($mobile)
        <button type="button" class="button-secondary !min-h-11 !px-2.5" aria-label="Close workspace navigation" autofocus @click="$refs.navigation.close()">
            <x-icon name="x" class="h-5 w-5" />
        </button>
    @endif
</div>

<nav aria-label="Workspace" class="flex-1 space-y-6 px-3 py-5">
    @foreach ($navigation as $heading => $links)
        <div>
            <p class="mb-1.5 px-3 text-xs font-semibold text-muted" @unless($mobile) :class="{ 'sr-only': collapsed }" @endunless>{{ $heading }}</p>
            <ul class="space-y-1">
                @foreach ($links as [$label, $icon, $href, $active])
                    <li>
                        <a
                            href="{{ $href }}"
                            aria-label="{{ $label }}"
                            @if($active) aria-current="page" @endif
                            @if($icon === 'home') target="_blank" rel="noopener" @endif
                            @unless($mobile) :class="{ 'justify-center': collapsed }" title="{{ $label }}" @endunless
                            class="flex min-h-11 items-center gap-2.5 rounded-lg px-3 py-2 text-sm font-semibold transition-colors {{ $active ? 'bg-[var(--accent-soft)] text-[var(--accent-ink)] hover:bg-[var(--surface-subtle)]' : 'text-muted hover:bg-[var(--surface-subtle)] hover:text-[var(--ink)]' }}"
                        >
                            <x-icon :name="$icon" class="h-[1.125rem] w-[1.125rem] shrink-0" />
                            <span class="min-w-0 truncate" @unless($mobile) x-show="!collapsed" @endunless>{{ $label }}</span>
                            @if($icon === 'home')
                                <span class="ml-auto shrink-0" @unless($mobile) x-show="!collapsed" @endunless>
                                    <x-icon name="arrow-right" class="h-3.5 w-3.5 -rotate-45" />
                                </span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</nav>

<div class="border-t border-[var(--line)] px-3 py-3">
    <div class="px-3 pb-2 pt-1" @unless($mobile) x-show="!collapsed" @endunless>
        <p class="truncate text-sm font-semibold">{{ $user?->name }}</p>
        <p class="truncate text-xs text-muted">{{ $user?->roleLabel() }}</p>
    </div>
    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="flex min-h-11 w-full items-center gap-2.5 rounded-lg px-3 text-sm font-semibold text-muted transition-colors hover:bg-[var(--surface-subtle)] hover:text-[var(--ink)]" aria-label="Sign out" @unless($mobile) :class="{ 'justify-center': collapsed }" title="Sign out" @endunless>
            <x-icon name="lock" class="h-[1.125rem] w-[1.125rem] shrink-0" />
            <span @unless($mobile) x-show="!collapsed" @endunless>Sign out</span>
        </button>
    </form>
</div>
