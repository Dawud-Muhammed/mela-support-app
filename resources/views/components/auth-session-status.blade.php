@props(['status'])

@if ($status)
    <div role="status" {{ $attributes->class(['notice']) }}>
        <x-icon name="check" class="mt-0.5 h-4 w-4 shrink-0" />
        <span>{{ $status }}</span>
    </div>
@endif
