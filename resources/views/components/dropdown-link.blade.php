@props(['as' => 'a'])

@php
    $classes = 'flex min-h-11 w-full items-center gap-2 rounded-lg px-3 py-2 text-start text-sm font-medium transition hover:bg-[var(--accent-soft)] hover:text-[var(--accent-ink)] focus-visible:bg-[var(--accent-soft)] focus-visible:text-[var(--accent-ink)]';
@endphp

@if ($as === 'button')
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@else
    <a {{ $attributes->class([$classes]) }}>{{ $slot }}</a>
@endif
