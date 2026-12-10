<x-guest-layout
    :title="__('Confirm your password')"
    :description="__('Enter your current password to continue to this secure area.')"
>
    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <x-input-label for="password" :value="__('Password')" />
            <x-text-input id="password" class="mt-1.5" type="password" name="password" required autocomplete="current-password" />
            <x-input-error id="password-error" :messages="$errors->get('password')" class="mt-2" />
        </div>

        <x-primary-button class="w-full">{{ __('Confirm password') }}</x-primary-button>
    </form>
</x-guest-layout>
