<x-union-layout title="My Profile">
    <div class="max-w-6xl space-y-6">
        <header>
            <h1 class="text-3xl font-extrabold tracking-tight sm:text-4xl">My profile</h1>
            <p class="text-muted mt-2 text-sm sm:text-base">Manage your account details and password.</p>
        </header>

        <div class="grid gap-5 xl:grid-cols-2">
            <section class="panel min-w-0 p-5 sm:p-6" aria-labelledby="account-details-heading">
                <header class="mb-6 flex items-start gap-3.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                        <x-icon name="id-card" class="h-5 w-5" />
                    </span>
                    <div class="min-w-0">
                        <h2 id="account-details-heading" class="text-lg font-bold tracking-tight">Account details</h2>
                        <p class="text-muted mt-1 break-words text-sm">{{ $user->roleLabel() }}@if ($user->title) · {{ $user->title }}@endif</p>
                    </div>
                </header>

                <form action="{{ route('profile.update') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="name" :value="__('Full name')" />
                        <x-text-input id="name" class="mt-1.5" type="text" name="name" :value="old('name', $user->name)" required maxlength="120" autocomplete="name" />
                        <x-input-error id="name-error" :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="email" :value="__('Email address')" />
                        <x-text-input id="email" class="mt-1.5" type="email" name="email" :value="old('email', $user->email)" required maxlength="160" autocomplete="email" spellcheck="false" />
                        <x-input-error id="email-error" :messages="$errors->get('email')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="phone">
                            Phone <span class="text-muted font-normal">(optional)</span>
                        </x-input-label>
                        <x-text-input id="phone" class="mt-1.5" type="tel" name="phone" :value="old('phone', $user->phone)" maxlength="30" autocomplete="tel" />
                        <x-input-error id="phone-error" :messages="$errors->get('phone')" class="mt-2" />
                    </div>

                    <div class="border-t border-[var(--line)] pt-4">
                        <x-primary-button class="w-full sm:w-auto">Save profile</x-primary-button>
                    </div>
                </form>
            </section>

            <section class="panel min-w-0 p-5 sm:p-6" aria-labelledby="password-heading">
                <header class="mb-6 flex items-start gap-3.5">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg bg-[var(--accent-soft)] text-[var(--accent-ink)]">
                        <x-icon name="lock" class="h-5 w-5" />
                    </span>
                    <div>
                        <h2 id="password-heading" class="text-lg font-bold tracking-tight">Password</h2>
                        <p id="new-password-hint" class="text-muted mt-1 text-sm">Use at least 10 characters, including letters and numbers.</p>
                    </div>
                </header>

                <form action="{{ route('profile.password') }}" method="POST" class="space-y-4">
                    @csrf
                    @method('PATCH')

                    <div>
                        <x-input-label for="current_password" :value="__('Current password')" />
                        <x-text-input id="current_password" class="mt-1.5" type="password" name="current_password" required autocomplete="current-password" />
                        <x-input-error id="current_password-error" :messages="$errors->get('current_password')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="password" :value="__('New password')" />
                        <x-text-input id="password" class="mt-1.5" type="password" name="password" required minlength="10" autocomplete="new-password" aria-describedby="new-password-hint" />
                        <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="password_confirmation" :value="__('Confirm new password')" />
                        <x-text-input id="password_confirmation" class="mt-1.5" type="password" name="password_confirmation" required minlength="10" autocomplete="new-password" />
                        <x-input-error id="password_confirmation-error" :messages="$errors->get('password_confirmation')" class="mt-2" />
                    </div>

                    <div class="border-t border-[var(--line)] pt-4">
                        <x-primary-button class="w-full sm:w-auto">Update password</x-primary-button>
                    </div>
                </form>
            </section>
        </div>
    </div>
</x-union-layout>
