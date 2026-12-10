@props(['disabled' => false])

@php
    $id = $attributes->get('id');
    $name = $attributes->get('name');
    $hasError = $name && $errors->has($name);
    $description = $attributes->get('aria-describedby');
    $describedBy = trim(($description ?? '').($hasError && $id ? " {$id}-error" : ''));
    $input = $attributes->except('aria-describedby')->merge([
        'class' => 'field-control block w-full',
        'aria-describedby' => $describedBy ?: null,
        'aria-invalid' => $hasError ? 'true' : null,
    ]);
@endphp

@if ($attributes->get('type') === 'password')
    <div x-data="{ visible: false }" class="relative">
        <input @disabled($disabled) {{ $input->class(['!pe-20']) }} :type="visible ? 'text' : 'password'">
        <div x-cloak class="absolute inset-y-0 end-1 flex items-center">
            <button
                type="button"
                @disabled($disabled)
                @click="visible = !visible"
                @if ($id) aria-controls="{{ $id }}" @endif
                :aria-label="visible ? @js(__('Hide password')) : @js(__('Show password'))"
                class="text-muted min-h-10 rounded-lg px-3 text-xs font-semibold transition hover:bg-[var(--accent-soft)] hover:text-[var(--accent-ink)] disabled:cursor-not-allowed disabled:opacity-50"
            >
                <span x-text="visible ? @js(__('Hide')) : @js(__('Show'))">{{ __('Show') }}</span>
            </button>
        </div>
    </div>
@else
    <input @disabled($disabled) {{ $input }}>
@endif
