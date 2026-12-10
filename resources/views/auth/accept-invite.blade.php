<x-guest-layout title="Activate Union Account">
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-emerald-700">Invited Account Setup</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Set Your Password</h1>
        <p class="mt-1 text-xs text-slate-500">
            Completing setup for <strong>{{ $user->name }}</strong> ({{ $user->email }} · {{ $user->roleLabel() }}).
        </p>
    </div>

    <form method="POST" action="{{ route('union.invite.complete', ['token' => $token]) }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Choose Password (min 10 chars, letters & numbers)')" />
            <x-text-input id="password" class="block mt-1 w-full rounded-xl" type="password" name="password" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password_confirmation" :value="__('Confirm Password')" />
            <x-text-input id="password_confirmation" class="block mt-1 w-full rounded-xl" type="password" name="password_confirmation" required autocomplete="new-password" />
            <x-input-error :messages="$errors->get('password_confirmation')" class="mt-2" />
        </div>

        <button type="submit" data-glass-lens class="glass-btn glass-btn-primary w-full py-3 text-sm">
            Activate Account &amp; Open Inbox
        </button>
    </form>
</x-guest-layout>
