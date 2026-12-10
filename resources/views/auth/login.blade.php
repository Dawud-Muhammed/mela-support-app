<x-guest-layout title="Union Sign In">
    <div class="mb-6">
        <p class="text-xs font-bold uppercase tracking-[0.2em] text-sky-700">Authorized Access Only</p>
        <h1 class="mt-1 text-2xl font-extrabold text-slate-900">Students’ Union Sign In</h1>
        <p class="mt-1 text-xs text-slate-500">
            Reporters do not need an account. Sign in here only if you are an invited BiT Students’ Union reviewer or Oversight officer.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <div>
            <x-input-label for="email" :value="__('Email')" />
            <x-text-input id="email" class="block mt-1 w-full rounded-xl" type="email" name="email" :value="old('email')" required autofocus autocomplete="username" />
            <x-input-error :messages="$errors->get('email')" class="mt-2" />
        </div>

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="block mt-1 w-full rounded-xl" type="password" name="password" required autocomplete="current-password" />
            <x-input-error :messages="$errors->get('password')" class="mt-2" />
        </div>

        <div class="flex items-center justify-between text-xs">
            <label for="remember_me" class="inline-flex items-center gap-2 text-slate-600">
                <input id="remember_me" type="checkbox" class="rounded border-slate-300 text-sky-600 focus:ring-sky-500" name="remember">
                <span>Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="font-semibold text-sky-700 hover:underline" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <button type="submit" data-glass-lens class="glass-btn glass-btn-primary w-full py-3 text-sm">
            Sign In to Workspace
        </button>
    </form>
</x-guest-layout>
