<x-guest-layout
    title="Union Sign In"
    heading="Sign in to the workspace"
    description="For invited BiT Students’ Union reviewers and independent oversight officers."
>
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email address')" />
            <x-text-input id="email" class="mt-1.5" type="email" name="email" :value="old('email')" required autocomplete="username" spellcheck="false" />
            <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5" type="password" name="password" required autocomplete="current-password" />
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-sm">
            <label for="remember_me" class="text-muted inline-flex min-h-11 cursor-pointer items-center gap-2.5">
                <input id="remember_me" type="checkbox" name="remember" class="h-4 w-4 rounded border-[var(--line)] text-[var(--accent)] focus:ring-[var(--accent)]" @checked(old('remember'))>
                <span>Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="inline-flex min-h-11 items-center rounded-md font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <x-primary-button class="w-full">
            Sign in
            <x-icon name="arrow-right" class="h-4 w-4" />
        </x-primary-button>
    </form>

    <p class="text-muted mt-5 border-t border-[var(--line)] pt-4 text-sm">
        You can <a href="{{ route('report.create') }}" class="rounded-md font-semibold text-[var(--accent-ink)] underline-offset-4 hover:underline">submit a report</a> without signing in.
    </p>
</x-guest-layout>
