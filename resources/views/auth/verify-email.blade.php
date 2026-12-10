<x-guest-layout
    :title="__('Verify your email')"
    :description="__('Open the verification link we sent to your email address. You can request another link if you need one.')"
>
    <div class="flex flex-col gap-3 sm:flex-row">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf

            <x-primary-button class="w-full">{{ __('Resend verification email') }}</x-primary-button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf

            <x-secondary-button type="submit" class="w-full">{{ __('Sign out') }}</x-secondary-button>
        </form>
    </div>
</x-guest-layout>
