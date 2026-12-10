@props(['align' => 'right', 'width' => '48', 'contentClasses' => '', 'triggerClasses' => 'button-secondary'])

@php
    $alignmentClasses = match ($align) {
        'left' => 'start-0',
        'top' => 'start-1/2 -translate-x-1/2',
        default => 'end-0',
    };
    $widthClass = $width === '48' ? 'w-48' : $width;
@endphp

<div
    class="relative"
    x-data="{
        open: false,
        close(restoreFocus = false) {
            if (!this.open) return
            this.open = false
            if (restoreFocus) this.$refs.trigger.focus()
        }
    }"
    x-id="['dropdown-content']"
    @click.outside="close()"
    @keydown.escape="if (open) { $event.stopPropagation(); close(true) }"
    @focusout="if ($event.relatedTarget && !$el.contains($event.relatedTarget)) close()"
    @close.stop="close(true)"
>
    <button
        x-ref="trigger"
        type="button"
        class="{{ $triggerClasses }}"
        @click="open = !open"
        aria-expanded="false"
        :aria-expanded="open.toString()"
        :aria-controls="$id('dropdown-content')"
    >
        {{ $trigger }}
    </button>

    <div
        x-cloak
        x-show="open"
        x-transition.opacity.duration.120ms
        :id="$id('dropdown-content')"
        class="panel absolute z-50 mt-2 max-w-[calc(100vw-2rem)] p-1.5 shadow-lg {{ $widthClass }} {{ $alignmentClasses }} {{ $contentClasses }}"
        @click="if ($event.target.closest('a, button')) close()"
    >
        {{ $content }}
    </div>
</div>
