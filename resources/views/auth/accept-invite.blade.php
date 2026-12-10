<x-guest-layout title="Activate Union Account" heading="Set up your account" icon="users">
    <div class="mb-5 rounded-xl border border-[var(--line)] bg-[var(--surface-subtle)] px-4 py-3">
        <p class="break-words text-sm font-semibold">{{ $user->name }}</p>
        <p class="text-muted break-all text-sm">{{ $user->email }}</p>
        <p class="mt-1 text-xs font-semibold text-[var(--accent-ink)]">{{ $user->roleLabel() }}</p>
    </div>

    <form method="POST" action="{{ route('union.invite.complete', ['token' => $token]) }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Choose a password')" />
            <x-text-input id="password" class="mt-1.5" type="password" name="password" required minlength="10" autocomplete="new-password" aria-describedby="password-hint" />
            <p id="password-hint" class="text-muted mt-1.5 text-sm">Use at least 10 characters, including letters and numbers.</p>
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm your password')" />
            <x-text-input id="password_confirmation" class="mt-1.5" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" />
            <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">
            Activate account
            <x-icon name="arrow-right" class="h-4 w-4" />
        </x-primary-button>
    </form>
</x-guest-layout>
