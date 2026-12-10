<nav aria-label="Workspace navigation" class="border-b border-[var(--line)] bg-[var(--surface)]">
    <div class="mx-auto flex max-w-7xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-2.5 rounded-lg font-bold">
            <x-brand-logo class="h-9 w-9 shrink-0" />
            <span class="truncate">{{ __('Dashboard') }}</span>
        </a>

        <x-dropdown>
            <x-slot name="trigger">
                <span class="max-w-[9rem] truncate sm:max-w-[13rem]">{{ Auth::user()->name }}</span>
                <svg viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" class="h-4 w-4 shrink-0">
                    <path d="m5 8 5 5 5-5" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </x-slot>

            <x-slot name="content">
                <x-dropdown-link :href="route('profile.edit')">{{ __('Profile') }}</x-dropdown-link>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-dropdown-link as="button" type="submit">{{ __('Sign out') }}</x-dropdown-link>
                </form>
            </x-slot>
        </x-dropdown>
    </div>
</nav>
