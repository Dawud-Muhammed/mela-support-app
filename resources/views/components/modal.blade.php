@props(['name', 'show' => false, 'maxWidth' => '2xl', 'label' => null])

@php
    $maxWidthClass = match ($maxWidth) {
        'sm' => 'max-w-sm',
        'md' => 'max-w-md',
        'lg' => 'max-w-lg',
        'xl' => 'max-w-xl',
        default => 'max-w-2xl',
    };
@endphp

<dialog
    x-data="{ name: @js($name) }"
    @if ($show) x-init="$nextTick(() => $el.showModal())" @endif
    @open-modal.window="if ($event.detail === name && !$el.open) $el.showModal()"
    @close-modal.window="if ($event.detail === name && $el.open) $el.close()"
    @close.stop="if ($el.open) $el.close()"
    @click.self="$el.close()"
    aria-label="{{ $label ?? str($name)->headline() }}"
    class="panel m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] overflow-y-auto text-[var(--ink)] shadow-xl backdrop:bg-slate-950/60 {{ $maxWidthClass }}"
>
    <div class="flow-root">
        {{ $slot }}
    </div>
</dialog>
