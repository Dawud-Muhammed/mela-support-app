<x-guest-layout
    :title="__('Reset your password')"
    :description="__('Enter your email address and we’ll send you a link to choose a new password.')"
>
    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1.5" type="email" name="email" :value="old('email')" autocomplete="email" spellcheck="false" required />
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">{{ __('Send reset link') }}</x-primary-button>
    </form>

    <a href="{{ route('login') }}" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-md text-sm font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">
        <x-icon name="arrow-right" class="h-4 w-4 rotate-180" />
        {{ __('Back to sign in') }}
    </a>
</x-guest-layout>
