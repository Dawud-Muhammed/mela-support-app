@props(['title' => null, 'heading' => null, 'description' => null, 'icon' => 'lock'])

<x-portal-layout :title="$title" :noindex="true" :show-status="false">
    <section class="panel mx-auto my-3 w-full max-w-lg p-5 sm:my-8 sm:p-8" aria-labelledby="account-heading">
        <header class="mb-6">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                <x-icon :name="$icon" class="h-5 w-5" />
            </div>
            <h1 id="account-heading" class="mt-4 text-2xl font-extrabold leading-tight tracking-tight sm:text-3xl">{{ $heading ?? $title }}</h1>
            @if ($description)
                <p class="text-muted mt-2 text-sm leading-relaxed">{{ $description }}</p>
            @endif
        </header>

        <x-auth-session-status class="mb-5" :status="session('status') === 'verification-link-sent' ? __('A new verification link has been sent to your email address.') : session('status')" />

        {{ $slot }}
    </section>
</x-portal-layout>
